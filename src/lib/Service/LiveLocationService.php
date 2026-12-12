<?php
declare(strict_types=1);
/* 2026-12-11 / 1.7.6: autorizované zdroje účtu, výběr čerstvého vzorku a společná relace. */
/* 2026-12-10 / 1.7.1: názvy skupin pro vlastní přehled příjemců relace. */
namespace OCA\HcNavigation\Service;
use OCP\IDBConnection;
use OCP\IUserSession;
use OCP\IUserManager;
use OCP\IGroupManager;
use OCP\Lock\ILockingProvider;
use OCP\Lock\LockedException;
use OCP\Share\IManager;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\DB\QueryBuilder\IParameter;
/** 2026-12-08 / 1.5.5: úklid živých ACL při odstranění účtu, přesná identita příjemce.
 * 2026-12-08 / 1.5.3: samostatná rodinná relace, kontrola vztahu a věku při zápisu/čtení.
 * 2026-12-08 / 1.2.2: zachování objektu IParameter dle veřejného OCP kontraktu.
 * 2026-12-07 / 1.2.1: dobrovolné sdílení poslední polohy, bez historie a opatrovnických rolí.
 * Předpony s text, n číslo, a pole, o objekt, b bool, m smíšený typ, fn callback.
 * Identita z relace; ACL pouze konkrétní účty. Zámek vlastníka a transakce chrání změny.
 */
