<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Service;
use OCP\IDBConnection;
use OCP\IConfig;
use OCP\IUserSession;
use OCP\IUserManager;
use OCP\IGroupManager;
use OCP\Files\IAppData;
use OCP\Files\SimpleFS\ISimpleFolder;
use OCP\Files\NotFoundException;
use OCP\Lock\ILockingProvider;
use OCP\Lock\LockedException;
use OCP\Share\IManager;
/** 2026-12-25 / 1.9.8: osobní výběr tras v mapě.
 * 2026-12-06 / 1.1.7: trvalé soubory v AppData a serverová ACL.
 * Předpony: o objekt, a pole, s řetězec, n číslo, b bool, m smíšený typ.
 * Originál se nikdy nemění; odstranění je logické (obnovitelné administrátorem).
 */
final class TrackService {
    private const TRACKS='hc_nav_tracks';
    private const ACL='hc_nav_track_acl';
    private const MAX_BYTES=8388608;
    /** Vstup: nativní služby Nextcloudu; bez zápisu. */
    public function __construct(private IDBConnection $oDb,private IAppData $oData,private IUserSession $oSession,private IUserManager $oUsers,private IGroupManager $oGroups,private ILockingProvider $oLocks,private IManager $oShares,private IConfig $oConfig) {}
    /** Identita výhradně z autentizované relace; jinak 403. */
    private function uid(): string {return $this->oSession->getUser()?->getUID()??throw new \RuntimeException('Access denied.',403);}
    /** Serializuje změny stejného vlastníka/trasy. Vstup logický klíč a callback; vrací výsledek, vždy uvolní zámek. */
    private function locked(string $sKey, \Closure $fnAction): mixed {
        $sLock='hc_navigation/tracks/'.hash('sha256',$sKey);
        try{$this->oLocks->acquireLock($sLock,ILockingProvider::LOCK_EXCLUSIVE);}catch(LockedException $oError){throw new \RuntimeException('Track is busy. Try again.',409);}
        try{return $fnAction();}finally{$this->oLocks->releaseLock($sLock,ILockingProvider::LOCK_EXCLUSIVE);}
    }
    /** Načte řádky podle interních podmínek; hodnoty jsou parametrizované. */
    private function rows(string $sTable,array $aWhere): array {
        $oQuery=$this->oDb->getQueryBuilder(); $oQuery->select('*')->from($sTable);
        foreach($aWhere as $sColumn=>$mValue)$oQuery->andWhere($oQuery->expr()->eq($sColumn,$oQuery->createNamedParameter($mValue,is_bool($mValue)?\OCP\DB\QueryBuilder\IQueryBuilder::PARAM_BOOL:\OCP\DB\QueryBuilder\IQueryBuilder::PARAM_STR)));
        $oResult=$oQuery->executeQuery();try{return $oResult->fetchAllAssociative();}finally{$oResult->closeCursor();}
    }
    /** Vloží interní záznam; chyby DB se propagují. */
    private function insert(string $sTable,array $aValues): void {
        $oQuery=$this->oDb->getQueryBuilder();$oQuery->insert($sTable);
        foreach($aValues as $sColumn=>$mValue)$oQuery->setValue($sColumn,$oQuery->createNamedParameter($mValue,is_int($mValue)?\OCP\DB\QueryBuilder\IQueryBuilder::PARAM_INT:(is_bool($mValue)?\OCP\DB\QueryBuilder\IQueryBuilder::PARAM_BOOL:\OCP\DB\QueryBuilder\IQueryBuilder::PARAM_STR)));
        $oQuery->executeStatement();
    }
    /** Aktualizuje pouze existující aktivní trasu, nikdy nepřepisuje originál. */
    private function update(string $sId,array $aValues): void {
        $oQuery=$this->oDb->getQueryBuilder();$oQuery->update(self::TRACKS);
        foreach($aValues as $sColumn=>$mValue)$oQuery->set($sColumn,$oQuery->createNamedParameter($mValue,is_bool($mValue)?\OCP\DB\QueryBuilder\IQueryBuilder::PARAM_BOOL:\OCP\DB\QueryBuilder\IQueryBuilder::PARAM_STR));
        $oQuery->where($oQuery->expr()->eq('id',$oQuery->createNamedParameter($sId)))->andWhere($oQuery->expr()->eq('deleted',$oQuery->createNamedParameter(false,\OCP\DB\QueryBuilder\IQueryBuilder::PARAM_BOOL)));$oQuery->executeStatement();
    }
    /** Odebere jedinou ACL podle klíče; data trasy zůstávají. */
    private function revoke(string $sId,string $sType,string $sTarget): void {
        $oQuery=$this->oDb->getQueryBuilder();$oQuery->delete(self::ACL);
        foreach(['track_id'=>$sId,'target_type'=>$sType,'target_id'=>$sTarget] as $sColumn=>$sValue)$oQuery->andWhere($oQuery->expr()->eq($sColumn,$oQuery->createNamedParameter($sValue)));
        $oQuery->executeStatement();
    }
    /** Vrací owner/edit/read nebo null; skupiny se ověřují při každém požadavku. */
    private function permission(array $aRow,string $sUid,array $aGroups): ?string {
        if($aRow['owner']===$sUid)return 'owner';$sPermission=null;
        foreach($this->rows(self::ACL,['track_id'=>$aRow['id']]) as $aShare){
            if(($aShare['target_type']==='user'&&$aShare['target_id']===$sUid)||($aShare['target_type']==='group'&&in_array($aShare['target_id'],$aGroups,true))){if($aShare['permission']==='edit')return 'edit';$sPermission='read';}
        }return $sPermission;
    }
    /** Ověří oprávnění k aktivní trase, neprozrazuje neviditelné ID. */
    private function access(string $sId,string $sMinimum='read'): array {
        $sUid=$this->uid();$aRow=$this->rows(self::TRACKS,['id'=>$sId,'deleted'=>false])[0]??null;
        if(!$aRow)throw new \RuntimeException('Track not found.',404);
        $sPermission=$this->permission($aRow,$sUid,$this->oGroups->getUserGroupIds($this->oSession->getUser()));
        if($sPermission===null)throw new \RuntimeException('Track not found.',404);
        if(($sMinimum==='owner'&&$sPermission!=='owner')||($sMinimum==='edit'&&$sPermission==='read'))throw new \RuntimeException('Access denied.',403);
        $aRow['permission']=$sPermission;return $aRow;
    }
    /** Vrátí soukromou složku; vytvoří ji pouze při importu. */
    private function folder(bool $bCreate=false): ISimpleFolder {
        try{return $this->oData->getFolder('tracks');}catch(NotFoundException $oError){if(!$bCreate)throw $oError;try{return $this->oData->newFolder('tracks');}catch(\Exception $oRace){return $this->oData->getFolder('tracks');}}
    }
    /** Ověří zobrazovaný název a délku; odmítne řídicí znaky. */
    private function name(string $sName): string {
        $sName=trim($sName);if($sName===''||!preg_match('//u',$sName)||mb_strlen($sName)>160||preg_match('/[\x00-\x1f\x7f]/u',$sName))throw new \InvalidArgumentException('Invalid title.');return $sName;
    }
    /** Načte pouze vlastní a sdílené řádky; nepřenáší ACL ostatních uživatelů. */
    public function listing(): array {
        $sUid=$this->uid();$aGroups=$this->oGroups->getUserGroupIds($this->oSession->getUser());$aRows=array_column($this->rows(self::TRACKS,['owner'=>$sUid,'deleted'=>false]),null,'id');
        $aVisible=array_fill_keys($this->visibleIds($sUid), true);
        $aGrants=$this->rows(self::ACL,['target_type'=>'user','target_id'=>$sUid]);
        foreach($aGroups as $sGroup)$aGrants=array_merge($aGrants,$this->rows(self::ACL,['target_type'=>'group','target_id'=>$sGroup]));
        foreach($aGrants as $aGrant){$sId=$aGrant['track_id'];if(!isset($aRows[$sId])){$aRow=$this->rows(self::TRACKS,['id'=>$sId,'deleted'=>false])[0]??null;if($aRow)$aRows[$sId]=$aRow;}}
        $aResult=[];foreach($aRows as $aRow){$sPermission=$this->permission($aRow,$sUid,$aGroups);if($sPermission!==null){$aRow['permission']=$sPermission;$aRow['visible']=isset($aVisible[$aRow['id']]);$aResult[]=$aRow;}}
        usort($aResult,static fn(array $aLeft,array $aRight):int=>strcasecmp($aLeft['name'],$aRight['name'])?:strcmp($aLeft['id'],$aRight['id']));return $aResult;
    }

