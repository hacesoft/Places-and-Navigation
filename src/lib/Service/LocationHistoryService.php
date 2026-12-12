<?php
declare(strict_types=1);
/* 2026-12-11 / 1.7.6: soukromá historie jediného vítězného zdroje, bez klientského tokenu. */
/* 2026-12-10 / 1.7.1: delší retence a vlastní neomezené časové období, ACL beze změny. */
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
/** 2026-12-08 / 1.5.2: interní čtení rodinného snímku po autorizaci FamilyService.
 * 2026-12-08 / 1.4.0: časově omezené explicitní READ sdílení existující historie.
 * 2026-12-08 / 1.3.0: soukromá historie vlastní polohy, nezávislá na živém ACL.
 * Předpony o objekt, s text, n číslo, a pole, b bool, m smíšený typ, fn callback.
 * Žádný přístup podle role admin ani podle živého sdílení. Relace má krátkou platnost. */
final class LocationHistoryService {
    private const CONFIG='hc_nav_hist_cfg';
    private const ACL='hc_nav_hist_acl';
    private const POINTS='hc_nav_hist_point';
    private const LEASE=90;
    private const PAGE=1000;
    /** Nativní služby Nextcloudu; bez I/O. */
    public function __construct(private IDBConnection $oDb,private IUserSession $oSession,private ILockingProvider $oLocks,private IUserManager $oUsers,private IGroupManager $oGroups,private IManager $oShares) {}
    /** Identita výhradně z aktivní uživatelské relace. */
    private function uid(): string {
        $oUser=$this->oSession->getUser();if(!$oUser||!$oUser->isEnabled())throw new \RuntimeException('Access denied.',403);return $oUser->getUID();
    }
    /** Parametrizuje SQL prostřednictvím veřejného OCP kontraktu. */
    private function param(IQueryBuilder $oQuery,mixed $mValue): IParameter {return $oQuery->createNamedParameter($mValue,is_int($mValue)?IQueryBuilder::PARAM_INT:IQueryBuilder::PARAM_STR);}
    /** Serializuje operace vlastníka; konflikt neobchází. */
    private function locked(string $sUid,\Closure $fnAction): mixed {
        $sKey='hc_navigation/history/'.hash('sha256',$sUid);
        try{$this->oLocks->acquireLock($sKey,ILockingProvider::LOCK_EXCLUSIVE);}catch(LockedException $oError){throw new \RuntimeException('Location sharing is busy. Try again.',409);}
        try{return $fnAction();}finally{$this->oLocks->releaseLock($sKey,ILockingProvider::LOCK_EXCLUSIVE);}
    }
    /** Atomický zápis konfigurace a bodu nebo vymazání celé vlastní historie. */
    private function transaction(\Closure $fnAction): mixed {
        $this->oDb->beginTransaction();try{$mResult=$fnAction();$this->oDb->commit();return $mResult;}catch(\Throwable $oError){$this->oDb->rollBack();throw $oError;}
    }
    /** Čte výsledek omezeného dotazu a uzavírá kurzor. */
    private function result(IQueryBuilder $oQuery): array {$oResult=$oQuery->executeQuery();try{return $oResult->fetchAllAssociative();}finally{$oResult->closeCursor();}}
    /** Načte pouze přesnou identitu vlastníka. */
    private function row(string $sUid): ?array {
        $oQuery=$this->oDb->getQueryBuilder();$oQuery->select('*')->from(self::CONFIG)->where($oQuery->expr()->eq('owner',$this->param($oQuery,$sUid)))->setMaxResults(1);
        $aRow=$this->result($oQuery)[0]??null;return $aRow!==null&&$aRow['owner']===$sUid?$aRow:null;
    }
    /** Parametrizovaný insert do interní tabulky, žádná klientská jména sloupců. */
    private function insert(string $sTable,array $aValues): void {
        $oQuery=$this->oDb->getQueryBuilder();$oQuery->insert($sTable);foreach($aValues as $sColumn=>$mValue)$oQuery->setValue($sColumn,$this->param($oQuery,$mValue));$oQuery->executeStatement();
    }
    /** Změní vlastní konfiguraci; volitelné podmínky zabraňují zápisu staré relace. */
    private function update(string $sUid,array $aValues,array $aExpected=[]): int {
        $oQuery=$this->oDb->getQueryBuilder();$oQuery->update(self::CONFIG);foreach($aValues as $sColumn=>$mValue)$oQuery->set($sColumn,$this->param($oQuery,$mValue));$oQuery->where($oQuery->expr()->eq('owner',$this->param($oQuery,$sUid)));
        foreach($aExpected as $sColumn=>$mValue)$oQuery->andWhere($oQuery->expr()->eq($sColumn,$this->param($oQuery,$mValue)));return $oQuery->executeStatement();
    }
    /** Ukončená relace bez souřadnic; již zaznamenané body zůstávají. */
    private function stopped(): array {return ['token_hash'=>'','expires_at'=>0,'received_at'=>0,'captured_at'=>0];}
    /** Stav a preference pouze pro vlastníka, nikdy hash tokenu. */
    private function own(?array $aRow,int $nNow): array {return ['serverNow'=>$nNow,'mode'=>$aRow['mode']??'dynamic','interval'=>(int)($aRow['interval_sec']??30),'days'=>(int)($aRow['retention_days']??7),'active'=>$aRow!==null&&(int)$aRow['expires_at']>$nNow,'expires'=>(int)($aRow['expires_at']??0),'received'=>(int)($aRow['received_at']??0)];}
    /** Čte vlastní předvolby bez automatického zapnutí. */
    public function settings(): array {$sUid=$this->uid();return $this->locked($sUid,fn()=> $this->own($this->row($sUid),time()));}
    /** Nová doba uchovávání platí jen pro nové body. Zastaví současný záznam. */
    public function configure(string $sMode,int $nInterval,int $nDays): array {
        $sUid=$this->uid();if(!in_array($sMode,['fixed','dynamic'],true)||!in_array($nInterval,[10,15,30,60],true)||!in_array($nDays,[0,1,7,30,90,180,365],true))throw new \InvalidArgumentException('Invalid history settings.');
        return $this->locked($sUid,function()use($sUid,$sMode,$nInterval,$nDays){$aValues=['mode'=>$sMode,'interval_sec'=>$nInterval,'retention_days'=>$nDays]+$this->stopped();if($this->row($sUid))$this->update($sUid,$aValues);else $this->insert(self::CONFIG,['owner'=>$sUid]+$aValues);return $this->own($this->row($sUid),time());});
    }
    /** Výslovný souhlas a potvrzená konfigurace; žádné automatické obnovení. */
    public function start(bool $bConsent,string $sMode,int $nInterval,int $nDays): array {
        $sUid=$this->uid();return $this->locked($sUid,function()use($sUid,$bConsent,$sMode,$nInterval,$nDays){
            $aRow=$this->row($sUid);$nNow=time();$aOwn=$this->own($aRow,$nNow);
            if(!$bConsent)throw new \RuntimeException('Access denied.',403);
            if($sMode!==$aOwn['mode']||$nInterval!==$aOwn['interval']||$nDays!==$aOwn['days'])throw new \RuntimeException('History settings changed. Confirm again.',409);
            if($aOwn['active'])throw new \RuntimeException('History recording is already active.',409);
            $sToken=bin2hex(random_bytes(32));$aValues=['token_hash'=>hash('sha256',$sToken),'expires_at'=>$nNow+self::LEASE,'received_at'=>0,'captured_at'=>0];
            if($aRow){if($this->update($sUid,$aValues,['token_hash'=>$aRow['token_hash'],'expires_at'=>(int)$aRow['expires_at']])!==1)throw new \RuntimeException('Location sharing is busy. Try again.',409);}else $this->insert(self::CONFIG,['owner'=>$sUid,'mode'=>$sMode,'interval_sec'=>$nInterval,'retention_days'=>$nDays]+$aValues);
            return $this->own($this->row($sUid),$nNow)+['token'=>$sToken];
        });
    }
    /** Ověří tajný token bez převodu na veřejný identifikátor. */
    private function matches(?array $aRow,string $sToken): bool {return $aRow!==null&&strlen($sToken)===64&&hash_equals((string)$aRow['token_hash'],hash('sha256',$sToken));}
    /** Ukončí aktuální vlastní relaci; starý automatický stop nesmí zastavit novou. */
    public function stop(string $sToken=''): array {$sUid=$this->uid();return $this->locked($sUid,function()use($sUid,$sToken){$aRow=$this->row($sUid);if($aRow&&($sToken===''||$this->matches($aRow,$sToken)))$this->update($sUid,$this->stopped());return $this->own($this->row($sUid),time());});}
    /** Uloží čerstvý vlastní GPS bod s omezenou přesností, frekvencí a expirací. */
    public function publish(string $sToken,array $aPoint): array {
        $sUid=$this->uid();return $this->locked($sUid,function()use($sUid,$sToken,$aPoint){return $this->transaction(function()use($sUid,$sToken,$aPoint){
            $aRow=$this->row($sUid);$nNow=time();if(!$this->matches($aRow,$sToken)||(int)$aRow['expires_at']<=$nNow)throw new \RuntimeException('History recording has ended.',403);
            foreach(['lat','lon','accuracy','captured'] as $sKey)if(!isset($aPoint[$sKey])||(!is_int($aPoint[$sKey])&&!is_float($aPoint[$sKey]))||!is_finite((float)$aPoint[$sKey]))throw new \InvalidArgumentException('Invalid location sample.');
            if(abs($aPoint['lat'])>90||abs($aPoint['lon'])>180||$aPoint['accuracy']<0||$aPoint['accuracy']>100||$aPoint['captured']>$nNow+5||$aPoint['captured']<$nNow-30)throw new \InvalidArgumentException('Invalid location sample.');
            $nCaptured=(int)floor($aPoint['captured']);$nMin=$aRow['mode']==='fixed'?(int)$aRow['interval_sec']:10;
            if((int)$aRow['received_at']>0&&($nNow-(int)$aRow['received_at']<$nMin-1||$nCaptured<=(int)$aRow['captured_at']))throw new \RuntimeException('Location update is too early.',409);
            // Vynucuje frekvenci i napříč restartem relace. Segment zůstává interní.
            $oQuery=$this->oDb->getQueryBuilder();$oQuery->select('captured_at')->from(self::POINTS)->where($oQuery->expr()->eq('owner',$this->param($oQuery,$sUid)))->orderBy('captured_at','DESC')->setMaxResults(1);
            $aLatest=$this->result($oQuery)[0]??null;if($aLatest&&(int)$aLatest['captured_at']>$nCaptured-9)throw new \RuntimeException('Location update is too early.',409);
            if($this->update($sUid,['received_at'=>$nNow,'captured_at'=>$nCaptured,'expires_at'=>$nNow+self::LEASE],['token_hash'=>$aRow['token_hash'],'received_at'=>(int)$aRow['received_at']])!==1)throw new \RuntimeException('History recording has ended.',403);
            $this->insert(self::POINTS,['owner'=>$sUid,'captured_at'=>$nCaptured,'expires_at'=>(int)$aRow['retention_days']===0?253402300799:$nNow+(int)$aRow['retention_days']*86400,'segment'=>$aRow['token_hash'],'sample'=>json_encode(['lat'=>$aPoint['lat'],'lon'=>$aPoint['lon'],'accuracy'=>$aPoint['accuracy']],JSON_THROW_ON_ERROR)]);
            return ['expires'=>$nNow+self::LEASE,'received'=>$nNow];
        });});
    }
    /** Identifikátor interního segmentu svázaného se sdílením; nikdy není klientským tokenem. */
    private function sharedSegment(string $sEpoch): string {return hash('sha256','shared:'.$sEpoch);}
    /** Interní zápis vybraného čerstvého bodu. Volající LiveLocationService drží zámek účtu a ověřil souhlas i ACL. Nepřístupné jako endpoint. */
    public function recordSharedPoint(string $sEpoch,array $aPoint): void {
        $sUid=$this->uid();$sSegment=$this->sharedSegment($sEpoch);$nNow=time();$nCaptured=(int)floor($aPoint['captured']);
        if($aPoint['accuracy']>100||$nCaptured<$nNow-30||$nCaptured>$nNow+5)return;
        try{$this->locked($sUid,function()use($sUid,$sSegment,$aPoint,$nNow,$nCaptured){$this->transaction(function()use($sUid,$sSegment,$aPoint,$nNow,$nCaptured){
            $aRow=$this->row($sUid);$aOwn=$this->own($aRow,$nNow);if($aOwn['active']&&$aRow['token_hash']!==$sSegment)return;
            $nMin=$aOwn['mode']==='fixed'?$aOwn['interval']:10;
            $oQuery=$this->oDb->getQueryBuilder();$oQuery->select('captured_at','segment','sample')->from(self::POINTS)->where($oQuery->expr()->eq('owner',$this->param($oQuery,$sUid)))->orderBy('captured_at','DESC')->setMaxResults(1);
            $aLatest=$this->result($oQuery)[0]??null;if($aLatest&&(int)$aLatest['captured_at']>$nCaptured-$nMin+1)return;
            if($aLatest&&$aLatest['segment']===$sSegment&&$aOwn['mode']==='dynamic'&&$nCaptured-(int)$aLatest['captured_at']<60){$aPrevious=json_decode((string)$aLatest['sample'],true);if(is_array($aPrevious)){ $nLat=deg2rad($aPoint['lat']-$aPrevious['lat']);$nLon=deg2rad($aPoint['lon']-$aPrevious['lon']);$nH=sin($nLat/2)**2+cos(deg2rad($aPrevious['lat']))*cos(deg2rad($aPoint['lat']))*sin($nLon/2)**2;$nDistance=6371008.8*2*asin(sqrt(max(0,min(1,$nH))));if($nDistance<=max(25,$aPoint['accuracy']+$aPrevious['accuracy']))return;}}

            $aValues=['token_hash'=>$sSegment,'expires_at'=>$nNow+self::LEASE,'received_at'=>$nNow,'captured_at'=>$nCaptured];
            if($aRow)$this->update($sUid,$aValues);else $this->insert(self::CONFIG,['owner'=>$sUid,'mode'=>$aOwn['mode'],'interval_sec'=>$aOwn['interval'],'retention_days'=>$aOwn['days']]+$aValues);
            $this->insert(self::POINTS,['owner'=>$sUid,'captured_at'=>$nCaptured,'expires_at'=>$aOwn['days']===0?253402300799:$nNow+$aOwn['days']*86400,'segment'=>$sSegment,'sample'=>json_encode(['lat'=>$aPoint['lat'],'lon'=>$aPoint['lon'],'accuracy'=>$aPoint['accuracy']],JSON_THROW_ON_ERROR)]);
        });});}catch(\RuntimeException $oError){if($oError->getCode()!==409)throw $oError;}
    }
    /** Ukončí pouze interní segment odpovídající sdílení; samostatnou relaci ani body nemaže. */
    public function stopShared(string $sUid,string $sEpoch): void {
        try{$this->locked($sUid,function()use($sUid,$sEpoch){$aRow=$this->row($sUid);if($aRow&&hash_equals((string)$aRow['token_hash'],$this->sharedSegment($sEpoch)))$this->update($sUid,$this->stopped());});}catch(\RuntimeException $oError){if($oError->getCode()!==409)throw $oError;}
    }
    /** Vrací pouze vlastní neexpirované body, stránkované podle času; žádné cizí owner ID. */
    public function history(int $nBefore=0,int $nDays=1): array {
        $sUid=$this->uid();if(!in_array($nDays,[0,1,7,30,90,180,365],true)||$nBefore<0)throw new \InvalidArgumentException('Invalid history settings.');
        return $this->locked($sUid,fn()=> $this->readPoints($sUid,$nBefore,$nDays));
    }
    /** Interní serverová cesta, nikoli endpoint. Rodinné ACL kontroluje FamilyService pod rodinným zámkem. */
    public function readFamilyPoints(string $sOwner,int $nBefore,int $nDays,array $aGrant): array {
        return $this->locked($sOwner,function()use($sOwner,$nBefore,$nDays,$aGrant){
            if((int)$aGrant['expires_at']<=time()||!$this->allowed($sOwner,$this->uid()))throw new \RuntimeException('Access denied.',403);
            return $this->readPoints($sOwner,$nBefore,$nDays,$aGrant);
        });
    }
    /** Čtení stránky pod zámkem vlastníka; volající nejprve ověřuje ACL. */
    private function readPoints(string $sUid,int $nBefore,int $nDays,?array $aGrant=null): array {$nNow=time();$oQuery=$this->oDb->getQueryBuilder();$oQuery->select('*')->from(self::POINTS)->where($oQuery->expr()->eq('owner',$this->param($oQuery,$sUid)))->andWhere($oQuery->expr()->gt('expires_at',$this->param($oQuery,$nNow)))->andWhere($oQuery->expr()->gt('captured_at',$this->param($oQuery,max($nDays===0?0:$nNow-$nDays*86400,(int)($aGrant['from_at']??0)-1))))->andWhere($oQuery->expr()->lt('captured_at',$this->param($oQuery,min($nBefore?:$nNow+6,(int)($aGrant['until_at']??PHP_INT_MAX-1)+1))))->orderBy('captured_at','DESC')->setMaxResults(self::PAGE+1);
            $aRows=$this->result($oQuery);$bMore=count($aRows)>self::PAGE;$aRows=array_slice($aRows,0,self::PAGE);$nNext=$bMore?(int)$aRows[count($aRows)-1]['captured_at']:null;$aItems=[];$sPrevious='';$nPrevious=0;
            foreach(array_reverse($aRows) as $aRow){if($aRow['owner']!==$sUid)continue;$aSample=json_decode($aRow['sample'],true);if(!is_array($aSample))continue;$nCaptured=(int)$aRow['captured_at'];$aItems[]=$aSample+['captured'=>$nCaptured,'expires'=>min((int)$aRow['expires_at'],(int)($aGrant['expires_at']??PHP_INT_MAX)),'break'=>$sPrevious!==$aRow['segment']||$nCaptured-$nPrevious>120];$sPrevious=$aRow['segment'];$nPrevious=$nCaptured;}
            return ['items'=>$aItems,'next'=>$nNext,'serverNow'=>$nNow];
    }
    /** Platnost příjemce dle aktuální politiky sdílení Nextcloudu. */
    private function allowed(string $sOwner,string $sTarget): bool {
        if($sOwner===$sTarget||$this->oShares->sharingDisabledForUser($sOwner))return false;
        $oOwner=$this->oUsers->get($sOwner);$oTarget=$this->oUsers->get($sTarget);
        if(!$oOwner||!$oOwner->isEnabled()||!$oTarget||!$oTarget->isEnabled()||$oOwner->getUID()!==$sOwner||$oTarget->getUID()!==$sTarget)return false;
        if(!$this->oShares->shareWithGroupMembersOnly())return true;
        return array_intersect(array_diff($this->oGroups->getUserGroupIds($oOwner),$this->oShares->shareWithGroupMembersOnlyExcludeGroupsList()),$this->oGroups->getUserGroupIds($oTarget))!==[];
    }
    /** Omezený výběr ACL pro jediného účastníka, přesná identita i při necitlivé DB kolaci. */
    private function grants(string $sColumn,string $sUid,int $nLimit=128): array {
        $oQuery=$this->oDb->getQueryBuilder();$oQuery->select('*')->from(self::ACL)->where($oQuery->expr()->eq($sColumn,$this->param($oQuery,$sUid)))->andWhere($oQuery->expr()->gt('expires_at',$this->param($oQuery,time())))->setMaxResults($nLimit);
        return array_values(array_filter($this->result($oQuery),static fn(array $aRow):bool=>$aRow[$sColumn]===$sUid));
    }
    /** Vyhledá platné explicitní oprávnění pod zámkem vlastníka. */
    private function grant(string $sOwner,string $sTarget): ?array {
        foreach($this->grants('owner',$sOwner,32) as $aGrant)if($aGrant['recipient']===$sTarget&&$this->allowed($sOwner,$sTarget))return $aGrant;
        return null;
    }
    /** Výstup bez poloh, interních tokenů či cizích příjemců. */
    private function publicGrant(array $aGrant,string $sIdentity): array {
        return ['user'=>$sIdentity,'from'=>(int)$aGrant['from_at'],'until'=>(int)$aGrant['until_at'],'expires'=>(int)$aGrant['expires_at']];
    }
    /** Vlastník vidí svá platná sdílení; žádný přístup admin navíc. */
    public function sharing(): array {
        $sUid=$this->uid();return $this->locked($sUid,fn()=>['items'=>array_map(fn(array $aGrant):array=>$this->publicGrant($aGrant,$aGrant['recipient']),$this->grants('owner',$sUid,32)),'serverNow'=>time()]);
    }
    /** Zruší přesně jedno vlastní oprávnění; volá se pod zámkem vlastníka. */
    private function removeGrant(string $sOwner,string $sTarget): void {
        $oQuery=$this->oDb->getQueryBuilder();$oQuery->delete(self::ACL)->where($oQuery->expr()->eq('owner',$this->param($oQuery,$sOwner)))->andWhere($oQuery->expr()->eq('recipient',$this->param($oQuery,$sTarget)))->executeStatement();
    }
    /** Explicitní časově omezené sdílení pouze již existujících bodů. */
    public function share(string $sTarget,int $nDays,bool $bConsent): array {
        $sUid=$this->uid();if(!$bConsent)throw new \RuntimeException('Access denied.',403);
        if(strlen($sTarget)>64||!in_array($nDays,[1,7,30],true)||!$this->allowed($sUid,$sTarget))throw new \InvalidArgumentException('Sharing with this recipient is unavailable.');
        return $this->locked($sUid,function()use($sUid,$sTarget,$nDays){return $this->transaction(function()use($sUid,$sTarget,$nDays){
            if(!$this->allowed($sUid,$sTarget))throw new \RuntimeException('Access denied.',403);
            $nNow=time();$nFrom=$nNow-$nDays*86400;$oQuery=$this->oDb->getQueryBuilder();$oQuery->select('captured_at','owner')->from(self::POINTS)->where($oQuery->expr()->eq('owner',$this->param($oQuery,$sUid)))->andWhere($oQuery->expr()->gt('expires_at',$this->param($oQuery,$nNow)))->andWhere($oQuery->expr()->gt('captured_at',$this->param($oQuery,$nFrom-1)))->orderBy('captured_at','DESC')->setMaxResults(1);
            $aLatest=$this->result($oQuery)[0]??null;if(!$aLatest||$aLatest['owner']!==$sUid)throw new \InvalidArgumentException('No recorded locations.');
            $this->removeGrant($sUid,$sTarget);if(count($this->grants('owner',$sUid,32))>=32)throw new \InvalidArgumentException('History sharing limit reached.');
            $aGrant=['owner'=>$sUid,'recipient'=>$sTarget,'from_at'=>$nFrom,'until_at'=>(int)$aLatest['captured_at'],'expires_at'=>$nNow+86400];$this->insert(self::ACL,$aGrant);return $this->publicGrant($aGrant,$sTarget);
        });});
    }
    /** Okamžitě odvolá vlastní READ grant, bez změny bodů či živého sdílení. */
    public function revoke(string $sTarget): array {
        $sUid=$this->uid();if($sTarget===''||strlen($sTarget)>64)throw new \InvalidArgumentException('Invalid history settings.');
        return $this->locked($sUid,function()use($sUid,$sTarget){$this->removeGrant($sUid,$sTarget);return ['revoked'=>true];});
    }
    /** Seznam výslovných příchozích sdílení, bez souřadnic. Každé právo znovu ověří. */
    public function incoming(): array {
        $sUid=$this->uid();$aItems=[];foreach($this->grants('recipient',$sUid) as $aRow){$sOwner=$aRow['owner'];$aGrant=$this->locked($sOwner,fn()=> $this->grant($sOwner,$sUid));if($aGrant)$aItems[]=$this->publicGrant($aGrant,$sOwner);}
        return ['items'=>$aItems,'serverNow'=>time()];
    }
    /** READ pouze po kontrole platného grantu pod stejným zámkem jako odvolání. */
    public function sharedHistory(string $sOwner,int $nBefore=0,int $nDays=30): array {
        $sUid=$this->uid();if($sOwner===''||strlen($sOwner)>64||$nBefore<0||!in_array($nDays,[1,7,30],true))throw new \InvalidArgumentException('Invalid history settings.');
        return $this->locked($sOwner,function()use($sUid,$sOwner,$nBefore,$nDays){$aGrant=$this->grant($sOwner,$sUid);if(!$aGrant)throw new \RuntimeException('Access denied.',403);return $this->readPoints($sOwner,$nBefore,$nDays,$aGrant);});
    }
    /** Smaže jen vlastní body a zneplatní relaci v jedné transakci. */
    public function clear(bool $bConsent): array {
        $sUid=$this->uid();if(!$bConsent)throw new \RuntimeException('Access denied.',403);
        return $this->locked($sUid,function()use($sUid){return $this->transaction(function()use($sUid){$this->update($sUid,$this->stopped());$this->deleteOwnerRows(self::ACL,$sUid);$this->deleteOwnerRows(self::POINTS,$sUid);return $this->own($this->row($sUid),time());});});
    }
    /** Smazání interní tabulky omezené identitou účtu. */
    private function deleteOwnerRows(string $sTable,string $sUid): void {$oQuery=$this->oDb->getQueryBuilder();$oQuery->delete($sTable)->where($oQuery->expr()->eq('owner',$this->param($oQuery,$sUid)))->executeStatement();}
    /** Úklid účtu volaný výhradně serverovým event listenerem. */
    public function deleteAccount(string $sUid): void {$this->locked($sUid,function()use($sUid){$this->transaction(function()use($sUid){$this->deleteOwnerRows(self::ACL,$sUid);$this->deleteOwnerRows(self::POINTS,$sUid);$this->deleteOwnerRows(self::CONFIG,$sUid);$oQuery=$this->oDb->getQueryBuilder();$oQuery->delete(self::ACL)->where($oQuery->expr()->eq('recipient',$this->param($oQuery,$sUid)))->executeStatement();});});}
    /** Cron: omezená dávka expirovaných bodů. Expirace je nezávisle vynucená při čtení. */
    public function purgeExpired(): void {
        $nNow=time();$oAcl=$this->oDb->getQueryBuilder();$oAcl->select('*')->from(self::ACL)->where($oAcl->expr()->lte('expires_at',$this->param($oAcl,$nNow)))->setMaxResults(1000);
        foreach($this->result($oAcl) as $aGrant){$oDelete=$this->oDb->getQueryBuilder();$oDelete->delete(self::ACL)->where($oDelete->expr()->eq('owner',$this->param($oDelete,$aGrant['owner'])))->andWhere($oDelete->expr()->eq('recipient',$this->param($oDelete,$aGrant['recipient'])))->andWhere($oDelete->expr()->lte('expires_at',$this->param($oDelete,$nNow)))->executeStatement();}
        $oQuery=$this->oDb->getQueryBuilder();$oQuery->select('owner','captured_at')->from(self::POINTS)->where($oQuery->expr()->lte('expires_at',$this->param($oQuery,$nNow)))->orderBy('expires_at','ASC')->setMaxResults(1000);
        foreach($this->result($oQuery) as $aRow){$oDelete=$this->oDb->getQueryBuilder();$oDelete->delete(self::POINTS)->where($oDelete->expr()->eq('owner',$this->param($oDelete,$aRow['owner'])))->andWhere($oDelete->expr()->eq('captured_at',$this->param($oDelete,(int)$aRow['captured_at'])))->andWhere($oDelete->expr()->lte('expires_at',$this->param($oDelete,$nNow)))->executeStatement();}
    }
}
