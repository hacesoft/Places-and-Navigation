<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Service;
use OCP\IDBConnection;
use OCP\IUserSession;
use OCP\IUserManager;
use OCP\IGroupManager;
use OCP\Share\IManager;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\DB\QueryBuilder\IParameter;
use OCP\Lock\ILockingProvider;
use OCP\Lock\LockedException;
/** 2026-12-11 / 1.7.4: native notifications, non-expiring new invitations and unique action tokens.
 * 2026-12-10 / 1.7.1: vlastník může přejmenovat skupinu.
 * 2026-12-08 / 1.5.4: vlastní věkové upozornění a serverový čas přehledu.
 * 2026-12-08 / 1.5.3: rodinná živá poloha, grant vázaný na jedinou relaci.
 * 2026-12-08 / 1.5.2: dobrovolné rodinné READ sdílení existující historie s věkovou expirací.
 * 2026-12-08 / 1.5.1: potvrzení vztahů, věková hranice, žádné GPS ACL.
 * 2026-12-08 / 1.5.0: souhlasné členství, izolace skupin, bez oprávnění k poloze.
 * Předpony o objekt, s text, a pole, b bool, n číslo, m smíšený, fn callback. */
final class FamilyService {
    private const GROUPS='hc_nav_family';
    private const MEMBERS='hc_nav_family_mem';
    private const RELATIONS='hc_nav_family_rel';
    private const AGE='hc_nav_family_age';
    private const HISTORY='hc_nav_fam_hist';
    private const LIVE='hc_nav_fam_live';
    private const USER_LIMIT=16;
    private const GROUP_LIMIT=32;
    /** Nativní OCP služby; bez I/O. */
    public function __construct(private IDBConnection $oDb,private IUserSession $oSession,private IUserManager $oUsers,private IGroupManager $oGroups,private IManager $oShares,private ILockingProvider $oLocks,private ?GroupNotifications $oNotifications=null){}
    /** Získá vlastní identitu pouze z autentizované relace. */
    private function uid(): string {$oUser=$this->oSession->getUser();if(!$oUser||!$oUser->isEnabled()||strlen($oUser->getUID())>64)throw new \RuntimeException('Access denied.',403);return $oUser->getUID();}
    /** Jediný krátký zámek pro málo časté změny členství, zahrnuje limity i úklid. */
    private function locked(\Closure $fnAction): mixed {
        $sKey='hc_navigation/family/membership';try{$this->oLocks->acquireLock($sKey,ILockingProvider::LOCK_EXCLUSIVE);}catch(LockedException $oError){throw new \RuntimeException('Location sharing is busy. Try again.',409);}
        try{return $fnAction();}finally{$this->oLocks->releaseLock($sKey,ILockingProvider::LOCK_EXCLUSIVE);}
    }
    /** Zajistí atomické vytvoření nebo zrušení skupiny. */
    private function transaction(\Closure $fnAction): mixed {$this->oDb->beginTransaction();try{$mResult=$fnAction();$this->oDb->commit();return $mResult;}catch(\Throwable $oError){$this->oDb->rollBack();throw $oError;}}
    /** Typ parametru odpovídá skutečnému OCP rozhraní. */
    private function param(IQueryBuilder $oQuery,mixed $mValue): IParameter {return $oQuery->createNamedParameter($mValue,is_int($mValue)?IQueryBuilder::PARAM_INT:IQueryBuilder::PARAM_STR);}
    /** Připojí výhradně interní rovnostní podmínky k dotazu. */
    private function where(IQueryBuilder $oQuery,array $aWhere): void {$bFirst=true;foreach($aWhere as $sColumn=>$mValue){$oExpr=$oQuery->expr()->eq($sColumn,$this->param($oQuery,$mValue));if($bFirst)$oQuery->where($oExpr);else $oQuery->andWhere($oExpr);$bFirst=false;}}
    /** Omezený výběr a uzavření kurzoru. */
    private function rows(string $sTable,array $aWhere,int $nLimit): array {$oQuery=$this->oDb->getQueryBuilder();$oQuery->select('*')->from($sTable)->setMaxResults($nLimit);$this->where($oQuery,$aWhere);$oResult=$oQuery->executeQuery();try{return $oResult->fetchAllAssociative();}finally{$oResult->closeCursor();}}
    /** Parametrizovaný insert; sloupce pouze ze serveru. */
    private function insert(string $sTable,array $aValues): void {$oQuery=$this->oDb->getQueryBuilder();$oQuery->insert($sTable);foreach($aValues as $sColumn=>$mValue)$oQuery->setValue($sColumn,$this->param($oQuery,$mValue));$oQuery->executeStatement();}
    /** Omezený výmaz členství nebo skupiny; nikdy ne GPS dat. */
    private function remove(string $sTable,array $aWhere): void {$oQuery=$this->oDb->getQueryBuilder();$oQuery->delete($sTable);$this->where($oQuery,$aWhere);$oQuery->executeStatement();}
    /** Ověří přesnou existující a aktivní identitu. */
    private function enabled(string $sUid): bool {$oUser=$this->oUsers->get($sUid);return $oUser!==null&&$oUser->getUID()===$sUid&&$oUser->isEnabled();}
    /** Respektuje aktuální globální omezení sdílení Nextcloudu. */
    private function allowed(string $sOwner,string $sTarget): bool {
        if($sOwner===$sTarget||!$this->enabled($sOwner)||!$this->enabled($sTarget)||$this->oShares->sharingDisabledForUser($sOwner))return false;
        if(!$this->oShares->shareWithGroupMembersOnly())return true;
        return array_intersect(array_diff($this->oGroups->getUserGroupIds($this->oUsers->get($sOwner)),$this->oShares->shareWithGroupMembersOnlyExcludeGroupsList()),$this->oGroups->getUserGroupIds($this->oUsers->get($sTarget)))!==[];
    }
    /** Formát identifikátoru je pevný, nelze zvolit cizí skupinu přes jinou kolaci. */
    private function group(string $sId): array {
        if(!preg_match('/\A[a-f0-9]{32}\z/D',$sId))throw new \RuntimeException('Access denied.',403);
        $aGroup=$this->rows(self::GROUPS,['id'=>$sId],1)[0]??null;if(!$aGroup||$aGroup['id']!==$sId||!$this->enabled($aGroup['owner']))throw new \RuntimeException('Access denied.',403);return $aGroup;
    }
    /** Klíč přesné identity nezávislý na DB kolaci. */
    private function key(string $sUid): string {return hash('sha256',$sUid);}
    /** Najde pouze přesný řádek členství. */
    private function member(string $sId,string $sUid): ?array {$aRow=$this->rows(self::MEMBERS,['family_id'=>$sId,'uid_key'=>$this->key($sUid)],1)[0]??null;return $aRow&&$aRow['uid']===$sUid?$aRow:null;}
    /** Aktivní členství nebo dosud platná pozvánka. */
    private function valid(array $aRow): bool {return $aRow['status']==='accepted'||($aRow['status']==='pending'&&((int)$aRow['expires_at']===0||(int)$aRow['expires_at']>time()));}
    /** Odstraní jen vypršelou pozvánku; běží pod zámkem. */
    private function prune(array $aWhere): void {foreach($this->rows(self::MEMBERS,$aWhere,self::GROUP_LIMIT+1) as $aRow)if(!$this->valid($aRow))$this->remove(self::MEMBERS,['family_id'=>$aRow['family_id'],'uid_key'=>$aRow['uid_key']]);}
    /** Limit pro součet členství a pozvánek konkrétního účtu. */
    private function capacity(string $sUid): void {$aWhere=['uid_key'=>$this->key($sUid)];$this->prune($aWhere);if(count($this->rows(self::MEMBERS,$aWhere,self::USER_LIMIT))>=self::USER_LIMIT)throw new \InvalidArgumentException('Family membership limit reached.');}
    /** Vytvoří interní řádek členství. */
    private function addMember(string $sId,string $sUid,string $sStatus,int $nExpires,string $sToken=''): void {$this->insert(self::MEMBERS,['family_id'=>$sId,'uid_key'=>$this->key($sUid),'uid'=>$sUid,'status'=>$sStatus,'expires_at'=>$nExpires,'invite_token'=>$sToken]);}
    /** Vlastník skupiny spravuje pouze členství, žádné GPS oprávnění. */
    private function owned(string $sId,string $sUid): array {$aGroup=$this->group($sId);if($aGroup['owner']!==$sUid||($this->member($sId,$sUid)['status']??'')!=='accepted')throw new \RuntimeException('Access denied.',403);return $aGroup;}
    /** Ověří oba aktivní členy stejné skupiny a aktuální omezení sdílení. */
    private function pair(string $sId,string $sAdult,string $sChild): array {
        $aGroup=$this->group($sId);
        foreach([$sAdult,$sChild] as $sUid){if(($this->member($sId,$sUid)['status']??'')!=='accepted'||!$this->enabled($sUid)||($sUid!==$aGroup['owner']&&!$this->allowed($aGroup['owner'],$sUid)))throw new \RuntimeException('Access denied.',403);}
        if(!$this->allowed($sAdult,$sChild)||!$this->allowed($sChild,$sAdult))throw new \RuntimeException('Access denied.',403);
        return $aGroup;
    }
    /** Vrací vlastní uloženou hranici plnoletosti; přesná identita je kontrolována. */
    private function age(string $sUid): ?int {$aRow=$this->rows(self::AGE,['uid_key'=>$this->key($sUid)],1)[0]??null;return $aRow&&$aRow['uid']===$sUid?(int)$aRow['adult_at']:null;}
    /** Vypočte vlastní informační upozornění z UTC hranice a serverového času; nemění práva. */
    private function adulthoodNotice(?int $nAdultAt,int $nNow): ?string {
        if($nAdultAt===null)return null;
        $nDelta=$nAdultAt-$nNow;
        if($nDelta<=0)return $nDelta>=-30*86400?'reached':null;
        if($nDelta<=7*86400)return 'week';
        if($nDelta<=30*86400)return 'month';
        return null;
    }
    /** Validuje ISO datum, vrací UTC půlnoc 18. narozenin; 29. únor se zkrátí na 28. únor. Bez I/O. */
    private function adultAt(string $sBirth): int {
        if(!preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/D',$sBirth,$aParts))throw new \InvalidArgumentException('Invalid birth date.');
        $nYear=(int)$aParts[1];$nMonth=(int)$aParts[2];$nDay=(int)$aParts[3];
        if($nYear<1900||$nYear>2100||!checkdate($nMonth,$nDay,$nYear))throw new \InvalidArgumentException('Invalid birth date.');
        $oBirth=new \DateTimeImmutable($sBirth.'T00:00:00Z');if($oBirth->getTimestamp()>time())throw new \InvalidArgumentException('Invalid birth date.');
        if(!checkdate($nMonth,$nDay,$nYear+18))$nDay=28;
        return (new \DateTimeImmutable(sprintf('%04d-%02d-%02dT00:00:00Z',$nYear+18,$nMonth,$nDay)))->getTimestamp();
    }
    /** Najde přesný vztah pouze podle serverových identit. */
    private function relation(string $sId,string $sAdult,string $sChild): ?array {
        $aRow=$this->rows(self::RELATIONS,['family_id'=>$sId,'adult_key'=>$this->key($sAdult),'child_key'=>$this->key($sChild)],1)[0]??null;
        return $aRow&&$aRow['adult']===$sAdult&&$aRow['child']===$sChild?$aRow:null;
    }
    /** Stav se počítá při každém čtení; nikdy nejde o oprávnění k poloze. */
    private function relationStatus(array $aRow): string {
        $nAge=$this->age($aRow['child']);$nAdultAge=$this->age($aRow['adult']);
        if(($nAge!==null&&$nAge<=time())||($nAdultAge!==null&&$nAdultAge>time()))return 'ended';
        if($aRow['status']==='pending')return (int)$aRow['expires_at']>time()?'pending':'ended';
        return $aRow['status']==='accepted'&&$nAge!==null?'accepted':'ended';
    }
    /** Interní klíč vztahu; vstupy nejsou SQL identifikátory. */
    private function relationKey(string $sId,string $sAdult,string $sChild): array {return ['family_id'=>$sId,'adult_key'=>$this->key($sAdult),'child_key'=>$this->key($sChild)];}
    /** Ověří platný vztah, členství i věk; žádná výjimka pro vlastníka nebo admina. */
    private function activeRelation(string $sId,string $sAdult,string $sChild): array {
        $this->pair($sId,$sAdult,$sChild);$aRelation=$this->relation($sId,$sAdult,$sChild);
        if(!$aRelation||$this->relationStatus($aRelation)!=='accepted')throw new \RuntimeException('Access denied.',403);
        return $aRelation;
    }
    /** Pouze existující platné rodinné READ oprávnění; volá se pod rodinným zámkem. */
    private function historyGrant(string $sId,string $sAdult,string $sChild): ?array {
        $aRow=$this->rows(self::HISTORY,$this->relationKey($sId,$sAdult,$sChild),1)[0]??null;
        if(!$aRow||(int)$aRow['expires_at']<=time())return null;
        return $aRow;
    }
    /** Odstraňuje pouze grant konkrétního vztahu, nikoli historii. */
    private function removeHistoryGrant(string $sId,string $sAdult,string $sChild): void {$this->remove(self::HISTORY,$this->relationKey($sId,$sAdult,$sChild));}
    /** Stejný zámek jako LocationHistoryService; pořadí vždy rodina -> historie. Zamezí snímku při rozpracovaném zápisu. */
    private function historyLocked(string $sUid,\Closure $fnAction): mixed {
        $sKey='hc_navigation/history/'.hash('sha256',$sUid);try{$this->oLocks->acquireLock($sKey,ILockingProvider::LOCK_EXCLUSIVE);}catch(LockedException $oError){throw new \RuntimeException('Location sharing is busy. Try again.',409);}
        try{return $fnAction();}finally{$this->oLocks->releaseLock($sKey,ILockingProvider::LOCK_EXCLUSIVE);}
    }
    /** Vlastník historie dobrovolně sdílí existující body. 31 s rezerva vylučuje později přijaté vzorky. */
    public function shareHistory(string $sId,string $sAdult,int $nDays,bool $bConsent): array {
        $sChild=$this->uid();if(!$bConsent)throw new \RuntimeException('Access denied.',403);
        if(!in_array($nDays,[1,7,30],true))throw new \InvalidArgumentException('Invalid history settings.');
        return $this->locked(fn()=> $this->historyLocked($sChild,fn()=> $this->transaction(function()use($sId,$sAdult,$sChild,$nDays){
            $this->activeRelation($sId,$sAdult,$sChild);$nNow=time();$nExpiry=min($nNow+86400,$this->age($sChild)??0);
            if($nExpiry<=$nNow)throw new \RuntimeException('Access denied.',403);
            $aGrant=$this->relationKey($sId,$sAdult,$sChild)+['from_at'=>$nNow-$nDays*86400,'until_at'=>$nNow-31,'expires_at'=>$nExpiry];
            $this->removeHistoryGrant($sId,$sAdult,$sChild);$this->insert(self::HISTORY,$aGrant);return ['expires'=>$nExpiry];
        })));
    }
    /** Kterákoli strana může rodinný grant okamžitě odvolat. */
    public function revokeHistory(string $sId,string $sAdult,string $sChild): array {
        $sUid=$this->uid();if($sUid!==$sAdult&&$sUid!==$sChild)throw new \RuntimeException('Access denied.',403);
        return $this->locked(function()use($sId,$sAdult,$sChild){if(!$this->relation($sId,$sAdult,$sChild))throw new \RuntimeException('Access denied.',403);$this->removeHistoryGrant($sId,$sAdult,$sChild);return ['revoked'=>true];});
    }
    /** Rodinné čtení pouze pro dospělého adresáta a jen v rozsahu potvrzeného grantu. Rodinný zámek držíme během čtení. */
    public function sharedHistory(string $sId,string $sChild,int $nBefore,int $nDays,LocationHistoryService $oHistory): array {
        $sAdult=$this->uid();if($nBefore<0||!in_array($nDays,[1,7,30],true))throw new \InvalidArgumentException('Invalid history settings.');
        return $this->locked(function()use($sId,$sAdult,$sChild,$nBefore,$nDays,$oHistory){
            $this->activeRelation($sId,$sAdult,$sChild);$aGrant=$this->historyGrant($sId,$sAdult,$sChild);
            if(!$aGrant)throw new \RuntimeException('Access denied.',403);
            $aGrant['expires_at']=min((int)$aGrant['expires_at'],$this->age($sChild)??0);
            $aResult=$oHistory->readFamilyPoints($sChild,$nBefore,$nDays,$aGrant);
            if((int)$aGrant['expires_at']<=time()||$this->relationStatus($this->activeRelation($sId,$sAdult,$sChild))!=='accepted')throw new \RuntimeException('Access denied.',403);
            return $aResult;
        });
    }
    /** Pod zámkem rodiny ověří vybrané vztahy a atomicky založí granty jediné vlastní relace. Pořadí zámků: živá poloha -> rodina. Vstupy: vlastní UID, hash relace, zvolené dvojice a callback zápisu; výstup: stav relace; atomický DB zápis. */
    public function startLiveScope(string $sChild,string $sHash,array $aSelection,\Closure $fnStart): array {
        if($this->uid()!==$sChild||!preg_match('/\A[a-f0-9]{64}\z/D',$sHash)||!$aSelection||count($aSelection)>32)throw new \RuntimeException('Access denied.',403);
        return $this->locked(fn()=> $this->transaction(function()use($sChild,$sHash,$aSelection,$fnStart){
            $aGrants=[];foreach($aSelection as $aPair){
                if(!is_array($aPair)||!is_string($aPair['id']??null)||!is_string($aPair['adult']??null)||strlen($aPair['adult'])>64)throw new \InvalidArgumentException('Invalid location sharing settings.');
                $sId=$aPair['id'];$sAdult=$aPair['adult'];$this->activeRelation($sId,$sAdult,$sChild);
                $aGrants[$sId.':'.$this->key($sAdult)]=$this->relationKey($sId,$sAdult,$sChild)+['adult'=>$sAdult,'child'=>$sChild,'token_hash'=>$sHash];
            }
            $this->remove(self::LIVE,['child_key'=>$this->key($sChild)]);foreach($aGrants as $aGrant)$this->insert(self::LIVE,$aGrant);
            return $fnStart();
        }));
    }
    /** Čte výlučně granty současné relace a znovu ověří vztah, členství, věk a politiku; callback běží pod rodinným zámkem. Vstupy: subjekt, hash, případný příjemce a callback; vrací výsledek callbacku, čte ACL a drží zámek do jeho ukončení. */
    public function withLiveScope(string $sChild,string $sHash,?string $sAdult,\Closure $fnAction): mixed {
        if($this->uid()!==($sAdult??$sChild))throw new \RuntimeException('Access denied.',403);
        return $this->locked(function()use($sChild,$sHash,$sAdult,$fnAction){
            $aWhere=['child_key'=>$this->key($sChild),'token_hash'=>$sHash];if($sAdult!==null)$aWhere['adult_key']=$this->key($sAdult);
            $aValid=[];foreach($this->rows(self::LIVE,$aWhere,32) as $aGrant){
                if($aGrant['child']!==$sChild||$aGrant['token_hash']!==$sHash||($sAdult!==null&&$aGrant['adult']!==$sAdult))continue;
                try{$this->activeRelation($aGrant['family_id'],$aGrant['adult'],$sChild);}catch(\RuntimeException $oError){if($oError->getCode()===403)continue;throw $oError;}
                $aGrant['adult_at']=$this->age($sChild)??0;if($aGrant['adult_at']>time())$aValid[]=$aGrant;
            }return $fnAction($aValid);
        });
    }
    /** Dárce nebo příjemce může odvolat grant vztahu; neovlivní jiné příjemce. Vstup ID rodiny a účastníci; vrací potvrzení, maže jediný grant. */
    public function revokeLive(string $sId,string $sAdult,string $sChild): array {
        $sUid=$this->uid();if($sUid!==$sAdult&&$sUid!==$sChild)throw new \RuntimeException('Access denied.',403);
        return $this->locked(function()use($sId,$sAdult,$sChild){if(!$this->relation($sId,$sAdult,$sChild))throw new \RuntimeException('Access denied.',403);$this->remove(self::LIVE,$this->relationKey($sId,$sAdult,$sChild));return ['revoked'=>true];});
    }
    /** Stav rodinného grantu pro účastníky vztahu; autoritativní čtení polohy má vlastní kontrolu. Vstupy ID rodiny a UID účastníků; vrací čas expirace nebo null, pouze čte DB. */
    private function liveExpiry(string $sId,string $sAdult,string $sChild): ?int {
        $aGrant=$this->rows(self::LIVE,$this->relationKey($sId,$sAdult,$sChild),1)[0]??null;
        if(!$aGrant||$aGrant['adult']!==$sAdult||$aGrant['child']!==$sChild)return null;
        $aLive=$this->rows('hc_nav_live',['owner'=>$sChild],1)[0]??null;
        if(!$aLive||$aLive['owner']!==$sChild||!(int)($aLive['family_only']??0)||$aLive['token_hash']!==$aGrant['token_hash'])return null;
        $nExpiry=min((int)$aLive['expires_at'],$this->age($sChild)??0);return $nExpiry>time()?$nExpiry:null;
    }
    /** Nabídne vztah konkrétnímu členu; ten se musí sám rozhodnout. Žádné GPS oprávnění. */
    public function proposeRelation(string $sId,string $sChild,bool $bConsent): array {
        $sAdult=$this->uid();if(!$bConsent)throw new \RuntimeException('Access denied.',403);
        return $this->locked(fn()=> $this->transaction(function()use($sId,$sAdult,$sChild){
            $this->pair($sId,$sAdult,$sChild);$nAdultAge=$this->age($sAdult);$nChildAge=$this->age($sChild);
            if(($nAdultAge!==null&&$nAdultAge>time())||($nChildAge!==null&&$nChildAge<=time()))throw new \RuntimeException('Access denied.',403);
            $aOld=$this->relation($sId,$sAdult,$sChild);if($aOld){if($this->relationStatus($aOld)!=='ended')throw new \RuntimeException('Family invitation already exists.',409);$this->removeHistoryGrant($sId,$sAdult,$sChild);$this->remove(self::LIVE,$this->relationKey($sId,$sAdult,$sChild));$this->remove(self::RELATIONS,['family_id'=>$sId,'adult_key'=>$this->key($sAdult),'child_key'=>$this->key($sChild)]);}
            $this->insert(self::RELATIONS,['family_id'=>$sId,'adult_key'=>$this->key($sAdult),'child_key'=>$this->key($sChild),'adult'=>$sAdult,'child'=>$sChild,'status'=>'pending','expires_at'=>time()+7*86400]);return ['proposed'=>true];
        }));
    }
    /** Jen oslovený člen potvrdí vztah vlastním datem narození; hranici nelze změnit novou pozvánkou. */
    public function acceptRelation(string $sId,string $sAdult,string $sBirth,bool $bConsent): array {
        $sChild=$this->uid();if(!$bConsent)throw new \RuntimeException('Access denied.',403);
        return $this->locked(fn()=> $this->transaction(function()use($sId,$sAdult,$sChild,$sBirth){
            $this->pair($sId,$sAdult,$sChild);$aRow=$this->relation($sId,$sAdult,$sChild);if(!$aRow||$this->relationStatus($aRow)!=='pending')throw new \RuntimeException('Access denied.',403);
            $nAge=$this->adultAt($sBirth);$nPrior=$this->age($sChild);if($nAge<=time()||($nPrior!==null&&$nPrior!==$nAge))throw new \RuntimeException('Access denied.',403);
            if($nPrior===null)$this->insert(self::AGE,['uid_key'=>$this->key($sChild),'uid'=>$sChild,'adult_at'=>$nAge]);
            $aRow['status']='accepted';$aRow['expires_at']=0;$this->remove(self::RELATIONS,['family_id'=>$sId,'adult_key'=>$this->key($sAdult),'child_key'=>$this->key($sChild)]);$this->insert(self::RELATIONS,$aRow);return ['accepted'=>true];
        }));
    }
    /** Kterákoli strana může vztah zrušit; bez mazání GPS dat a bez resetu věku. */
    public function removeRelation(string $sId,string $sAdult,string $sChild): array {
        $sUid=$this->uid();if($sUid!==$sAdult&&$sUid!==$sChild)throw new \RuntimeException('Access denied.',403);
        return $this->locked(function()use($sId,$sAdult,$sChild){if(!$this->relation($sId,$sAdult,$sChild))throw new \RuntimeException('Access denied.',403);$this->removeHistoryGrant($sId,$sAdult,$sChild);$this->remove(self::LIVE,$this->relationKey($sId,$sAdult,$sChild));$this->remove(self::RELATIONS,['family_id'=>$sId,'adult_key'=>$this->key($sAdult),'child_key'=>$this->key($sChild)]);return ['removed'=>true];});
    }
    /** Vypíše jen vztahy přihlášeného člena; věková hranice se zobrazuje pouze jemu samotnému. */
    private function relations(string $sId,string $sUid): array {
        $aItems=[];foreach(['adult_key','child_key'] as $sColumn)foreach($this->rows(self::RELATIONS,['family_id'=>$sId,$sColumn=>$this->key($sUid)],self::GROUP_LIMIT) as $aRow){
            if($aRow['adult']!==$sUid&&$aRow['child']!==$sUid)continue;
            try{$this->pair($sId,$aRow['adult'],$aRow['child']);}catch(\RuntimeException $oError){if($oError->getCode()===403)continue;throw $oError;}
            $sStatus=$this->relationStatus($aRow);$aGrant=$sStatus==='accepted'?$this->historyGrant($sId,$aRow['adult'],$aRow['child']):null;
            $aItems[]=['adult'=>$aRow['adult'],'child'=>$aRow['child'],'status'=>$sStatus,'historyExpires'=>$aGrant?(int)$aGrant['expires_at']:null,'liveExpires'=>$sStatus==='accepted'?$this->liveExpiry($sId,$aRow['adult'],$aRow['child']):null];
        }return $aItems;
    }
    /** Odebrání členství odstraní všechny jeho vztahy v dané rodině. */
    private function removeMember(string $sId,string $sUid): void {
        foreach(['adult_key','child_key'] as $sColumn){$this->remove(self::HISTORY,['family_id'=>$sId,$sColumn=>$this->key($sUid)]);$this->remove(self::LIVE,['family_id'=>$sId,$sColumn=>$this->key($sUid)]);$this->remove(self::RELATIONS,['family_id'=>$sId,$sColumn=>$this->key($sUid)]);}
        $this->remove(self::MEMBERS,['family_id'=>$sId,'uid_key'=>$this->key($sUid)]);
    }
    /** Výpis jen vlastních skupin a pozvánek; čekající člen nevidí seznam členů. */
    public function index(): array {
        $sUid=$this->uid();return $this->locked(function()use($sUid){$nNow=time();$nAdultAt=$this->age($sUid);$aItems=[];foreach($this->rows(self::MEMBERS,['uid_key'=>$this->key($sUid)],self::USER_LIMIT) as $aOwn){
            if($aOwn['uid']!==$sUid||!$this->valid($aOwn))continue;
            try{$aGroup=$this->group($aOwn['family_id']);}catch(\RuntimeException $oError){if($oError->getCode()===403)continue;throw $oError;}
            $bOwner=$aGroup['owner']===$sUid;if(!$bOwner&&!$this->allowed($aGroup['owner'],$sUid))continue;
            $aMembers=[];if($aOwn['status']==='accepted')foreach($this->rows(self::MEMBERS,['family_id'=>$aGroup['id']],self::GROUP_LIMIT) as $aRow){if(!$this->valid($aRow)||!$this->enabled($aRow['uid'])||(!$bOwner&&$aRow['status']!=='accepted'))continue;if($aRow['uid']!==$aGroup['owner']&&!$this->allowed($aGroup['owner'],$aRow['uid']))continue;$aMembers[]=['user'=>$aRow['uid'],'status'=>$aRow['status'],'owner'=>$aRow['uid']===$aGroup['owner']];}
            $aItems[]=['id'=>$aGroup['id'],'name'=>$aGroup['name'],'owner'=>$aGroup['owner'],'manage'=>$bOwner,'status'=>$aOwn['status'],'expires'=>(int)$aOwn['expires_at'],'members'=>$aMembers,'self'=>$sUid,'relations'=>$aOwn['status']==='accepted'?$this->relations($aGroup['id'],$sUid):[],'adultAt'=>$nAdultAt];
        }return ['items'=>$aItems,'serverNow'=>$nNow,'adulthoodNotice'=>$this->adulthoodNotice($nAdultAt,$nNow)];});
    }
    /** Založí soukromou rodinnou skupinu; žádní další členové. */
    public function create(string $sName): array {
        $sUid=$this->uid();$sName=trim($sName);if($sName===''||strlen($sName)>80||preg_match('/[\x00-\x1f\x7f]/',$sName))throw new \InvalidArgumentException('Invalid family name.');
        return $this->locked(fn()=> $this->transaction(function()use($sUid,$sName){$this->capacity($sUid);$sId=bin2hex(random_bytes(16));$this->insert(self::GROUPS,['id'=>$sId,'owner'=>$sUid,'name'=>$sName]);$this->addMember($sId,$sUid,'accepted',0);return ['id'=>$sId];}));
    }
    /** Přejmenuje pouze skupinu vlastněnou aktuálním účtem, bez změny členů nebo ACL. */
    public function rename(string $sId,string $sName): array {
        $sUid=$this->uid();$sName=trim($sName);if($sName===''||strlen($sName)>80||preg_match('/[\x00-\x1f\x7f]/',$sName))throw new \InvalidArgumentException('Invalid family name.');
        return $this->locked(function()use($sId,$sUid,$sName){$this->owned($sId,$sUid);$oQuery=$this->oDb->getQueryBuilder();$oQuery->update(self::GROUPS)->set('name',$this->param($oQuery,$sName));$this->where($oQuery,['id'=>$sId,'owner'=>$sUid]);$oQuery->executeStatement();return ['id'=>$sId,'name'=>$sName];});
    }
    /** Returns only a valid pending invitation to its exact notification recipient; no GPS data. */
    public function notificationInvitation(string $sId,string $sUser,string $sToken): ?array {
        if(!preg_match('/\A[a-f0-9]{32}\z/D',$sToken))return null;
        try{$aGroup=$this->group($sId);$aOwn=$this->member($sId,$sUser);if(!$aOwn||$aOwn['status']!=='pending'||!$this->valid($aOwn)||!hash_equals((string)($aOwn['invite_token']??''),$sToken)||!$this->allowed($aGroup['owner'],$sUser))return null;return $aGroup;}
        catch(\RuntimeException $oError){if($oError->getCode()===403)return null;throw $oError;}
    }
    /** Create a non-expiring invitation. Resend explicitly replaces a previous pending token. */
    public function invite(string $sId,string $sTarget,bool $bResend=false): array {
        $sUid=$this->uid();if($sTarget===''||strlen($sTarget)>64)throw new \InvalidArgumentException('Sharing with this recipient is unavailable.');
        return $this->locked(function()use($sId,$sUid,$sTarget,$bResend){
            $sToken=bin2hex(random_bytes(16));$sOld=$this->transaction(function()use($sId,$sUid,$sTarget,$sToken,$bResend){$this->owned($sId,$sUid);if(!$this->allowed($sUid,$sTarget))throw new \InvalidArgumentException('Sharing with this recipient is unavailable.');$this->prune(['family_id'=>$sId]);$aOld=$this->member($sId,$sTarget);
                if($aOld&&(!$bResend||$aOld['status']!=='pending'))throw new \RuntimeException('Family invitation already exists.',409);
                if($aOld)$this->remove(self::MEMBERS,['family_id'=>$sId,'uid_key'=>$this->key($sTarget)]);
                $this->capacity($sTarget);if(count($this->rows(self::MEMBERS,['family_id'=>$sId],self::GROUP_LIMIT))>=self::GROUP_LIMIT)throw new \InvalidArgumentException('Family membership limit reached.');$this->addMember($sId,$sTarget,'pending',0,$sToken);return (string)($aOld['invite_token']??'');});
            $this->oNotifications?->clear($sTarget,$sOld);$bSent=$this->oNotifications?->send($sTarget,'group_invite',$sToken,['id'=>$sId])??false;return ['invited'=>true,'notified'=>$bSent];
        });
    }
    /** Only the invited account can accept, with consent; bell actions must match the current nonce. */
    public function accept(string $sId,bool $bConsent,?string $sToken=null): array {
        $sUid=$this->uid();if(!$bConsent)throw new \RuntimeException('Access denied.',403);
        return $this->locked(function()use($sId,$sUid,$sToken){
            [$aGroup,$sOld]=$this->transaction(function()use($sId,$sUid,$sToken){$aGroup=$this->group($sId);$aOwn=$this->member($sId,$sUid);if(!$aOwn||$aOwn['status']!=='pending'||!$this->valid($aOwn)||!$this->allowed($aGroup['owner'],$sUid)||($sToken!==null&&($sToken===''||!hash_equals((string)($aOwn['invite_token']??''),$sToken))))throw new \RuntimeException('Access denied.',403);$this->remove(self::MEMBERS,['family_id'=>$sId,'uid_key'=>$this->key($sUid)]);$this->addMember($sId,$sUid,'accepted',0);return [$aGroup,(string)($aOwn['invite_token']??'')];});
            $this->oNotifications?->clear($sUid,$sOld);$this->oNotifications?->send($aGroup['owner'],'group_accepted',$sOld?:bin2hex(random_bytes(16)),['actor'=>$sUid,'name'=>$aGroup['name']]);return ['accepted'=>true];
        });
    }
    /** Reject a pending invite or leave membership. Bell decline cannot remove accepted membership. */
    public function leave(string $sId,?string $sToken=null): array {
        $sUid=$this->uid();return $this->locked(function()use($sUid,$sId,$sToken){
            [$aGroup,$aOwn]=$this->transaction(function()use($sUid,$sId,$sToken){if(!preg_match('/\A[a-f0-9]{32}\z/D',$sId))throw new \RuntimeException('Access denied.',403);$aGroup=$this->rows(self::GROUPS,['id'=>$sId],1)[0]??null;$aOwn=$this->member($sId,$sUid);if(!$aGroup||$aGroup['owner']===$sUid||!$aOwn||($sToken!==null&&($aOwn['status']!=='pending'||!$this->valid($aOwn)||$sToken===''||!hash_equals((string)($aOwn['invite_token']??''),$sToken))))throw new \RuntimeException('Access denied.',403);$this->removeMember($sId,$sUid);return [$aGroup,$aOwn];});
            if($aOwn['status']==='pending'){$sOld=(string)($aOwn['invite_token']??'');$this->oNotifications?->clear($sUid,$sOld);if($this->enabled($aGroup['owner']))$this->oNotifications?->send($aGroup['owner'],'group_declined',$sOld?:bin2hex(random_bytes(16)),['actor'=>$sUid,'name'=>$aGroup['name']]);}return ['removed'=>true];
        });
    }
    /** Vlastník může odebrat člena nebo pozvánku, nikoli jeho GPS data. */
    public function revoke(string $sId,string $sTarget): array {$sUid=$this->uid();return $this->locked(function()use($sId,$sUid,$sTarget){$sToken=$this->transaction(function()use($sId,$sUid,$sTarget){$this->owned($sId,$sUid);$aOwn=$this->member($sId,$sTarget);if($sTarget===$sUid||!$aOwn)throw new \RuntimeException('Access denied.',403);$this->removeMember($sId,$sTarget);return (string)($aOwn['invite_token']??'');});$this->oNotifications?->clear($sTarget,$sToken);return ['removed'=>true];});}
    /** Zruší skupinu a členství, jen po potvrzení vlastníka. */
    public function dissolve(string $sId,bool $bConsent): array {
        $sUid=$this->uid();if(!$bConsent)throw new \RuntimeException('Access denied.',403);
        return $this->locked(function()use($sId,$sUid){
            $aMembers=$this->transaction(function()use($sId,$sUid){$this->owned($sId,$sUid);$aRows=$this->rows(self::MEMBERS,['family_id'=>$sId],self::GROUP_LIMIT);$this->remove(self::HISTORY,['family_id'=>$sId]);$this->remove(self::LIVE,['family_id'=>$sId]);$this->remove(self::RELATIONS,['family_id'=>$sId]);$this->remove(self::MEMBERS,['family_id'=>$sId]);$this->remove(self::GROUPS,['id'=>$sId]);return $aRows;});
            foreach($aMembers as $aRow)if($aRow['status']==='pending')$this->oNotifications?->clear($aRow['uid'],(string)($aRow['invite_token']??''));return ['removed'=>true];
        });
    }
    /** Úklid při nativním odstranění účtu; není vystaven jako API. */
    public function deleteAccount(string $sUid): void {$this->locked(fn()=> $this->transaction(function()use($sUid){foreach($this->rows(self::MEMBERS,['uid_key'=>$this->key($sUid)],self::USER_LIMIT) as $aRow){if($aRow['uid']!==$sUid)continue;$sId=$aRow['family_id'];$aGroup=$this->rows(self::GROUPS,['id'=>$sId],1)[0]??null;if($aGroup&&$aGroup['owner']===$sUid){$this->remove(self::HISTORY,['family_id'=>$sId]);$this->remove(self::LIVE,['family_id'=>$sId]);$this->remove(self::RELATIONS,['family_id'=>$sId]);$this->remove(self::MEMBERS,['family_id'=>$sId]);$this->remove(self::GROUPS,['id'=>$sId]);}else $this->removeMember($sId,$sUid);}$this->remove(self::AGE,['uid_key'=>$this->key($sUid)]); }));}
}
