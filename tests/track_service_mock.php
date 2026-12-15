<?php
declare(strict_types=1);
/** 2026-12-06 / 1.1.7: izolované testovací dvojníky OCP, ne skutečný Nextcloud.
 * Předpony o objekt, a pole, s text, n číslo, b bool, fn callback, m smíšený typ.
 * Testuje doménovou službu s dočasnými soubory a simulovanými DB, relací a ACL.
 */
namespace OCP { interface IDBConnection {} interface IUserSession {} interface IUserManager {} interface IGroupManager {} }
namespace OCP\Files { interface IAppData {} class NotFoundException extends \RuntimeException {} }
namespace OCP\Files\SimpleFS { interface ISimpleFolder {} }
namespace OCP\DB\QueryBuilder { interface IQueryBuilder {const PARAM_BOOL=1;const PARAM_STR=2;const PARAM_INT=3;} }
namespace OCP\Lock { interface ILockingProvider {const LOCK_EXCLUSIVE=2;} class LockedException extends \RuntimeException {} }
namespace OCP\Share { interface IManager {} }
namespace {
require __DIR__.'/../src/lib/Service/TrackService.php';
if(!function_exists('mb_strlen')){function mb_strlen(string $sValue):int{return strlen($sValue);}}
/** Vyhodnotí podmínku nebo vyvolá chybu; test nemůže projít bez assert konfigurace. */
function check(bool $bOk,string $sLabel):void{if(!$bOk)throw new \RuntimeException('FAIL: '.$sLabel);echo 'PASS: '.$sLabel.PHP_EOL;}
/** Vykoná akci a ověří doménovou chybu. */
function rejected(\Closure $fnAction,int $nCode):bool{try{$fnAction();return false;}catch(\Throwable $oError){return $oError->getCode()===$nCode;}}
/** Simulovaná DB se zachovaným stavem mezi instancemi služby. */
final class FakeDb implements \OCP\IDBConnection {
    public array $aTables=[];private array $aBackup=[];
    public function getQueryBuilder():FakeQuery{return new FakeQuery($this);}
    public function beginTransaction():void{$this->aBackup=$this->aTables;}
    public function commit():void{$this->aBackup=[];}
    public function rollBack():void{$this->aTables=$this->aBackup;}
}
/** Minimalistická interpretace parametrizovaných operací používaných službou. */
final class FakeQuery {
    private string $sTable='',$sMode='select';private array $aWhere=[],$aValues=[];
    public function __construct(private FakeDb $oDb){}
    public function select(string ...$aFields):self{return $this;}
    public function from(string $sTable):self{$this->sTable=$sTable;return $this;}
    public function insert(string $sTable):self{$this->sMode='insert';return $this->from($sTable);}
    public function update(string $sTable):self{$this->sMode='update';return $this->from($sTable);}
    public function delete(string $sTable):self{$this->sMode='delete';return $this->from($sTable);}
    public function setValue(string $sColumn,mixed $mValue):self{$this->aValues[$sColumn]=$mValue;return $this;}
    public function set(string $sColumn,mixed $mValue):self{return $this->setValue($sColumn,$mValue);}
    public function expr():self{return $this;}
    public function createNamedParameter(mixed $mValue,mixed $mType=null):mixed{return $mValue;}
    public function eq(string $sColumn,mixed $mValue):array{return [$sColumn,$mValue];}
    public function andWhere(array $aCondition):self{$this->aWhere[]=$aCondition;return $this;}
    public function where(array $aCondition):self{$this->aWhere=[$aCondition];return $this;}
    private function matches(array $aRow):bool{foreach($this->aWhere as [$sColumn,$mValue])if(($aRow[$sColumn]??null)!==$mValue)return false;return true;}
    public function executeQuery():self{return $this;}
    public function closeCursor():void{}
    public function fetchAllAssociative():array{return array_values(array_filter($this->oDb->aTables[$this->sTable]??[],fn($aRow)=>$this->matches($aRow)));}
    public function executeStatement():void{if($this->sMode==='insert'){$this->oDb->aTables[$this->sTable][]=$this->aValues;return;}$aRows=$this->oDb->aTables[$this->sTable]??[];foreach($aRows as $nIndex=>$aRow)if($this->matches($aRow)){if($this->sMode==='delete')unset($aRows[$nIndex]);else $aRows[$nIndex]=array_replace($aRow,$this->aValues);}$this->oDb->aTables[$this->sTable]=array_values($aRows);}
}
/** Fyzické dočasné soubory přes testovací rozhraní AppData. */
final class FakeData implements \OCP\Files\IAppData {
    public function __construct(private string $sRoot){}
    public function getFolder(string $sName):FakeFolder{if(!is_dir($this->sRoot.'/'.$sName))throw new \OCP\Files\NotFoundException();return new FakeFolder($this->sRoot.'/'.$sName);}
    public function newFolder(string $sName):FakeFolder{mkdir($this->sRoot.'/'.$sName);return $this->getFolder($sName);}
}
final class FakeFolder implements \OCP\Files\SimpleFS\ISimpleFolder {
    public function __construct(private string $sRoot){}
    public function getFile(string $sName):FakeFile{if(!is_file($this->sRoot.'/'.$sName))throw new \OCP\Files\NotFoundException();return new FakeFile($this->sRoot.'/'.$sName);}
    public function newFile(string $sName):FakeFile{touch($this->sRoot.'/'.$sName);return $this->getFile($sName);}
}
final class FakeFile {
    public function __construct(private string $sPath){}
    public function putContent(string $sBytes):void{file_put_contents($this->sPath,$sBytes);}
    public function getContent():string{return file_get_contents($this->sPath);}
    public function delete():void{unlink($this->sPath);}
}
final class FakeUser {
    public function __construct(private string $sUid){}
    public function getUID():string{return $this->sUid;}
    public function isEnabled():bool{return true;}
}
final class FakeSession implements \OCP\IUserSession {public string $sUid='owner';public function getUser():FakeUser{return new FakeUser($this->sUid);}}
final class FakeUsers implements \OCP\IUserManager {public function get(string $sUid):?FakeUser{return in_array($sUid,['owner','reader','editor','stranger'],true)?new FakeUser($sUid):null;}}
final class FakeGroup {public function hideFromCollaboration():bool{return false;}}
final class FakeGroups implements \OCP\IGroupManager {
    public array $aGroups=['owner'=>['cycling'],'reader'=>['cycling'],'editor'=>[],'stranger'=>[]];
    public function getUserGroupIds(FakeUser $oUser):array{return $this->aGroups[$oUser->getUID()]??[];}
    public function get(string $sId):?FakeGroup{return $sId==='cycling'?new FakeGroup():null;}
}
final class FakeLock implements \OCP\Lock\ILockingProvider {public array $aHeld=[];public function acquireLock(string $sKey,int $nType):void{if(isset($this->aHeld[$sKey]))throw new \OCP\Lock\LockedException();$this->aHeld[$sKey]=true;}public function releaseLock(string $sKey,int $nType):void{unset($this->aHeld[$sKey]);}}
final class FakeSharing implements \OCP\Share\IManager {public bool $bDisabled=false;public function sharingDisabledForUser(string $sUid):bool{return $this->bDisabled;}public function shareWithGroupMembersOnly():bool{return false;}public function shareWithGroupMembersOnlyExcludeGroupsList():array{return [];}public function allowGroupSharing():bool{return true;}}
$sTmp=sys_get_temp_dir().'/hcnav-test-'.bin2hex(random_bytes(6));mkdir($sTmp);
try{
    $oDb=new FakeDb();$oData=new FakeData($sTmp);$oSession=new FakeSession();$oUsers=new FakeUsers();$oGroups=new FakeGroups();$oLocks=new FakeLock();$oSharing=new FakeSharing();
    $fnService=fn()=>new \OCA\HcNavigation\Service\TrackService($oDb,$oData,$oSession,$oUsers,$oGroups,$oLocks,$oSharing);
    $oService=$fnService();$sBytes='<gpx><rte><rtept lat="1" lon="2"/><rtept lat="2" lon="3"/></rte></gpx>';
    $aRow=$oService->create('test.gpx','Ride',0,base64_encode($sBytes));$sId=$aRow['id'];
    check(is_file($sTmp.'/tracks/'.$sId)&&file_get_contents($sTmp.'/tracks/'.$sId)===$sBytes,'original on disk, byte-identical');
    $oService=$fnService();check(count($oService->listing())===1&&$oService->original($sId)['bytes']===$sBytes,'new service instance restores track');
    check($oService->create('copy.gpx','Copy',0,base64_encode($sBytes))['duplicate']===true&&count($oService->listing())===1,'duplicate detection');
    check(rejected(fn()=>$oService->create('../unsafe.gpx','Invalid',0,base64_encode($sBytes)),0),'unsafe path rejected');
    $oSession->sUid='stranger';check($oService->listing()===[]&&rejected(fn()=>$oService->original($sId),404)&&rejected(fn()=>$oService->rename($sId,'evil'),404),'unshared user cannot read or edit');
    $oSession->sUid='owner';$oService->share($sId,'user','reader','read');$oService->share($sId,'user','editor','edit');
    $oSession->sUid='reader';check($oService->listing()[0]['permission']==='read'&&$oService->original($sId)['bytes']===$sBytes,'read grant sees original');
    check(rejected(fn()=>$oService->rename($sId,'no'),403)&&rejected(fn()=>$oService->remove($sId),403)&&rejected(fn()=>$oService->share($sId,'user','stranger','read'),403),'read grant cannot mutate or share');
    $oSession->sUid='editor';check($oService->rename($sId,'Renamed')['name']==='Renamed'&&rejected(fn()=>$oService->shares($sId),403),'edit grant renames but cannot manage sharing');
    $oSession->sUid='owner';$oService->share($sId,'user','reader','');$oService->share($sId,'group','cycling','read');$oSession->sUid='reader';check($oService->listing()[0]['permission']==='read','group grant');$oGroups->aGroups['reader']=[];check($oService->listing()===[]&&rejected(fn()=>$oService->original($sId),404),'group departure revokes access');
    $oSession->sUid='owner';$oSharing->bDisabled=true;check(rejected(fn()=>$oService->share($sId,'user','stranger','read'),403),'Nextcloud sharing policy enforced');
    $oSession->sUid='editor';$oService->remove($sId);check($oService->listing()===[]&&rejected(fn()=>$oService->original($sId),404)&&is_file($sTmp.'/tracks/'.$sId),'logical deletion blocks access, preserves bytes');
    check($oLocks->aHeld===[],'locks released');
}finally{foreach(glob($sTmp.'/tracks/*')?:[] as $sPath)unlink($sPath);if(is_dir($sTmp.'/tracks'))rmdir($sTmp.'/tracks');rmdir($sTmp);}
}