    //** -------------------------------------------------------------------
    /** Načte uložené identifikátory viditelných tras. Starší účty začínají prázdným výběrem. */
    private function visibleIds(string $sUid): array {
        $mIds = json_decode($this->oConfig->getUserValue($sUid, 'hc_navigation', 'visible_track_ids', '[]'), true);
        return is_array($mIds) ? array_values(array_filter($mIds, 'is_string')) : [];
    }

    //** -------------------------------------------------------------------
    /** Sloučí změnu osobního výběru a ověří oprávnění k zapínaným trasám. */
    public function saveVisibility(array $aShown, array $aHidden, bool $bClear): void {
        if (count($aShown) + count($aHidden) > 48) {
            throw new \InvalidArgumentException('Track import limit reached');
        }
        foreach (array_merge($aShown, $aHidden) as $mId) {
            if (!is_string($mId) || !preg_match('/^[a-f0-9]{32}$/D', $mId)) {
                throw new \InvalidArgumentException('Invalid file.');
            }
        }
        $sUid = $this->uid();
        $this->locked('visibility:'.$sUid, function () use ($aShown, $aHidden, $bClear, $sUid): void {
            $aAvailable = array_column($this->listing(), 'id');
            $aVisible = $bClear ? [] : array_intersect($this->visibleIds($sUid), $aAvailable);
            $aVisible = array_unique(array_merge(array_diff($aVisible, $aHidden), array_intersect($aShown, $aAvailable)));
            if (count($aVisible) > 1024) {
                throw new \InvalidArgumentException('Track import limit reached');
            }
            $this->oConfig->setUserValue($sUid, 'hc_navigation', 'visible_track_ids', json_encode(array_values($aVisible), JSON_THROW_ON_ERROR));
        });
    }
    /** Uloží přesný originál po kontrole velikosti/formátu; jeden záznam na segmentový track index. */
    public function create(string $sFilename,string $sName,int $nIndex,string $sEncoded): array {
        $sUid=$this->uid();$sName=$this->name($sName);
        if(mb_strlen($sFilename)>200||!preg_match('//u',$sFilename)||preg_match('/[\x00-\x1f\x7f]/u',$sFilename)||str_contains($sFilename,'/')||str_contains($sFilename,chr(92))||str_contains($sFilename,':')||!preg_match('/\.(fit|gpx)$/iD',$sFilename)||$nIndex<0||$nIndex>255||strlen($sEncoded)>11184812)throw new \InvalidArgumentException('Invalid file.');
        $sBytes=base64_decode($sEncoded,true);if($sBytes===false||strlen($sBytes)===0||strlen($sBytes)>self::MAX_BYTES)throw new \InvalidArgumentException('Invalid file.');
        if(str_ends_with(strtolower($sFilename),'.fit')){if(strlen($sBytes)<12||substr($sBytes,8,4)!=='.FIT')throw new \InvalidArgumentException('Invalid file.');}
        elseif(!preg_match('/<(?:[\w.-]+:)?gpx(?:\s|>)/i',substr($sBytes,0,65536))||preg_match('/<!\s*(?:DOCTYPE|ENTITY)/i',$sBytes))throw new \InvalidArgumentException('Invalid file.');
        return $this->locked('owner:'.$sUid,function()use($sUid,$sBytes,$sFilename,$sName,$nIndex){
        $sHash=hash('sha256',$sBytes);$aOwned=$this->rows(self::TRACKS,['owner'=>$sUid]);
        foreach($aOwned as $aRow)if(in_array($aRow['deleted'],[false,0,'0','f'],true)&&$aRow['sha256']===$sHash&&(int)$aRow['track_index']===$nIndex){$aRow['permission']='owner';$aRow['duplicate']=true;return $aRow;}
        if(count($aOwned)>=256||array_sum(array_column($aOwned,'byte_count'))+strlen($sBytes)>268435456)throw new \RuntimeException('Track import limit reached',413);
        $sId=bin2hex(random_bytes(16));$oFile=$this->folder(true)->newFile($sId);
        $aRow=['id'=>$sId,'owner'=>$sUid,'name'=>$sName,'filename'=>$sFilename,'track_index'=>$nIndex,'byte_count'=>strlen($sBytes),'sha256'=>$sHash,'deleted'=>false];
        try{$oFile->putContent($sBytes);$this->insert(self::TRACKS,$aRow);}catch(\Throwable $oError){try{$oFile->delete();}catch(\Throwable $oIgnored){}throw $oError;}
        $aRow['permission']='owner';return $aRow;
        });
    }
    /** Čtení originálu s ověřením ACL a integrity SHA-256. */
    public function original(string $sId): array {
        $aRow=$this->access($sId);try{$sBytes=$this->folder()->getFile($aRow['id'])->getContent();}catch(NotFoundException $oError){throw new \RuntimeException('Invalid file.',409);}
        if(strlen($sBytes)!==(int)$aRow['byte_count']||!hash_equals($aRow['sha256'],hash('sha256',$sBytes)))throw new \RuntimeException('Invalid file.',409);
        return ['filename'=>$aRow['filename'],'bytes'=>$sBytes];
    }
    /** Přejmenuje metadata; editace nebo vlastník. */
    public function rename(string $sId,string $sName): array {return $this->locked('track:'.$sId,function()use($sId,$sName){$this->access($sId,'edit');$this->update($sId,['name'=>$this->name($sName)]);return $this->access($sId);});}
    /** Logicky odstraní trasu všem, originál ponechá pro obnovu. */
    public function remove(string $sId): void {$this->locked('track:'.$sId,function()use($sId){$this->access($sId,'edit');$this->update($sId,['deleted'=>true]);});}
    /** Pouze vlastník může zobrazit seznam ACL. */
    public function shares(string $sId): array {$this->access($sId,'owner');return $this->rows(self::ACL,['track_id'=>$sId]);}
    /** Pouze vlastník smí měnit ACL; prázdné oprávnění znamená odebrání. */
    public function share(string $sId,string $sType,string $sTarget,string $sPermission): array {
        return $this->locked('track:'.$sId,function()use($sId,$sType,$sTarget,$sPermission){
        $aRow=$this->access($sId,'owner');
        if(!in_array($sType,['user','group'],true)||!in_array($sPermission,['','read','edit'],true)||$sTarget===''||mb_strlen($sTarget)>64||($sType==='user'&&$sTarget===$aRow['owner']))throw new \InvalidArgumentException('Invalid sharing.');
        if($sPermission!=='')$this->requireShareTarget($aRow['owner'],$sType,$sTarget);
        $this->oDb->beginTransaction();try{$this->revoke($sId,$sType,$sTarget);if($sPermission!=='')$this->insert(self::ACL,['track_id'=>$sId,'target_type'=>$sType,'target_id'=>$sTarget,'permission'=>$sPermission]);$this->oDb->commit();}catch(\Throwable $oError){$this->oDb->rollBack();throw $oError;}
        return $this->shares($sId);
        });
    }
    /** Ověří zásady sdílení Nextcloudu pro příjemce; neplatná nebo zakázaná ACL odmítne. */
    private function requireShareTarget(string $sUid,string $sType,string $sTarget): void {
        if($this->oShares->sharingDisabledForUser($sUid))throw new \RuntimeException('Sharing is disabled.',403);
        $oUser=$this->oUsers->get($sUid);if($oUser===null)throw new \RuntimeException('Sharing is disabled.',403);
        $bRestricted=$this->oShares->shareWithGroupMembersOnly();
        $aGroups=$bRestricted?array_diff($this->oGroups->getUserGroupIds($oUser),$this->oShares->shareWithGroupMembersOnlyExcludeGroupsList()):[];
        if($sType==='group'){$oTarget=$this->oGroups->get($sTarget);if($this->oShares->allowGroupSharing()&&$oTarget!==null&&!$oTarget->hideFromCollaboration()&&(!$bRestricted||in_array($sTarget,$aGroups,true)))return;}
        else{$oTarget=$this->oUsers->get($sTarget);if($oTarget!==null&&$oTarget->isEnabled()&&(!$bRestricted||array_intersect($aGroups,$this->oGroups->getUserGroupIds($oTarget))!==[]))return;}
        throw new \InvalidArgumentException('Sharing with this recipient is unavailable.');
    }
}
