<?php
declare(strict_types=1);
/* 2026-12-08 / 1.4.0: test READ grantů.
 * 2026-12-08 / 1.3.0: test historie s objektovým parametrem, řazením a transakcí.
 * 2026-12-07 / 1.2.1: test skutečné služby s izolovanými dvojníky OCP, nikoli integrační DB. Předpony o objekt, a pole, s text, n číslo, b bool, fn callback, m smíšený. */
namespace OCP {interface IDBConnection{} interface IUserSession{} interface IUserManager{} interface IGroupManager{}}
namespace OCP\Lock {interface ILockingProvider{const LOCK_EXCLUSIVE=2;} class LockedException extends \RuntimeException{}}
namespace OCP\Share {interface IManager{}}
namespace OCP\DB\QueryBuilder {interface IQueryBuilder{const PARAM_INT=1;const PARAM_STR=2;} interface IParameter{public function __toString();}}
namespace {
require __DIR__.'/../src/lib/Service/LocationHistoryService.php';
require __DIR__.'/../src/lib/Service/LiveLocationService.php';
require_once __DIR__.'/../src/lib/Service/FamilyService.php';
/** Vynutí skutečný výsledek testu bez závislosti na PHP assert. */
function check(bool $bOk,string $sName):void{if(!$bOk)throw new RuntimeException('FAIL '.$sName);echo "PASS: $sName\n";}
/** Testuje očekávaný stav odmítnutí. */
function denied(Closure $fnAction,int $nCode):bool{try{$fnAction();return false;}catch(Throwable $oError){return $nCode===400?$oError instanceof InvalidArgumentException:$oError->getCode()===$nCode;}}
final class FakeDb implements \OCP\IDBConnection {public array $aTables=[],$aBackup=[];public bool $bFailInsert=false;public function getQueryBuilder():FakeQuery{return new FakeQuery($this);}public function beginTransaction():void{$this->aBackup=$this->aTables;}public function commit():void{$this->aBackup=[];}public function rollBack():void{$this->aTables=$this->aBackup;}}
/** Simuluje objektový parametr z veřejného OCP kontraktu, nikoli řetězec. */
final class FakeParameter implements \OCP\DB\QueryBuilder\IParameter {public function __construct(private string $sKey){} public function __toString():string{return $this->sKey;}}
final class FakeQuery implements \OCP\DB\QueryBuilder\IQueryBuilder {
 private string $sTable='',$sMode='select';private array $aWhere=[],$aValues=[],$aParams=[];private int $nLimit=9999;private string $sOrder="",$sDir="ASC"; public function orderBy(string $sField,string $sDir):self{$this->sOrder=$sField;$this->sDir=$sDir;return $this;}
 public function __construct(private FakeDb $oDb){}public function select(string ...$aFields):self{return $this;}public function from(string $sTable):self{$this->sTable=$sTable;return $this;}public function setMaxResults(int $nLimit):self{$this->nLimit=$nLimit;return $this;}
 public function insert(string $sTable):self{$this->sMode='insert';return $this->from($sTable);}public function update(string $sTable):self{$this->sMode='update';return $this->from($sTable);}public function delete(string $sTable):self{$this->sMode='delete';return $this->from($sTable);}
 public function setValue(string $sKey,\OCP\DB\QueryBuilder\IParameter $oParam):self{$this->aValues[$sKey]=$this->aParams[(string)$oParam];return $this;}public function set(string $sKey,\OCP\DB\QueryBuilder\IParameter $oParam):self{return $this->setValue($sKey,$oParam);}public function expr():self{return $this;}
 public function createNamedParameter(mixed $mValue,int $nType):\OCP\DB\QueryBuilder\IParameter{$sKey=':p'.count($this->aParams);$this->aParams[$sKey]=$mValue;return new FakeParameter($sKey);}public function eq(string $sKey,\OCP\DB\QueryBuilder\IParameter $oParam):array{return [$sKey,'eq',$this->aParams[(string)$oParam]];}public function gt(string $sKey,\OCP\DB\QueryBuilder\IParameter $oParam):array{return [$sKey,'gt',$this->aParams[(string)$oParam]];}public function lt(string $sKey,\OCP\DB\QueryBuilder\IParameter $oParam):array{return [$sKey,'lt',$this->aParams[(string)$oParam]];}public function lte(string $sKey,\OCP\DB\QueryBuilder\IParameter $oParam):array{return [$sKey,'lte',$this->aParams[(string)$oParam]];}
 public function where(array $aCond):self{$this->aWhere=[$aCond];return $this;}public function andWhere(array $aCond):self{$this->aWhere[]=$aCond;return $this;}
 private function matches(array $aRow):bool{foreach($this->aWhere as [$sKey,$sOp,$mValue]){if(!match($sOp){'eq'=>$aRow[$sKey]===$mValue,'gt'=>$aRow[$sKey]>$mValue,'lt'=>$aRow[$sKey]<$mValue,'lte'=>$aRow[$sKey]<=$mValue})return false;}return true;}
 public function executeQuery():self{return $this;}public function closeCursor():void{}public function fetchAllAssociative():array{ $aRows=array_values(array_filter($this->oDb->aTables[$this->sTable]??[],fn($aRow)=>$this->matches($aRow)));if($this->sOrder)usort($aRows,fn($a,$b)=>($a[$this->sOrder]<=>$b[$this->sOrder])*($this->sDir==='DESC'?-1:1));return array_slice($aRows,0,$this->nLimit);}
 public function executeStatement():int{if($this->sMode==='insert'){if($this->oDb->bFailInsert&&$this->sTable==='hc_nav_hist_point')throw new RuntimeException('simulated DB failure');$this->oDb->aTables[$this->sTable][]=$this->aValues;return 1;}$aRows=$this->oDb->aTables[$this->sTable]??[];$nChanged=0;foreach($aRows as $nIdx=>$aRow)if($this->matches($aRow)){$nChanged++;if($this->sMode==='delete')unset($aRows[$nIdx]);else $aRows[$nIdx]=array_replace($aRow,$this->aValues);}$this->oDb->aTables[$this->sTable]=array_values($aRows);return $nChanged;}
}
final class FakeUser{public function __construct(private string $sUid,private bool $bEnabled=true){}public function getUID():string{return $this->sUid;}public function getDisplayName():string{return strtoupper($this->sUid);}public function isEnabled():bool{return $this->bEnabled;}}
final class FakeSession implements \OCP\IUserSession{public string $sUid='owner';public function getUser():?FakeUser{return $this->sUid===''?null:new FakeUser($this->sUid);}}
final class FakeUsers implements \OCP\IUserManager{public array $aDisabled=[];public function get(string $sUid):?FakeUser{return in_array($sUid,['owner','reader','reader2','admin','other'],true)?new FakeUser($sUid,!in_array($sUid,$this->aDisabled,true)):null;}}
final class FakeGroups implements \OCP\IGroupManager{public function getUserGroupIds(FakeUser $oUser):array{return in_array($oUser->getUID(),['owner','reader'],true)?['family']:['other'];}}
final class FakeShares implements \OCP\Share\IManager{public bool $bDisabled=false,$bRestricted=false;public function sharingDisabledForUser(string $sUid):bool{return $this->bDisabled;}public function shareWithGroupMembersOnly():bool{return $this->bRestricted;}public function shareWithGroupMembersOnlyExcludeGroupsList():array{return [];}}
final class FakeLocks implements \OCP\Lock\ILockingProvider{public array $aHeld=[];public function acquireLock(string $sKey,int $nType):void{if(isset($this->aHeld[$sKey]))throw new \OCP\Lock\LockedException();$this->aHeld[$sKey]=true;}public function releaseLock(string $sKey,int $nType):void{unset($this->aHeld[$sKey]);}}
$oDb=new FakeDb();$oSession=new FakeSession();$oLocks=new FakeLocks();$oService=new \OCA\HcNavigation\Service\LocationHistoryService($oDb,$oSession,$oLocks,$oUsers=new FakeUsers(),new FakeGroups(),$oShares=new FakeShares());
$nNow=time();$aPoint=['lat'=>49.2,'lon'=>16.6,'accuracy'=>10,'captured'=>$nNow-25];
check(!$oService->settings()['active']&&$oService->history()['items']===[]&&$oDb->aTables===[],'default off; no write, object DB parameters');
check(denied(fn()=> $oService->start(false,'dynamic',30,7),403),'explicit consent required');
check(denied(fn()=> $oService->configure('fixed',1,7),400),'invalid interval');
check(denied(fn()=> $oService->configure('fixed',30,999),400),'invalid retention');
$oService->configure('fixed',10,7);
check(denied(fn()=> $oService->start(true,'dynamic',30,7),409),'stale settings require new consent');
$aStart=$oService->start(true,'fixed',10,7);$sToken=$aStart['token'];
check(strlen($sToken)===64&&!isset($oService->settings()['token'])&&$oDb->aTables['hc_nav_hist_cfg'][0]['token_hash']!==$sToken,'token hash only in storage');
check(denied(fn()=> $oService->start(true,'fixed',10,7),409),'second tab denied');
check(denied(fn()=> $oService->publish('bad',$aPoint),403),'wrong token denied');
check(denied(fn()=> $oService->publish($sToken,array_replace($aPoint,['lat'=>91])),400),'invalid coordinates');
check(denied(fn()=> $oService->publish($sToken,array_replace($aPoint,['accuracy'=>101])),400),'invalid accuracy');
check(denied(fn()=> $oService->publish($sToken,array_replace($aPoint,['captured'=>$nNow-40])),400),'stale GPS');
$oDb->bFailInsert=true;check(denied(fn()=> $oService->publish($sToken,$aPoint),0)&&$oService->settings()['received']===0&&$oService->history()['items']===[],'rollback on insert failure');$oDb->bFailInsert=false;
$oService->publish($sToken,$aPoint);$aHistory=$oService->history()['items'];check(count($aHistory)===1&&$aHistory[0]['lat']===49.2&&!isset($aHistory[0]['segment'])&&!isset($aHistory[0]['token_hash']),'private point; no token or segment disclosure');
check($aHistory[0]['expires']>=$nNow+7*86400,'per-point retention');
check(denied(fn()=> $oService->publish($sToken,$aPoint),409),'duplicate rejected');
// Actual live ACL cannot grant history rights.
$oLive=new \OCA\HcNavigation\Service\LiveLocationService($oDb,$oSession,new FakeUsers(),new FakeGroups(),$oLocks,new FakeShares(),new \OCA\HcNavigation\Service\FamilyService($oDb,$oSession,new FakeUsers(),new FakeGroups(),new FakeShares(),$oLocks));$oLive->configure(['reader'],'dynamic',30);$aLive=$oLive->start(true,['reader']);$oLive->publish($aLive['token'],$aPoint);
$oSession->sUid='reader';check(count($oLive->incoming())===1&&$oService->history()['items']===[],'live recipient sees live point, not history');
check(denied(fn()=> $oService->publish($sToken,$aPoint),403),'foreign token denied');$oService->clear(true);check($oService->history()['items']===[],'reader clear scoped to reader');
$oSession->sUid='admin';check($oService->history()['items']===[],'no admin override');$oSession->sUid='';check(denied(fn()=> $oService->history(),403),'anonymous denied');
$oSession->sUid='owner';check(count($oService->history()['items'])===1,'foreign clear did not erase owner');
$oService->configure('dynamic',30,1);check(!$oService->settings()['active']&&denied(fn()=> $oService->publish($sToken,$aPoint),403),'configuration revokes old session');check($oService->history()['items'][0]['expires']===$aHistory[0]['expires'],'retention change preserves existing expiry');
$aNew=$oService->start(true,'dynamic',30,1);$sNew=$aNew['token'];$oService->stop($sToken);check($oService->settings()['active'],'old stop does not revoke replacement');check(denied(fn()=> $oService->publish($sNew,$aPoint),409),'restart cannot bypass duplicate');
$oService->publish($sNew,array_replace($aPoint,['captured'=>$nNow-10]));$aHistory=$oService->history()['items'];check(count($aHistory)===2&&$aHistory[1]['break']&&$aHistory[1]['expires']<$aHistory[0]['expires'],'new segment and new retention');
check(denied(fn()=> $oService->clear(false),403),'delete requires confirmation');
$oDb->aTables['hc_nav_hist_point'][0]['expires_at']=$nNow-1;check(count($oService->history()['items'])===1,'expired hidden before cron');$oService->purgeExpired();check(count($oDb->aTables['hc_nav_hist_point'])===1,'expired removed without valid point loss');
$oDb->aTables['hc_nav_hist_cfg'][0]['expires_at']=$nNow-1;check(denied(fn()=> $oService->publish($sNew,$aPoint),403),'expired session denied');
$oService->clear(true);check(!$oService->settings()['active']&&$oService->history()['items']===[]&&denied(fn()=> $oService->publish($sNew,$aPoint),403),'clear revokes old session and deletes');check($oLive->settings()['active'],'private clear does not stop live');
// Synthetic pagination fixture; all points within 7 days, distinct seconds, include another owner.
$aRows=[];for($nI=1;$nI<=1005;$nI++)$aRows[]=['owner'=>'owner','captured_at'=>$nNow-$nI*10,'expires_at'=>$nNow+86400,'segment'=>'fixture','sample'=>'{"lat":49.2,"lon":16.6,"accuracy":10}'];$aRows[]=['owner'=>'reader','captured_at'=>$nNow-5,'expires_at'=>$nNow+86400,'segment'=>'fixture','sample'=>'{"lat":50,"lon":17,"accuracy":10}'];$oDb->aTables['hc_nav_hist_point']=$aRows;
$aPage=$oService->history(0,7);$aOlder=$oService->history($aPage['next'],7);check(count($aPage['items'])===1000&&count($aOlder['items'])===5&&$aOlder['next']===null,'bounded cursor pagination without overlap');check($aPage['items'][0]['captured']>$aOlder['items'][4]['captured'],'chronological pages');
// 1.4.0: isolated regression of explicit time-limited history grants.
check($oService->sharing()['items']===[],'history sharing disabled by default');
check(denied(fn()=> $oService->share('reader',7,false),403),'history grant requires explicit consent');
check(denied(fn()=> $oService->share('owner',7,true),400),'self grant denied');
check(denied(fn()=> $oService->share('missing',7,true),400),'unknown user denied');
$aGrant=$oService->share('reader',7,true);check($aGrant['until']===$nNow-10&&$aGrant['expires']>=time()+86399,'snapshot cutoff and expiry');
$oDb->aTables['hc_nav_hist_point'][]=['owner'=>'owner','captured_at'=>$nNow,'expires_at'=>$nNow+86400,'segment'=>'new','sample'=>'{"lat":51,"lon":17,"accuracy":10}'];
$oSession->sUid='reader';check(count($oService->incoming()['items'])===1,'reader sees own incoming grant');$aShared=$oService->sharedHistory('owner',0,7);check(count($aShared['items'])===1000&&$aShared['items'][999]['lat']===49.2,'new points excluded; page bounded');check($aShared['items'][999]['expires']<=$aGrant['expires'],'point visibility bounded by grant expiry');check(count($oService->sharedHistory('owner',$aShared['next'],7)['items'])===5,'shared cursor pagination');
$oService->revoke('reader');check(count($oService->sharedHistory('owner',0,7)['items'])===1000,'recipient cannot revoke owners grant through own API');
$oSession->sUid='admin';check(denied(fn()=> $oService->sharedHistory('owner'),403),'admin cannot read without grant');$oSession->sUid='other';check(denied(fn()=> $oService->sharedHistory('owner'),403),'unrelated user cannot read');
$oSession->sUid='reader';$oShares->bDisabled=true;check(denied(fn()=> $oService->sharedHistory('owner'),403),'Nextcloud disabled sharing enforced on read');$oShares->bDisabled=false;$oUsers->aDisabled=['owner'];check(denied(fn()=> $oService->sharedHistory('owner'),403),'disabled owner denied');$oUsers->aDisabled=[];
$oSession->sUid='owner';$oService->share('reader2',7,true);$oShares->bRestricted=true;check(denied(fn()=> $oService->share('other',7,true),400),'group-only policy blocks unrelated recipient');$oSession->sUid='reader2';check(denied(fn()=> $oService->sharedHistory('owner'),403),'group-only restriction applies to existing grant');$oShares->bRestricted=false;$oSession->sUid='owner';$oService->revoke('reader2');$oService->revoke('reader');$oSession->sUid='reader';check(denied(fn()=> $oService->sharedHistory('owner'),403)&&$oService->incoming()['items']===[],'revocation immediate');
$oSession->sUid='owner';$oService->share('reader',7,true);$oDb->aTables['hc_nav_hist_acl'][0]['expires_at']=time()-1;$oSession->sUid='reader';check(denied(fn()=> $oService->sharedHistory('owner'),403),'expired grant denied before cleanup');$oService->purgeExpired();check($oDb->aTables['hc_nav_hist_acl']===[],'expired grant cleanup');
$oSession->sUid='owner';$oService->share('reader',7,true);$oService->deleteAccount('reader');check($oService->sharing()['items']===[],'recipient account removal revokes access');
// Restore unrelated synthetic point to verify owner deletion isolation.
$oDb->aTables['hc_nav_hist_point'][]=['owner'=>'reader','captured_at'=>$nNow-5,'expires_at'=>$nNow+86400,'segment'=>'fixture','sample'=>'{"lat":50,"lon":17,"accuracy":10}'];
$oService->share('reader',7,true);$oSession->sUid='reader';$oService->clear(true);check(count($oService->sharedHistory('owner',0,7)['items'])===1000,'recipient clear does not delete owner points');$oSession->sUid='owner';$aPreserved=$oDb->aTables['hc_nav_hist_point'];$oService->clear(true);check($oService->sharing()['items']===[],'owner clear revokes all history grants');$oDb->aTables['hc_nav_hist_point']=$aPreserved;$oDb->aTables['hc_nav_hist_point'][]=['owner'=>'reader','captured_at'=>$nNow-5,'expires_at'=>$nNow+86400,'segment'=>'fixture','sample'=>'{"lat":50,"lon":17,"accuracy":10}'];$oService->share('reader',7,true);$oService->deleteAccount('owner');check($oDb->aTables['hc_nav_hist_acl']===[],'owner account removal revokes grants');check(count($oDb->aTables['hc_nav_hist_point'])===1&&$oDb->aTables['hc_nav_hist_point'][0]['owner']==='reader'&&!$oService->settings()['active'],'account cleanup scoped');check($oLocks->aHeld===[],'all locks released');
/* 2026-12-10 / 1.7.1: retention and unrestricted own viewing; shared snapshots remain bounded. */
$oDb=new FakeDb();$oSession=new FakeSession();$oUsers=new FakeUsers();$oLocks=new FakeLocks();$oShares=new FakeShares();$oService=new \OCA\HcNavigation\Service\LocationHistoryService($oDb,$oSession,$oLocks,$oUsers,new FakeGroups(),$oShares);
foreach([90,180,365,0] as $nDays)check($oService->configure('dynamic',30,$nDays)['days']===$nDays,'retention option '.$nDays);
$sToken=$oService->start(true,'dynamic',30,0)['token'];$nNow=time();$oService->publish($sToken,['lat'=>49.2,'lon'=>16.6,'accuracy'=>10,'captured'=>$nNow-5]);$oService->stop($sToken);
check($oService->history(0,0)['items'][0]['expires']===253402300799,'no automatic expiration');
$oDb->aTables['hc_nav_hist_point'][]=['owner'=>'owner','captured_at'=>$nNow-400*86400,'expires_at'=>253402300799,'segment'=>'fixture','sample'=>'{"lat":49,"lon":16,"accuracy":10}'];
check(count($oService->history(0,0)['items'])===2&&count($oService->history(0,365)['items'])===1,'all own history includes old points');$oService->purgeExpired();check(count($oService->history(0,0)['items'])===2,'cleanup preserves nonexpiring points');
check(denied(fn()=> $oService->share('reader',0,true),400),'unrestricted own retention does not enlarge grants');

}
