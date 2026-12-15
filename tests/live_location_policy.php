<?php
declare(strict_types=1);
/* 2026-12-08 / 1.5.5: regrese odstranění a opětovného založení účtu.
 * 2026-12-08 / 1.2.2: objektový parametr a regrese GET incoming.
 * 2026-12-07 / 1.2.1: test skutečné služby s izolovanými dvojníky OCP, nikoli integrační DB. Předpony o objekt, a pole, s text, n číslo, b bool, fn callback, m smíšený. */
namespace OCP {interface IDBConnection{} interface IUserSession{} interface IUserManager{} interface IGroupManager{}}
namespace OCP\Lock {interface ILockingProvider{const LOCK_EXCLUSIVE=2;} class LockedException extends \RuntimeException{}}
namespace OCP\Share {interface IManager{}}
namespace OCP\DB\QueryBuilder {interface IQueryBuilder{const PARAM_INT=1;const PARAM_STR=2;} interface IParameter{public function __toString();}}
namespace {
require __DIR__.'/../src/lib/Service/LiveLocationService.php';
require_once __DIR__.'/../src/lib/Service/FamilyService.php';
/** Vynutí skutečný výsledek testu bez závislosti na PHP assert. */
function check(bool $bOk,string $sName):void{if(!$bOk)throw new RuntimeException('FAIL '.$sName);echo "PASS: $sName\n";}
/** Testuje očekávaný stav odmítnutí. */
function denied(Closure $fnAction,int $nCode):bool{try{$fnAction();return false;}catch(Throwable $oError){return $nCode===400?$oError instanceof InvalidArgumentException:$oError->getCode()===$nCode;}}
final class FakeDb implements \OCP\IDBConnection {public array $aTables=[],$aBackup=[];public bool $bFailInsert=false;public function getQueryBuilder():FakeQuery{return new FakeQuery($this);}public function beginTransaction():void{$this->aBackup=$this->aTables;}public function commit():void{$this->aBackup=[];}public function rollBack():void{$this->aTables=$this->aBackup;}}
/** Simuluje objektový parametr z veřejného OCP kontraktu, nikoli řetězec. */
final class FakeParameter implements \OCP\DB\QueryBuilder\IParameter {public function __construct(private string $sKey){} public function __toString():string{return $this->sKey;}}
final class FakeQuery {
 private string $sTable='',$sMode='select';private array $aWhere=[],$aValues=[],$aParams=[];private int $nLimit=9999;
 public function __construct(private FakeDb $oDb){}public function select(string ...$aFields):self{return $this;}public function from(string $sTable):self{$this->sTable=$sTable;return $this;}public function setMaxResults(int $nLimit):self{$this->nLimit=$nLimit;return $this;}
 public function insert(string $sTable):self{$this->sMode='insert';return $this->from($sTable);}public function update(string $sTable):self{$this->sMode='update';return $this->from($sTable);}public function delete(string $sTable):self{$this->sMode='delete';return $this->from($sTable);}
 public function setValue(string $sKey,\OCP\DB\QueryBuilder\IParameter $oParam):self{$this->aValues[$sKey]=$this->aParams[(string)$oParam];return $this;}public function set(string $sKey,\OCP\DB\QueryBuilder\IParameter $oParam):self{return $this->setValue($sKey,$oParam);}public function expr():self{return $this;}
 public function createNamedParameter(mixed $mValue,int $nType):\OCP\DB\QueryBuilder\IParameter{$sKey=':p'.count($this->aParams);$this->aParams[$sKey]=$mValue;return new FakeParameter($sKey);}public function eq(string $sKey,\OCP\DB\QueryBuilder\IParameter $oParam):array{return [$sKey,'eq',$this->aParams[(string)$oParam]];}public function gt(string $sKey,\OCP\DB\QueryBuilder\IParameter $oParam):array{return [$sKey,'gt',$this->aParams[(string)$oParam]];}public function lte(string $sKey,\OCP\DB\QueryBuilder\IParameter $oParam):array{return [$sKey,'lte',$this->aParams[(string)$oParam]];}
 public function where(array $aCond):self{$this->aWhere=[$aCond];return $this;}public function andWhere(array $aCond):self{$this->aWhere[]=$aCond;return $this;}
 private function matches(array $aRow):bool{foreach($this->aWhere as [$sKey,$sOp,$mValue]){if(!match($sOp){'eq'=>$aRow[$sKey]===$mValue,'gt'=>$aRow[$sKey]>$mValue,'lte'=>$aRow[$sKey]<=$mValue})return false;}return true;}
 public function executeQuery():self{return $this;}public function closeCursor():void{}public function fetchAllAssociative():array{return array_slice(array_values(array_filter($this->oDb->aTables[$this->sTable]??[],fn($aRow)=>$this->matches($aRow))),0,$this->nLimit);}
 public function executeStatement():void{if($this->sMode==='insert'){if($this->oDb->bFailInsert&&$this->sTable==='hc_nav_live_acl')throw new RuntimeException('simulated DB failure');$this->oDb->aTables[$this->sTable][]=$this->aValues;return;}$aRows=$this->oDb->aTables[$this->sTable]??[];foreach($aRows as $nIdx=>$aRow)if($this->matches($aRow)){if($this->sMode==='delete')unset($aRows[$nIdx]);else $aRows[$nIdx]=array_replace($aRow,$this->aValues);}$this->oDb->aTables[$this->sTable]=array_values($aRows);}
}
final class FakeUser{public function __construct(private string $sUid,private bool $bEnabled=true){}public function getUID():string{return $this->sUid;}public function getDisplayName():string{return strtoupper($this->sUid);}public function isEnabled():bool{return $this->bEnabled;}}
final class FakeSession implements \OCP\IUserSession{public string $sUid='owner';public function getUser():?FakeUser{return $this->sUid===''?null:new FakeUser($this->sUid);}}
final class FakeUsers implements \OCP\IUserManager{public array $aDisabled=[];public function get(string $sUid):?FakeUser{return in_array($sUid,['owner','reader','reader2','admin','other'],true)?new FakeUser($sUid,!in_array($sUid,$this->aDisabled,true)):null;}}
final class FakeGroups implements \OCP\IGroupManager{public function getUserGroupIds(FakeUser $oUser):array{return in_array($oUser->getUID(),['owner','reader'],true)?['family']:['other'];}}
final class FakeShares implements \OCP\Share\IManager{public bool $bDisabled=false,$bRestricted=false;public function sharingDisabledForUser(string $sUid):bool{return $this->bDisabled;}public function shareWithGroupMembersOnly():bool{return $this->bRestricted;}public function shareWithGroupMembersOnlyExcludeGroupsList():array{return [];}}
final class FakeLocks implements \OCP\Lock\ILockingProvider{public array $aHeld=[];public function acquireLock(string $sKey,int $nType):void{if(isset($this->aHeld[$sKey]))throw new \OCP\Lock\LockedException();$this->aHeld[$sKey]=true;}public function releaseLock(string $sKey,int $nType):void{unset($this->aHeld[$sKey]);}}
$oDb=new FakeDb();$oSession=new FakeSession();$oUsers=new FakeUsers();$oShares=new FakeShares();$oLocks=new FakeLocks();$oService=new \OCA\HcNavigation\Service\LiveLocationService($oDb,$oSession,$oUsers,new FakeGroups(),$oLocks,$oShares,new \OCA\HcNavigation\Service\FamilyService($oDb,$oSession,$oUsers,new FakeGroups(),$oShares,$oLocks));
$aPoint=['lat'=>49.2,'lon'=>16.6,'accuracy'=>10,'captured'=>time()];
check($oService->incoming()===[],'incoming empty with object parameter (Nextcloud 35 regression)');
check(!$oService->settings()['active']&&$oDb->aTables===[],'default off, no write');
check(denied(fn()=> $oService->start(true,[]),403),'cannot start without recipients');
check(denied(fn()=> $oService->configure(['owner'],'fixed',30),400),'self denied');
check(denied(fn()=> $oService->configure(['missing'],'fixed',30),400),'unknown denied');
check(denied(fn()=> $oService->configure(['reader'],'fixed',1),400),'invalid interval');
$oService->configure(['reader','reader2'],'dynamic',30);
check(denied(fn()=> $oService->start(false,['reader','reader2']),403),'consent required');
check(denied(fn()=> $oService->start(true,['reader']),409),'changed recipients require new confirmation');
$aStart=$oService->start(true,['reader','reader2']);$sToken=$aStart['token'];
check(strlen($sToken)===64&&!isset($oService->settings()['token'])&&$oDb->aTables['hc_nav_live'][0]['token_hash']!==$sToken,'token returned only at start, hash at rest');
check(denied(fn()=> $oService->start(true,['reader','reader2']),409),'second tab cannot silently take over');
check(denied(fn()=> $oService->publish($sToken,array_replace($aPoint,['lat'=>91])),400),'invalid coordinate');
check(denied(fn()=> $oService->publish($sToken,array_replace($aPoint,['captured'=>time()-40])),400),'stale point');
check(denied(fn()=> $oService->publish('bad',$aPoint),403),'invalid token');
$oService->publish($sToken,$aPoint);check(denied(fn()=> $oService->publish($sToken,$aPoint),409),'duplicate and rate limit');
$oSession->sUid='reader';$aRead=$oService->incoming();check(count($aRead)===1&&$aRead[0]['position']['lat']===49.2&&!isset($aRead[0]['token']),'explicit reader receives only position');
check(denied(fn()=> $oService->publish($sToken,$aPoint),403),'reader cannot publish owner sample');$oService->stop();check(count($oService->incoming())===1,'reader stop cannot stop owner');
$oSession->sUid='reader2';check(count($oService->incoming())===1,'second recipient');$oUsers->aDisabled=['owner'];check($oService->incoming()===[],'disabled owner hidden');$oUsers->aDisabled=[];
$oSession->sUid='admin';check($oService->incoming()===[],'no admin override');$oSession->sUid='other';check($oService->incoming()===[],'unrelated account denied');$oSession->sUid='';check(denied(fn()=> $oService->incoming(),403),'anonymous denied');
$oSession->sUid='owner';$oDb->bFailInsert=true;check(denied(fn()=> $oService->configure(['reader'],'fixed',30),0)&&$oService->settings()['active'],'rollback retains old session');$oDb->bFailInsert=false;
$oService->configure(['reader'],'fixed',30);check(!$oService->settings()['active']&&denied(fn()=> $oService->publish($sToken,$aPoint),403),'ACL changes end old session');
$oSession->sUid='reader2';check($oService->incoming()===[],'removed reader denied');
$oSession->sUid='owner';$aNew=$oService->start(true,['reader']);$sNew=$aNew['token'];$oService->stop($sToken);check($oService->settings()['active'],'stale tab cannot stop replacement');$oService->publish($sNew,$aPoint);
$oShares->bDisabled=true;$oSession->sUid='reader';check($oService->incoming()===[],'server sharing disabled immediately');$oShares->bDisabled=false;$oSession->sUid='owner';
$oDb->aTables['hc_nav_live'][0]['expires_at']=time()-1;$oSession->sUid='reader';check($oService->incoming()===[],'expired sample hidden');$oSession->sUid='owner';check(denied(fn()=> $oService->publish($sNew,$aPoint),403),'expired session cannot resume');$oService->purgeExpired();check($oDb->aTables['hc_nav_live'][0]['sample']===''&&$oService->settings()['recipients']===['reader'],'expiry cleanup preserves recipient prefs');
$oShares->bRestricted=true;check(denied(fn()=> $oService->configure(['reader2'],'fixed',30),400),'respects server group-only sharing');$oShares->bRestricted=false;
$aNew=$oService->start(true,['reader']);$oService->publish($aNew['token'],$aPoint);$oService->stop();check($oDb->aTables['hc_nav_live'][0]['sample']===''&&!$oService->settings()['active'],'explicit stop deletes last sample');
$oService->configure(['reader','reader2'],'dynamic',30);$aNew=$oService->start(true,['reader','reader2']);$oService->publish($aNew['token'],$aPoint);
$oService->deleteAccount('reader');
$oSession->sUid='reader';check($oService->incoming()===[],'recreated recipient has no old access');
$oSession->sUid='reader2';check(count($oService->incoming())===1,'unrelated recipient retains access');
$oSession->sUid='owner';check($oService->settings()['recipients']===['reader2'],'deleted recipient removed from configuration');
$oService->deleteAccount('owner');
check(!$oService->settings()['active']&&$oService->settings()['recipients']===[],'recreated owner has no old session or recipients');
check(denied(fn()=> $oService->publish($aNew['token'],$aPoint),403),'deleted owner token cannot be reused');
$oSession->sUid='reader2';check($oService->incoming()===[],'deleted owner position no longer readable');
check($oLocks->aHeld===[],'all locks released');
}
