<?php
/** 2026-12-06 / 1.1.18: izolovaný test skutečné služby Core s paměťovou DB a zámkem.
 * Předpony: a pole, o objekt, s text, n číslo, fn callback, b boolean. Nejde o CP21. */
namespace OCP { interface IDBConnection {} interface IConfig {} interface IGroupManager {} interface IUserManager {} }
namespace OCP\Share { interface IManager {} }
namespace OCP\DB\QueryBuilder { interface IQueryBuilder {} }
namespace OCP\Lock { interface ILockingProvider { const LOCK_EXCLUSIVE=2; } class LockedException extends \RuntimeException {} }
namespace {
/** Paměťový výsledek SELECT. */
class AclResult { public function __construct(private array $aRows) {} public function fetchAllAssociative(): array {return $this->aRows;} }
/** Minimální simulace query builderu pro operace kontroly ACL. */
class AclQuery {
    private string $sTable=''; private array $aWhere=[];
    public function __construct(private AclDb $oDb) {}
    public function select($sColumn): self {return $this;}
    public function from($sTable): self {$this->sTable=$sTable;return $this;}
    public function expr(): self {return $this;}
    public function eq($sColumn,$oValue): array {return [$sColumn,$oValue];}
    public function createNamedParameter($oValue) {return $oValue;}
    public function andWhere($aCondition): self {$this->aWhere[]=$aCondition;return $this;}
    public function executeQuery(): AclResult {return new AclResult(array_values(array_filter($this->oDb->aTables[$this->sTable]??[],function($aRow){foreach($this->aWhere as [$sColumn,$oValue])if(($aRow[$sColumn]??null)!==$oValue)return false;return true;})));}
    public function insert($sTable): self {throw new \LogicException('Unexpected INSERT');}
    public function update($sTable): self {throw new \LogicException('Unexpected UPDATE');}
    public function delete($sTable): self {throw new \LogicException('Unexpected DELETE');}
}
class AclDb implements \OCP\IDBConnection {public array $aTables=[];public function getQueryBuilder(): AclQuery{return new AclQuery($this);}}
class AclUsers implements \OCP\IUserManager {public function get($sUid): object{return (object)['uid'=>$sUid];}}
class AclGroups implements \OCP\IGroupManager {public function getUserGroupIds($oUser): array{return $oUser->uid==='admin'?['admins']:[];}}
class AclConfig implements \OCP\IConfig {}
class AclShares implements \OCP\Share\IManager {}
class AclLock implements \OCP\Lock\ILockingProvider {public function acquireLock($sKey,$nType): void{} public function releaseLock($sKey,$nType): void{}}
/** Vyžaduje konkrétní kód chyby, nikoli libovolné selhání. */
function expectCode(callable $fnAction,int $nCode): void {try{$fnAction();}catch(\RuntimeException $oError){if($oError->getCode()===$nCode)return;throw $oError;}throw new \LogicException('Expected HTTP '.$nCode);}
if(!isset($argv[1]))throw new \InvalidArgumentException('Usage: php tests/core_read_acl_mock.php /path/to/core');
require $argv[1].'/src/lib/Service/MutationLock.php';
require $argv[1].'/src/lib/Service/ListsService.php';
$oDb=new AclDb();
$oDb->aTables=[
'hc_core_lists'=>[['namespace'=>'hc_navigation','id'=>'x','owner'=>'kytka','archived'=>0,'parent_id'=>null],['namespace'=>'hc_navigation','id'=>'sub','owner'=>'kytka','archived'=>0,'parent_id'=>'x'],['namespace'=>'hc_navigation','id'=>'mine','owner'=>'admin','archived'=>0,'parent_id'=>null]],
'hc_core_list_acl'=>[['list_id'=>'x','target_type'=>'user','target_id'=>'admin','permission'=>'read']],
'hc_core_places'=>[['id'=>'p','list_id'=>'mine','payload'=>'{}','position'=>0],['id'=>'q','list_id'=>'x','payload'=>'{}','position'=>0]],
'hc_core_place_acl'=>[]];
$oService=new \OCA\HcSharedAppCore\Service\ListsService($oDb,new AclConfig(),new AclGroups(),new AclUsers(),new \OCA\HcSharedAppCore\Service\MutationLock(new AclLock()),new AclShares());
$aInput=['name'=>'test','lat'=>49,'lon'=>16];
expectCode(fn()=>$oService->addPlace('hc_navigation','admin','x',$aInput),403);
expectCode(fn()=>$oService->addPlace('hc_navigation','admin','sub',$aInput),403);
expectCode(fn()=>$oService->movePlace('hc_navigation','admin','mine','p','x'),403);
expectCode(fn()=>$oService->editPlace('hc_navigation','admin','x','q',$aInput),403);
expectCode(fn()=>$oService->removePlace('hc_navigation','admin','x','q'),403);
$oDb->aTables['hc_core_list_acl']=[['list_id'=>'x','target_type'=>'group','target_id'=>'admins','permission'=>'read']];
expectCode(fn()=>$oService->addPlace('hc_navigation','admin','x',$aInput),403);
$oDb->aTables['hc_core_list_acl']=[];
expectCode(fn()=>$oService->addPlace('hc_navigation','admin','x',$aInput),404);
echo "PASS: actual Core service denies direct/group/inherited READ add, move, edit, delete; no grant = 404.\n";
}