final class LiveLocationService {
    private const TABLE='hc_nav_live';
    private const ACL='hc_nav_live_acl';
    private const FAMILY='hc_nav_fam_live';
    private const LEASE=90;
    /** Vstup nativní služby Nextcloudu, bez I/O. */
    public function __construct(private IDBConnection $oDb,private IUserSession $oSession,private IUserManager $oUsers,private IGroupManager $oGroups,private ILockingProvider $oLocks,private IManager $oShares,private FamilyService $oFamily,private ?LocationHistoryService $oHistory=null,private ?\OCP\IConfig $oConfig=null) {}
    /** Vrací autentizovaného a povoleného aktéra; nepřebírá identitu z požadavku. */
    private function uid(): string {
        $oUser=$this->oSession->getUser();if(!$oUser||!$oUser->isEnabled())throw new \RuntimeException('Access denied.',403);return $oUser->getUID();
    }
    /** Parametrizuje hodnotu podle typu; vrací objekt OCP IParameter bez převodu na řetězec. */
    private function param($oQuery,mixed $mValue): IParameter {return $oQuery->createNamedParameter($mValue,is_int($mValue)?IQueryBuilder::PARAM_INT:IQueryBuilder::PARAM_STR);}
    /** Načte omezený počet interních řádků; uzavírá kurzor. */
    private function rows(string $sTable,array $aWhere,int $nLimit=128): array {
        $oQuery=$this->oDb->getQueryBuilder();$oQuery->select('*')->from($sTable)->setMaxResults($nLimit);
        foreach($aWhere as $sColumn=>$mValue)$oQuery->andWhere($oQuery->expr()->eq($sColumn,$this->param($oQuery,$mValue)));
        $oResult=$oQuery->executeQuery();try{return $oResult->fetchAllAssociative();}finally{$oResult->closeCursor();}
    }
    /** Vloží interní řádek; žádné názvy sloupců z klienta. */
    private function insert(string $sTable,array $aValues): void {
        $oQuery=$this->oDb->getQueryBuilder();$oQuery->insert($sTable);foreach($aValues as $sColumn=>$mValue)$oQuery->setValue($sColumn,$this->param($oQuery,$mValue));$oQuery->executeStatement();
    }
    /** Aktualizuje pouze řádek daného vlastníka. */
    private function update(string $sUid,array $aValues): void {
        $oQuery=$this->oDb->getQueryBuilder();$oQuery->update(self::TABLE);foreach($aValues as $sColumn=>$mValue)$oQuery->set($sColumn,$this->param($oQuery,$mValue));$oQuery->where($oQuery->expr()->eq('owner',$this->param($oQuery,$sUid)))->executeStatement();
    }
    /** Vymaže explicitní ACL vlastníka; používá se pouze uvnitř transakce nastavení. */
    private function clearAcl(string $sUid): void {
        $oQuery=$this->oDb->getQueryBuilder();$oQuery->delete(self::ACL)->where($oQuery->expr()->eq('owner',$this->param($oQuery,$sUid)))->executeStatement();
    }
    /** Vyčistí granty staré rodinné relace; volá se pod zámkem vlastníka. Vstup UID vlastníka, bez návratové hodnoty; maže pouze jeho rodinné granty. */
    private function clearFamily(string $sUid): void {
        $oQuery=$this->oDb->getQueryBuilder();$oQuery->delete(self::FAMILY)->where($oQuery->expr()->eq('child_key',$this->param($oQuery,hash('sha256',$sUid))))->executeStatement();
    }
    /** Serializuje operace vlastníka včetně čtení; při konfliktu odmítne požadavek. */
    private function locked(string $sUid,\Closure $fnAction): mixed {
        $sKey='hc_navigation/live/'.hash('sha256',$sUid);
        try{$this->oLocks->acquireLock($sKey,ILockingProvider::LOCK_EXCLUSIVE);}catch(LockedException $oError){throw new \RuntimeException('Location sharing is busy. Try again.',409);}
        try{return $fnAction();}finally{$this->oLocks->releaseLock($sKey,ILockingProvider::LOCK_EXCLUSIVE);}
    }
    /** Transakční zápis; v případě chyby zachová původní konfiguraci. */
    private function transaction(\Closure $fnAction): mixed {
        $this->oDb->beginTransaction();try{$mResult=$fnAction();$this->oDb->commit();return $mResult;}catch(\Throwable $oError){$this->oDb->rollBack();throw $oError;}
    }
    /** Výchozí vypnutá relace bez souřadnic; zachovává konfiguraci odděleně. */
    private function stopped(): array {return ['token_hash'=>'','expires_at'=>0,'sample'=>'','received_at'=>0,'family_only'=>0];}
    /** Načte vlastní řádek, bez vytváření. */
    private function row(string $sUid): ?array {$aRow=$this->rows(self::TABLE,['owner'=>$sUid],1)[0]??null;return $aRow!==null&&$aRow['owner']===$sUid?$aRow:null;}
    /** Načte seznam explicitních příjemců; pouze v interním serverovém kódu. */
    private function recipients(string $sUid): array {return array_column(array_filter($this->rows(self::ACL,['owner'=>$sUid],32),static fn(array $aRow):bool=>$aRow['owner']===$sUid),'recipient');}
    /** Ověřuje aktuální nastavení sdílení Nextcloudu a stav obou účtů. */
    private function allowed(string $sOwner,string $sTarget): bool {
        if($sOwner===$sTarget||$this->oShares->sharingDisabledForUser($sOwner))return false;
        $oOwner=$this->oUsers->get($sOwner);$oTarget=$this->oUsers->get($sTarget);
        if(!$oOwner||!$oOwner->isEnabled()||!$oTarget||!$oTarget->isEnabled()||$oOwner->getUID()!==$sOwner||$oTarget->getUID()!==$sTarget)return false;
        if(!$this->oShares->shareWithGroupMembersOnly())return true;
        $aGroups=array_diff($this->oGroups->getUserGroupIds($oOwner),$this->oShares->shareWithGroupMembersOnlyExcludeGroupsList());
        return array_intersect($aGroups,$this->oGroups->getUserGroupIds($oTarget))!==[];
    }
    /** Načte omezený seznam zdrojů vlastníka. Vstup řádek, výstup interní data bez síťového I/O. */
    private function deviceState(?array $aRow): array {
        $aState=json_decode((string)($aRow['devices_json']??''),true);
        return is_array($aState)&&isset($aState['devices'])&&is_array($aState['devices'])?$aState:['epoch'=>'','devices'=>[]];
    }
    /** Odstraní jen dočasné vzorky; autorizace zařízení zůstává. */
    private function resetDevices(?array $aRow,string $sEpoch=''): array {
        $aState=$this->deviceState($aRow);$aState['epoch']=$sEpoch;
        foreach($aState['devices'] as &$aDevice){unset($aDevice['point'],$aDevice['received'],$aDevice['page'],$aDevice['blocked']);}unset($aDevice);
        return ['devices_json'=>json_encode($aState,JSON_THROW_ON_ERROR)];
    }
    /** Hash tajného klíče konkrétního prohlížeče, nikdy z UID nebo fingerprintu. */
    private function deviceId(string $sSecret): string {
        if(!preg_match('/^[a-f0-9]{64}$/D',$sSecret))throw new \InvalidArgumentException('Invalid location sharing settings.');
        return hash('sha256',$sSecret);
    }
    /** Ověří, že zařízení patří přihlášenému účtu a bylo výslovně povoleno. */
    private function authorizedDevice(?array $aRow,string $sSecret): string {
        $sId=$this->deviceId($sSecret);if(!isset($this->deviceState($aRow)['devices'][$sId]))throw new \RuntimeException('Access denied.',403);return $sId;
    }
    /** Rozhoduje podle přesnosti jen mezi čerstvými body; při shodě vyhrává novější vzorek. */
    private function bestDevice(array $aState,int $nNow): ?array {
        $aBest=null;foreach($aState['devices'] as $sId=>$aDevice){$aPoint=$aDevice['point']??null;$nReceived=(int)($aDevice['received']??0);
            if(!is_array($aPoint)||$nReceived<=$nNow-75||$aPoint['captured']<=$nNow-90)continue;
            if($aBest===null||$aPoint['accuracy']<$aBest['point']['accuracy']||($aPoint['accuracy']===$aBest['point']['accuracy']&&$aPoint['captured']>$aBest['point']['captured']))$aBest=['id'=>$sId,'name'=>$aDevice['name'],'kind'=>$aDevice['kind'],'point'=>$aPoint,'received'=>$nReceived];
        }return $aBest;
    }
    /** Vybere skutečně aktuální zdroj aktivní vícezařízení relace. */
    private function deviceWinner(?array $aRow,int $nNow): ?array {
        if(!$aRow||(int)$aRow['expires_at']<=$nNow)return null;$aState=$this->deviceState($aRow);
        return $aState['epoch']!==''&&hash_equals((string)$aRow['token_hash'],$aState['epoch'])?$this->bestDevice($aState,$nNow):null;
    }
    /** Je aktivní režim více zařízení, nikoli původní režim jednoho tokenu. */
    private function multi(?array $aRow): bool {return $aRow!==null&&($aRow['token_hash']??'')!==''&&$this->deviceState($aRow)['epoch']===$aRow['token_hash'];}
    /** Povolení tohoto prohlížeče: explicitní souhlas; maximálně 16 zařízení, bez spuštění GPS či sdílení. */
    public function registerDevice(string $sSecret,string $sKind,bool $bConsent,string $sName): array {
        $sUid=$this->uid();$sId=$this->deviceId($sSecret);if(!$bConsent)throw new \RuntimeException('Access denied.',403);
        if(!in_array($sKind,['mobile','desktop','tablet'],true)||trim($sName)===''||strlen($sName)>128||preg_match('/[\x00-\x1f\x7f]/',$sName))throw new \InvalidArgumentException('Invalid location sharing settings.');
        return $this->locked($sUid,function()use($sUid,$sId,$sKind,$sName){$aRow=$this->row($sUid);$aState=$this->deviceState($aRow);if(!isset($aState['devices'][$sId])&&count($aState['devices'])>=16)throw new \RuntimeException('Device limit reached.',409);
            $aState['devices'][$sId]=array_replace($aState['devices'][$sId]??[],['name'=>$sName,'kind'=>$sKind]);$aValues=['devices_json'=>json_encode($aState,JSON_THROW_ON_ERROR)];
            if($aRow)$this->update($sUid,$aValues);else $this->insert(self::TABLE,['owner'=>$sUid,'mode'=>'dynamic','interval_sec'=>30]+$this->stopped()+$aValues);
            return $this->own($sUid,$this->row($sUid),time())+['deviceId'=>$sId];
        });
    }
    /** Odvolá autorizaci zařízení v rámci vlastního účtu, bez zásahu do cizích dat. */
    public function revokeDevice(string $sId): array {
        $sUid=$this->uid();if(!preg_match('/^[a-f0-9]{64}$/D',$sId))throw new \InvalidArgumentException('Invalid location sharing settings.');
        return $this->locked($sUid,function()use($sUid,$sId){$aRow=$this->row($sUid);if($aRow){$aState=$this->deviceState($aRow);unset($aState['devices'][$sId]);$aBest=$this->bestDevice($aState,time());$this->update($sUid,['devices_json'=>json_encode($aState,JSON_THROW_ON_ERROR)]+($this->multi($aRow)?['sample'=>$aBest?json_encode($aBest['point'],JSON_THROW_ON_ERROR):'','received_at'=>$aBest['received']??0]:[]));}return $this->own($sUid,$this->row($sUid),time());});
    }
    /** Ukončí připojení konkrétního zdroje; starý požadavek nemůže vypnout novou relaci účtu. */
    public function detachDevice(string $sSecret,string $sEpoch,string $sPage): array {
        $sUid=$this->uid();return $this->locked($sUid,function()use($sUid,$sSecret,$sEpoch,$sPage){$aRow=$this->row($sUid);$sId=$this->authorizedDevice($aRow,$sSecret);$aState=$this->deviceState($aRow);
            if($this->multi($aRow)&&hash_equals($aState['epoch'],$sEpoch)&&preg_match('/^[a-f0-9]{32}$/D',$sPage)){ $aDevice=&$aState['devices'][$sId];$aBlocked=array_filter($aDevice['blocked']??[],static fn($nTime)=>$nTime>time()-120);$aBlocked[$sPage]=time();$aDevice['blocked']=array_slice($aBlocked,-16,null,true);if(($aDevice['page']??'')===$sPage){unset($aDevice['point'],$aDevice['received']);}unset($aDevice);$aBest=$this->bestDevice($aState,time());$this->update($sUid,['devices_json'=>json_encode($aState,JSON_THROW_ON_ERROR),'sample'=>$aBest?json_encode($aBest['point'],JSON_THROW_ON_ERROR):'','received_at'=>$aBest['received']??0]);}return $this->own($sUid,$this->row($sUid),time());});
    }
    /** Ověří oprávnění a generaci, uloží omezený vzorek zařízení, zveřejní jen vítězný bod účtu. */
    public function publishDevice(string $sSecret,string $sEpoch,string $sPage,array $aPoint): array {
        $sUid=$this->uid();return $this->locked($sUid,function()use($sUid,$sSecret,$sEpoch,$sPage,$aPoint){$aRow=$this->row($sUid);$nNow=time();$sId=$this->authorizedDevice($aRow,$sSecret);$aState=$this->deviceState($aRow);
            if(!$this->multi($aRow)||!hash_equals($aState['epoch'],$sEpoch)||(int)$aRow['expires_at']<=$nNow)throw new \RuntimeException('Location sharing has ended.',403);
            if(!preg_match('/^[a-f0-9]{32}$/D',$sPage))throw new \InvalidArgumentException('Invalid location sample.');
            foreach(['lat','lon','accuracy','captured'] as $sKey)if(!isset($aPoint[$sKey])||(!is_int($aPoint[$sKey])&&!is_float($aPoint[$sKey]))||!is_finite((float)$aPoint[$sKey]))throw new \InvalidArgumentException('Invalid location sample.');
            if(abs($aPoint['lat'])>90||abs($aPoint['lon'])>180||$aPoint['accuracy']<0||$aPoint['accuracy']>10000||$aPoint['captured']>$nNow+5||$aPoint['captured']<$nNow-30)throw new \InvalidArgumentException('Invalid location sample.');
            $aDevice=$aState['devices'][$sId];if(isset($aDevice['blocked'][$sPage]))throw new \RuntimeException('Location sharing has ended.',403);$nMin=$aRow['mode']==='fixed'?(int)$aRow['interval_sec']:10;
            if(isset($aDevice['received'])&&($nNow-(int)$aDevice['received']<$nMin-1||$aPoint['captured']<=($aDevice['point']['captured']??0)))throw new \RuntimeException('Location update is too early.',409);
            $aSample=array_intersect_key($aPoint,array_flip(['lat','lon','accuracy','captured']));
            /** Zapisuje pod původní ACL; žádný nový grant z autorizace zařízení. */
            $fnPublish=function(bool $bAllowed)use($sUid,$aRow,$aState,$sId,$sPage,$aSample,$nNow){
                if(!$bAllowed){$this->endSession($sUid,$aRow);$this->clearFamily($sUid);throw new \RuntimeException('Location sharing has ended.',403);}
                $aState['devices'][$sId]=array_replace($aState['devices'][$sId],['point'=>$aSample,'received'=>$nNow,'page'=>$sPage]);
                foreach($aState['devices'] as &$aDevice){if(($aDevice['received']??0)<=$nNow-90){unset($aDevice['point'],$aDevice['received']);}}unset($aDevice);
                $aBest=$this->bestDevice($aState,$nNow);$this->update($sUid,['devices_json'=>json_encode($aState,JSON_THROW_ON_ERROR),'sample'=>json_encode($aBest['point'],JSON_THROW_ON_ERROR),'received_at'=>$aBest['received'],'expires_at'=>$nNow+self::LEASE]);return $aBest;
            };
            if((int)($aRow['family_only']??0))$aBest=$this->oFamily->withLiveScope($sUid,(string)$aRow['token_hash'],null,fn(array $aGrants)=>$fnPublish($aGrants!==[]));
            else{$bAllowed=false;foreach($this->recipients($sUid) as $sTarget)if($this->allowed($sUid,$sTarget)){$bAllowed=true;break;}$aBest=$fnPublish($bAllowed);}
            // Historie používá jen vybraný bod, nikoli souběžné lokální GPS záznamy.
            if($this->oHistory&&$this->oConfig){if($this->oConfig->getUserValue($sUid,'hc_navigation','record_while_sharing','0')==='1'){if($aBest['id']===$sId)$this->oHistory->recordSharedPoint($sEpoch,$aBest['point']);}else $this->oHistory->stopShared($sUid,$sEpoch);}
            return $this->own($sUid,$this->row($sUid),$nNow);
        });
    }
    /** Ukončí globální relaci i její soukromý záznam, uchová autorizace a dřívější historii. */
    private function endSession(string $sUid,array $aRow): void {
        $this->update($sUid,$this->stopped()+$this->resetDevices($aRow));
        if($this->multi($aRow)&&$this->oHistory)$this->oHistory->stopShared($sUid,(string)$aRow['token_hash']);
    }
    /** Vlastní konfigurace, stav a příjemci; nikdy nevrací token ani polohu ostatních. */
    private function own(string $sUid,?array $aRow,int $nNow): array {
        $aFamily=[];$aGroups=[];if($aRow&&(int)($aRow['family_only']??0)&&(int)$aRow['expires_at']>$nNow){foreach($this->rows(self::FAMILY,['child_key'=>hash('sha256',$sUid),'token_hash'=>$aRow['token_hash']],32) as $aGrant)if($aGrant['child']===$sUid&&$aGrant['token_hash']===$aRow['token_hash']){$aFamily[]=$aGrant['adult'];$sId=$aGrant['family_id'];if(!isset($aGroups[$sId])){$aGroup=$this->rows('hc_nav_family',['id'=>$sId],1)[0]??null;if($aGroup&&$aGroup['id']===$sId)$aGroups[$sId]=$aGroup['name'];}}}
        $aState=$this->deviceState($aRow);$aBest=$this->deviceWinner($aRow,$nNow);$aDevices=[];foreach($aState['devices'] as $sId=>$aDevice)$aDevices[]=['id'=>$sId,'name'=>$aDevice['name'],'kind'=>$aDevice['kind'],'online'=>$this->multi($aRow)&&(int)$aRow['expires_at']>$nNow&&($aDevice['received']??0)>$nNow-75,'accuracy'=>$this->multi($aRow)&&(int)$aRow['expires_at']>$nNow&&($aDevice['received']??0)>$nNow-75?($aDevice['point']['accuracy']??null):null];
        return ['devices'=>$aDevices,'deviceEpoch'=>$this->multi($aRow)&&(int)$aRow['expires_at']>$nNow?$aRow['token_hash']:'','position'=>$aBest['point']??null,'positionReceived'=>$aBest['received']??0,'source'=>$aBest?['id'=>$aBest['id'],'name'=>$aBest['name'],'kind'=>$aBest['kind']]:null,'familyGroups'=>array_values($aGroups),'familyRecipients'=>array_values(array_unique($aFamily)),'serverNow'=>$nNow,'mode'=>$aRow['mode']??'dynamic','interval'=>(int)($aRow['interval_sec']??30),'recipients'=>$this->recipients($sUid),'active'=>$aRow!==null&&(int)$aRow['expires_at']>$nNow,'expires'=>(int)($aRow['expires_at']??0),'received'=>(int)($aRow['received_at']??0),'familyOnly'=>(bool)($aRow['family_only']??0)];
    }
    /** Veřejné vlastní nastavení; zámek zabraňuje nekonzistentnímu ACL. */
    public function settings(): array {$sUid=$this->uid();return $this->locked($sUid,fn()=> $this->own($sUid,$this->row($sUid),time()));}
    /** Validuje konfiguraci, mění výhradně vlastní ACL a zároveň ukončuje starou relaci. */
    public function configure(array $aRecipients,string $sMode,int $nInterval): array {
        $sUid=$this->uid();if(count($aRecipients)>32||!in_array($sMode,['fixed','dynamic'],true)||!in_array($nInterval,[10,15,30,60],true))throw new \InvalidArgumentException('Invalid location sharing settings.');
        foreach($aRecipients as $sTarget)if(!is_string($sTarget)||$sTarget===''||strlen($sTarget)>64||!$this->allowed($sUid,$sTarget))throw new \InvalidArgumentException('Sharing with this recipient is unavailable.');
        return $this->locked($sUid,function()use($sUid,$aRecipients,$sMode,$nInterval){$aPrevious=$this->row($sUid);$aResult=$this->transaction(function()use($sUid,$aRecipients,$sMode,$nInterval){
            foreach($aRecipients as $sTarget)if(!$this->allowed($sUid,$sTarget))throw new \RuntimeException('Sharing with this recipient is unavailable.',403);
            $aValues=['mode'=>$sMode,'interval_sec'=>$nInterval]+$this->stopped()+$this->resetDevices($this->row($sUid));if($this->row($sUid))$this->update($sUid,$aValues);else $this->insert(self::TABLE,['owner'=>$sUid]+$aValues);
            $this->clearFamily($sUid);$this->clearAcl($sUid);foreach(array_unique($aRecipients) as $sTarget)$this->insert(self::ACL,['owner'=>$sUid,'recipient'=>$sTarget]);return $this->own($sUid,$this->row($sUid),time());
        });if($this->multi($aPrevious)&&$this->oHistory)$this->oHistory->stopShared($sUid,(string)$aPrevious['token_hash']);return $aResult;});
    }
    /** Zapne novou krátkou relaci výhradně po explicitním souhlasu; tajný token vrací jen iniciátorovi. */
    public function start(bool $bConsent,array $aConfirmedRecipients,string $sDevice=''): array {
        $sUid=$this->uid();return $this->locked($sUid,function()use($sUid,$bConsent,$aConfirmedRecipients,$sDevice){
            $aRow=$this->row($sUid);$aTargets=$this->recipients($sUid);$nNow=time();
            if(!$bConsent||!$aRow||!$aTargets)throw new \RuntimeException('Choose location recipients first.',403);
            foreach($aConfirmedRecipients as $mTarget)if(!is_string($mTarget))throw new \InvalidArgumentException('Invalid location sharing settings.');
            if(count($aConfirmedRecipients)>32||array_diff($aTargets,$aConfirmedRecipients)||array_diff($aConfirmedRecipients,$aTargets))throw new \RuntimeException('Location recipients changed. Confirm again.',409);
            if((int)$aRow['expires_at']>$nNow)throw new \RuntimeException('Location sharing is already active.',409);
            foreach($aTargets as $sTarget)if(!$this->allowed($sUid,$sTarget))throw new \RuntimeException('Sharing with this recipient is unavailable.',403);
            $sToken=bin2hex(random_bytes(32));$sHash=hash('sha256',$sToken);if($sDevice!=='')$this->authorizedDevice($aRow,$sDevice);$this->clearFamily($sUid);$this->update($sUid,['token_hash'=>$sHash,'expires_at'=>$nNow+self::LEASE,'sample'=>'','received_at'=>0,'family_only'=>0]+$this->resetDevices($aRow,$sDevice!==''?$sHash:''));
            return $this->own($sUid,$this->row($sUid),$nNow)+['token'=>$sToken];
        });
    }
    /** Výslovný start pouze pro vybrané rodinné vztahy; běžné ACL se nepoužije a zůstane uložené. Vstup souhlas a potvrzené dvojice; výstup stav a token, atomicky zakládá relaci i ACL. */
    public function startFamily(bool $bConsent,array $aSelection,string $sDevice=''): array {
        $sUid=$this->uid();if(!$bConsent)throw new \RuntimeException('Access denied.',403);
        return $this->locked($sUid,function()use($sUid,$aSelection,$sDevice){
            $aRow=$this->row($sUid);$nNow=time();if($aRow&&(int)$aRow['expires_at']>$nNow)throw new \RuntimeException('Location sharing is already active.',409);
            $sToken=bin2hex(random_bytes(32));$sHash=hash('sha256',$sToken);if($sDevice!=='')$this->authorizedDevice($aRow,$sDevice);
            return $this->oFamily->startLiveScope($sUid,$sHash,$aSelection,function()use($sUid,$aRow,$nNow,$sToken,$sHash,$sDevice){
                $aValues=['token_hash'=>$sHash,'expires_at'=>$nNow+self::LEASE,'sample'=>'','received_at'=>0,'family_only'=>1]+$this->resetDevices($aRow,$sDevice!==''?$sHash:'');
                if($aRow)$this->update($sUid,$aValues);else $this->insert(self::TABLE,['owner'=>$sUid,'mode'=>'dynamic','interval_sec'=>30]+$aValues);
                return $this->own($sUid,$this->row($sUid),$nNow)+['token'=>$sToken];
            });
        });
    }
    /** Porovná token s hashem bez časového úniku; vstup nikdy nezapisuje do logu. */
    private function matches(?array $aRow,string $sToken): bool {return $aRow!==null&&strlen($sToken)===64&&hash_equals((string)$aRow['token_hash'],hash('sha256',$sToken));}
    /** Ukončí vlastní relaci; token při automatickém zavření brání zastavení novější relace. */
    public function stop(string $sToken=''): array {
        $sUid=$this->uid();return $this->locked($sUid,function()use($sUid,$sToken){$aRow=$this->row($sUid);if($aRow&&($sToken===''||$this->matches($aRow,$sToken))){$this->endSession($sUid,$aRow);$this->clearFamily($sUid);}return $this->own($sUid,$this->row($sUid),time());});
    }
    /** Uloží jediný čerstvý vzorek vlastníka, nikdy historii. Ověří interval, token i platnost relace. */
    public function publish(string $sToken,array $aPoint): array {
        $sUid=$this->uid();return $this->locked($sUid,function()use($sUid,$sToken,$aPoint){
            $aRow=$this->row($sUid);$nNow=time();if($this->multi($aRow)||!$this->matches($aRow,$sToken)||(int)$aRow['expires_at']<=$nNow)throw new \RuntimeException('Location sharing has ended.',403);
            foreach(['lat','lon','accuracy','captured'] as $sKey)if(!isset($aPoint[$sKey])||(!is_int($aPoint[$sKey])&&!is_float($aPoint[$sKey]))||!is_finite((float)$aPoint[$sKey]))throw new \InvalidArgumentException('Invalid location sample.');
            if(abs($aPoint['lat'])>90||abs($aPoint['lon'])>180||$aPoint['accuracy']<0||$aPoint['accuracy']>100||$aPoint['captured']>$nNow+5||$aPoint['captured']<$nNow-30)throw new \InvalidArgumentException('Invalid location sample.');
            $aPrevious=json_decode((string)$aRow['sample'],true);$nMin=$aRow['mode']==='fixed'?(int)$aRow['interval_sec']:10;
            if((int)$aRow['received_at']>0&&($nNow-(int)$aRow['received_at']<$nMin-1||$aPoint['captured']<=($aPrevious['captured']??0)))throw new \RuntimeException('Location update is too early.',409);
            /** Zapíše vzorek jen v již ověřeném rozsahu; rodinný zámek zůstane držen po celý zápis. */
            $fnPublish=function(bool $bAllowed)use($sUid,$aPoint,$nNow,$aRow){
                if(!$bAllowed){$this->endSession($sUid,$aRow);$this->clearFamily($sUid);throw new \RuntimeException('Location sharing has ended.',403);}
                $aSample=['lat'=>$aPoint['lat'],'lon'=>$aPoint['lon'],'accuracy'=>$aPoint['accuracy'],'captured'=>$aPoint['captured']];
                $this->update($sUid,['sample'=>json_encode($aSample,JSON_THROW_ON_ERROR),'received_at'=>$nNow,'expires_at'=>$nNow+self::LEASE]);return ['expires'=>$nNow+self::LEASE,'received'=>$nNow];
            };
            if((int)($aRow['family_only']??0))return $this->oFamily->withLiveScope($sUid,(string)$aRow['token_hash'],null,fn(array $aGrants)=>$fnPublish($aGrants!==[]));
            $bAllowed=false;foreach($this->recipients($sUid) as $sTarget)if($this->allowed($sUid,$sTarget)){$bAllowed=true;break;}return $fnPublish($bAllowed);
        });
    }
    /** Vrací pouze živé polohy výslovně sdílené s přihlášeným uživatelem; znovu kontroluje ACL pod zámkem. */
    public function incoming(): array {
        $sUid=$this->uid();$aItems=[];$aOwners=[];
        foreach($this->rows(self::ACL,['recipient'=>$sUid],128) as $aGrant)if($aGrant['recipient']===$sUid)$aOwners[$aGrant['owner']]=$aGrant['owner'];
        foreach($this->rows(self::FAMILY,['adult_key'=>hash('sha256',$sUid)],128) as $aGrant)if($aGrant['adult']===$sUid)$aOwners[$aGrant['child']]=$aGrant['child'];
        foreach($aOwners as $sOwner){try{$aItem=$this->locked($sOwner,function()use($sUid,$sOwner){
            $aRow=$this->row($sOwner);$nNow=time();if(!$aRow||(int)$aRow['expires_at']<=$nNow||(int)$aRow['received_at']<=0)return null;
            /** Vytvoří READ odpověď s nejkratší platností grantu, nikdy bez čerstvého vzorku. */
            $fnRead=function(int $nExpiry)use($aRow,$sOwner){$aBest=$this->deviceWinner($aRow,time());if($this->multi($aRow)&&!$aBest)return null;if($aBest)$nExpiry=min($nExpiry,$aBest['received']+75,(int)$aBest['point']['captured']+90);if($nExpiry<=time())return null;$aPoint=$aBest['point']??json_decode((string)$aRow['sample'],true);if(!is_array($aPoint))return null;$oOwner=$this->oUsers->get($sOwner);if(!$oOwner)return null;return ['owner'=>$sOwner,'label'=>$oOwner->getDisplayName(),'position'=>$aPoint,'received'=>$aBest['received']??(int)$aRow['received_at'],'expires'=>$nExpiry];};
            if((int)($aRow['family_only']??0))return $this->oFamily->withLiveScope($sOwner,(string)$aRow['token_hash'],$sUid,function(array $aGrants)use($fnRead,$aRow){if(!$aGrants)return null;return $fnRead(min((int)$aRow['expires_at'],max(array_column($aGrants,'adult_at'))));});
            if(!in_array($sUid,$this->recipients($sOwner),true)||!$this->allowed($sOwner,$sUid))return null;
            return $fnRead((int)$aRow['expires_at']);
        });if($aItem)$aItems[]=$aItem;}catch(\RuntimeException $oError){if($oError->getCode()!==409)throw $oError;}}
        return $aItems;
    }
    /** Úklid odstraněného účtu z nativní události Nextcloudu. Vstup: UID z události; bez návratové hodnoty. Pod zámkem a v transakci odstraní vlastní relaci a ACL i přijaté živé granty; nesahá na jiné vzorky ani historii. */
    public function deleteAccount(string $sUid): void {
        $this->locked($sUid,function()use($sUid){$this->transaction(function()use($sUid){
            $this->clearAcl($sUid);
            $this->clearFamily($sUid);
            $oQuery=$this->oDb->getQueryBuilder();$oQuery->delete(self::ACL)->where($oQuery->expr()->eq('recipient',$this->param($oQuery,$sUid)))->executeStatement();
            $oQuery=$this->oDb->getQueryBuilder();$oQuery->delete(self::FAMILY)->where($oQuery->expr()->eq('adult_key',$this->param($oQuery,hash('sha256',$sUid))))->executeStatement();
            $oQuery=$this->oDb->getQueryBuilder();$oQuery->delete(self::TABLE)->where($oQuery->expr()->eq('owner',$this->param($oQuery,$sUid)))->executeStatement();
        });});
    }
    /** Pravidelný úklid expirovaných vzorků; maximálně 256 relací za běh, pod zámkem vlastníka. */
    public function purgeExpired(): void {
        $oQuery=$this->oDb->getQueryBuilder();$oQuery->select('owner')->from(self::TABLE)->setMaxResults(256);
        $oQuery->where($oQuery->expr()->gt('expires_at',$this->param($oQuery,0)))->andWhere($oQuery->expr()->lte('expires_at',$this->param($oQuery,time())));
        $oResult=$oQuery->executeQuery();try{$aRows=$oResult->fetchAllAssociative();}finally{$oResult->closeCursor();}
        foreach($aRows as $aRow){$sUid=$aRow['owner'];try{$this->locked($sUid,function()use($sUid){$aCurrent=$this->row($sUid);if($aCurrent&&(int)$aCurrent['expires_at']>0&&(int)$aCurrent['expires_at']<=time()){$this->endSession($sUid,$aCurrent);$this->clearFamily($sUid);}});}catch(\RuntimeException $oError){if($oError->getCode()!==409)throw $oError;}}
    }
}
