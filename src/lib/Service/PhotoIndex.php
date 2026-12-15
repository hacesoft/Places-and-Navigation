<?php
/* 2026-12-15 / 1.8.11: souhrn fotografií a GPS. Předpony o objekt, a pole, s text, n číslo, b příznak, h prvek, fn funkce. */
/* 2026-12-15 / 1.8.9: volitelný zoom, časové meze médií a práce s cache. Předpony h prvek, s text, a pole, n číslo, o objekt, b příznak, fn funkce. */
/* 2026-12-14 / 1.8.4: záložky, výběr více složek a živý stav. Předpony h prvek, s text, a pole, n číslo, o objekt, b příznak, fn funkce. */
/* 2026-12-14 / 1.8.3: karty, volba složky a Dashboard. Předpony s text, n číslo, a pole, o objekt, h prvek, b logická hodnota, fn funkce. */
/* 2026-12-14 / 1.8.1: filtrace a zobrazení fotografií a videí. Předpony s text, n číslo, a pole, o objekt, h prvek, b logická hodnota, fn funkce. */
/* 2026-12-14 / 1.8.0: samostatná vrstva fotografií a její index. Předpony s text, n číslo, a pole, o objekt, h prvek či stream, b logická hodnota, fn funkce, m smíšený typ. */
declare(strict_types=1);
namespace OCA\HcNavigation\Service;

use OCA\HcNavigation\AppInfo\Application;
use OCP\{IAppConfig, IDBConnection, IGroupManager, IUserSession};
use OCP\Files\{File, Folder, IRootFolder, Node, NotFoundException};
use OCP\Lock\ILockingProvider;
use OCP\DB\QueryBuilder\IQueryBuilder;
use Psr\Log\LoggerInterface;

final class PhotoIndex {
    private const SOURCE='hc_nav_source', PHOTO='hc_nav_photo', QUEUE='hc_nav_queue';
    private const APP=Application::APP_ID;

    /** Přijme databázi, soubory, konfiguraci, relaci, skupiny, zámky a log. Bez zápisu. */
    public function __construct(
        private IDBConnection $oDb, private IRootFolder $oRoot, private IAppConfig $oConfig,
        private IUserSession $oSession, private IGroupManager $oGroups,
        private ILockingProvider $oLocks, private LoggerInterface $oLog
    ) {}

    /** Z relace získá přihlášený účet nebo odmítne požadavek. */
    private function uid(): string {
        return $this->oSession->getUser()?->getUID() ?? throw new \RuntimeException('Access denied.',403);
    }

    /** Bez vstupu vrátí uložený provozní stav administrátora. */
    private function mode(): string {
        return $this->oConfig->getValueString(self::APP,'photo_mode','off');
    }

    /** Provede callback pod zámkem indexu, vrací výsledek a uvolní zámek i při chybě. */
    private function locked(\Closure $fnAction): mixed {
        $sLock='hc_navigation/photo-index';
        $this->oLocks->acquireLock($sLock,ILockingProvider::LOCK_EXCLUSIVE);
        try { return $fnAction(); }
        finally { $this->oLocks->releaseLock($sLock,ILockingProvider::LOCK_EXCLUSIVE); }
    }

    /** Z interní tabulky a filtrů sestaví parametrizovaný dotaz bez spuštění. */
    private function query(string $sTable, array $aWhere=[]): IQueryBuilder {
        $oQuery=$this->oDb->getQueryBuilder();
        $oQuery->select('*')->from($sTable);
        foreach ($aWhere as $sColumn=>$mValue) {
            $oQuery->andWhere($oQuery->expr()->eq($sColumn,$oQuery->createNamedParameter($mValue)));
        }
        return $oQuery;
    }

    /** Provede připravený dotaz a vrátí řádky, kurzor vždy uzavře. */
    private function rows(IQueryBuilder $oQuery): array {
        $oResult=$oQuery->executeQuery();
        try { return $oResult->fetchAllAssociative(); }
        finally { $oResult->closeCursor(); }
    }

    /** Podle interních podmínek upraví metadata nebo při null odstraní řádky. Nic nevrací. */
    private function change(string $sTable, array $aWhere, ?array $aValues=null): void {
        $oQuery=$this->oDb->getQueryBuilder();
        if ($aValues===null) $oQuery->delete($sTable);
        else {
            $oQuery->update($sTable);
            foreach ($aValues as $sColumn=>$mValue) $oQuery->set($sColumn,$oQuery->createNamedParameter($mValue));
        }
        foreach ($aWhere as $sColumn=>$mValue) $oQuery->andWhere($oQuery->expr()->eq($sColumn,$oQuery->createNamedParameter($mValue)));
        $oQuery->executeStatement();
    }

    /** Do interní tabulky vloží parametrizovaný řádek, bez návratové hodnoty. */
    private function insert(string $sTable, array $aValues): void {
        $oQuery=$this->oDb->getQueryBuilder();
        $oQuery->insert($sTable);
        foreach ($aValues as $sColumn=>$mValue) $oQuery->setValue($sColumn,$oQuery->createNamedParameter($mValue));
        $oQuery->executeStatement();
    }

    /** Pro účet načte zdroje, včetně původního klíče z verze 1.8.3. UID porovná přesně i na MariaDB. */
    private function sources(string $sUid): array {
        $aRows=$this->rows($this->query(self::SOURCE,['uid'=>$sUid]));
        return array_values(array_filter($aRows,static fn(array $aRow):bool=>$aRow['uid']===$sUid));
    }

    /** Ze jména účtu a cesty vrátí přístupný adresář Nextcloudu, jinak vyhodí výjimku. */
    private function folder(string $sUid, string $sPath): Folder {
        if ($sPath==='' || strlen($sPath)>1024 || preg_match('~(?:^|/)(?:\.{0,2}|@eaDir)(?:/|$)|[\x00-\x1f\\\\]~i',$sPath)) throw new \InvalidArgumentException();
        $oFolder=$this->oRoot->getUserFolder($sUid)->get($sPath);
        if (!$oFolder instanceof Folder || !$oFolder->isReadable()) throw new \InvalidArgumentException();
        return $oFolder;
    }

    /** Pro adresář účtu vrátí seřazené názvy přístupných složek, bez souborů a zápisu do indexu. */
    public function folders(string $sPath): array {
        $sUid=$this->uid();
        $oFolder=$sPath===''?$this->oRoot->getUserFolder($sUid):$this->folder($sUid,$sPath);
        $aNames=[];
        foreach ($oFolder->getDirectoryListing() as $oChild) {
            if (!$oChild instanceof Folder || !$oChild->isReadable()) continue;
            $sName=$oChild->getName();
            if (in_array(strtolower($sName),['.','..','@eadir'],true) || str_contains($sName,'/')) continue;
            $aNames[]=$sName;
        }
        natcasesort($aNames);
        return ['folders'=>array_values($aNames)];
    }

    /** Ze seznamu cest odstraní duplicity. Překryvy a neplatné cesty odmítne bez zápisu. */
    public static function paths(array $aPaths): array {
        if (count($aPaths)>32) throw new \InvalidArgumentException();
        $aClean=[];
        foreach ($aPaths as $sValue) {
            if (!is_string($sValue)) throw new \InvalidArgumentException();
            $sPath=trim($sValue,'/');
            if ($sPath==='' || strlen($sPath)>1024 || preg_match('~(?:^|/)(?:\.{0,2}|@eaDir)(?:/|$)|[\x00-\x1f\\\\]~i',$sPath)) throw new \InvalidArgumentException();
            if (in_array($sPath,$aClean,true)) continue;
            foreach ($aClean as $sOther) {
                if (str_starts_with($sPath,$sOther.'/') || str_starts_with($sOther,$sPath.'/')) throw new \InvalidArgumentException();
            }
            $aClean[]=$sPath;
        }
        return $aClean;
    }

    /** Uloží sadu vlastních složek v transakci. Zachová index i průběh nezměněných zdrojů. */
    public function configure(array $aPaths): void {
        $sUid=$this->uid();
        $aPaths=self::paths($aPaths);
        $this->locked(function () use ($sUid,$aPaths): void {
            $aOld=$this->sources($sUid);
            $aAdded=array_diff($aPaths,array_column($aOld,'folder'));
            $nLast=$aOld?max(array_column($aOld,'changed_at')):0;
            if ($aAdded && !$this->oGroups->isAdmin($sUid) && time()-(int)$nLast<3600) throw new \RuntimeException('rate',429);
            $aNew=[];
            foreach ($aAdded as $sPath) {
                $oFolder=$this->folder($sUid,$sPath);
                $aNew[]=['account'=>hash('sha256',$sUid."\0".$sPath),'uid'=>$sUid,'folder'=>$sPath,
                    'mount'=>$oFolder->getStorage()->getId(),'prefix'=>rtrim($oFolder->getInternalPath(),'/'),
                    'root_id'=>$oFolder->getId(),'cursor_id'=>0,'changed_at'=>time()];
            }
            if (!$aAdded && count($aPaths)===count($aOld)) return;
            $this->oDb->beginTransaction();
            try {
                foreach ($aOld as $aRow) {
                    if (in_array($aRow['folder'],$aPaths,true)) continue;
                    $aKey=['account'=>$aRow['account']];
                    $this->change(self::PHOTO,$aKey);
                    $this->change(self::SOURCE,$aKey);
                }
                foreach ($aNew as $aRow) $this->insert(self::SOURCE,$aRow);
                if (!$aAdded && $aPaths && $nLast) {
                    foreach ($aOld as $aRow) {
                        if (!in_array($aRow['folder'],$aPaths,true)) continue;
                        $this->change(self::SOURCE,['account'=>$aRow['account']],['changed_at'=>$nLast]);
                        break;
                    }
                }
                if (!$aPaths && $nLast) {
                    $this->insert(self::SOURCE,['account'=>hash('sha256',$sUid),'uid'=>$sUid,'folder'=>'',
                        'mount'=>'','prefix'=>'','root_id'=>0,'cursor_id'=>-1,'changed_at'=>$nLast]);
                }
                $this->oDb->commit();
            } catch (\Throwable $oError) {
                $this->oDb->rollBack();
                throw $oError;
            }
        });
    }

    /** Při odstranění účtu odstraní všechny jeho zdroje a odvozená metadata. */
    public function forget(string $sUid): void {
        foreach ($this->sources($sUid) as $aRow) {
            $aKey=['account'=>$aRow['account']];
            $this->change(self::SOURCE,$aKey);
            $this->change(self::PHOTO,$aKey);
        }
    }

    //** -------------------------------------------------------------------
    /** Pro zdroje aktuálního účtu spočítá unikátní fotografie a jejich platné body v indexu.
     * Čte jen evidenci souborů a GPS index. Při nedostupném zdroji označí výsledek jako neúplný.
     */
    private function photoSummary(array $aSources): array {
        $oQuery=$this->oDb->getQueryBuilder();
        $oExpr=$oQuery->expr();
        $aScopes=$aAccounts=[];
        $bPartial=false;
        foreach ($aSources as $aSource) {
            if ($aSource['folder']==='') continue;
            try {
                $oFolder=$this->folder($aSource['uid'],$aSource['folder']);
                $aRoot=$this->rows($this->query('filecache',['fileid'=>$aSource['root_id']]))[0]??null;
                if (!$aRoot || (int)$oFolder->getId()!==(int)$aSource['root_id'] || $aRoot['path']!==$aSource['prefix']) {
                    $bPartial=true;
                    continue;
                }
            } catch (\Throwable $oError) {
                $bPartial=true;
                continue;
            }
            $oStorage=$oExpr->eq('f.storage',$oQuery->createNamedParameter((int)$aRoot['storage'],IQueryBuilder::PARAM_INT));
            $aScopes[]=$aRoot['path']===''?$oStorage:$oExpr->andX($oStorage,$oExpr->like('f.path',
                $oQuery->createNamedParameter($this->oDb->escapeLikeParameter($aRoot['path']).'/%')));
            $aAccounts[]=$aSource['account'];
        }
        if (!$aScopes) return ['total'=>0,'gps'=>0,'partial'=>$bPartial];
        $oName=$oQuery->createFunction('LOWER(f.name)');
        $aExtensions=[];
        foreach (MediaMetadata::IMAGES as $sExtension) {
            $aExtensions[]=$oExpr->like($oName,$oQuery->createNamedParameter('%.'.$sExtension));
        }
        $oPath=$oQuery->createFunction('LOWER(f.path)');
        $oQuery->selectAlias($oQuery->createFunction('COUNT(DISTINCT f.fileid)'),'photo_count')
            ->selectAlias($oQuery->createFunction('COUNT(DISTINCT p.file_id)'),'gps_count')
            ->from('filecache','f')
            ->innerJoin('f','mimetypes','m',$oExpr->eq('m.id','f.mimetype'))
            ->leftJoin('f',self::PHOTO,'p',$oExpr->andX($oExpr->eq('p.file_id','f.fileid'),$oExpr->eq('p.etag','f.etag'),
                $oExpr->eq('p.media_kind',$oQuery->createNamedParameter('photo')),
                $oExpr->in('p.account',$oQuery->createNamedParameter($aAccounts,IQueryBuilder::PARAM_STR_ARRAY))))
            ->where(count($aScopes)===1?$aScopes[0]:$oExpr->orX(...$aScopes))
            ->andWhere($oExpr->orX(...$aExtensions))
            ->andWhere($oExpr->orX($oExpr->like('m.mimetype',$oQuery->createNamedParameter('image/%')),
                $oExpr->eq('m.mimetype',$oQuery->createNamedParameter('application/octet-stream'))))
            ->andWhere($oExpr->notIn('m.mimetype',$oQuery->createNamedParameter(['image/svg','image/svg+xml'],IQueryBuilder::PARAM_STR_ARRAY)))
            ->andWhere($oExpr->notLike($oPath,$oQuery->createNamedParameter('@eadir/%')))
            ->andWhere($oExpr->notLike($oPath,$oQuery->createNamedParameter('%/@eadir/%')));
        $aRow=$this->rows($oQuery)[0];
        return ['total'=>(int)$aRow['photo_count'],'gps'=>(int)$aRow['gps_count'],'partial'=>$bPartial];
    }

    //** -------------------------------------------------------------------
    /** Vrátí vlastní průběh a časy posledních dávek. Globální fronta a historie jsou jen pro správce. */
    public function status(bool $bSummary=false): array {
        $sUid=$this->uid();
        $aInfo=['sources'=>[],'folder'=>'','mode'=>$this->mode(),'admin'=>$this->oGroups->isAdmin($sUid),
            'scanning'=>false,'exif'=>function_exists('exif_read_data')];
        $aSources=$this->sources($sUid);
        foreach ($aSources as $aRow) {
            if ($aRow['folder']==='') continue;
            $oQuery=$this->query(self::PHOTO,['account'=>$aRow['account']]);
            $oQuery->selectAlias($oQuery->func()->count('file_id'),'total');
            $bDone=(int)$aRow['cursor_id']<0;
            $aInfo['sources'][]=['path'=>$aRow['folder'],'since'=>(int)$aRow['changed_at'],'done'=>$bDone,'seen'=>(int)$aRow['scan_seen'],
                'total'=>(int)$aRow['scan_total'],'last'=>(int)$aRow['scan_time'],'state'=>(int)$aRow['scan_state'],
                'errors'=>(int)$aRow['scan_errors'],'gps'=>(int)$this->rows($oQuery)[0]['total']];
            if (!$bDone) $aInfo['scanning']=true;
        }
        $aInfo['folder']=$aInfo['sources'][0]['path']??'';
        if ($aInfo['admin']) {
            $aInfo['cron']=(int)$this->oConfig->getValueString(self::APP,'photo_cron','0',true);
            $oQuery=$this->query(self::QUEUE);
            $oQuery->selectAlias($oQuery->func()->count('file_id'),'total');
            $aInfo[self::QUEUE]=(int)$this->rows($oQuery)[0]['total'];
            $aInfo['history']=json_decode($this->oConfig->getValueString(self::APP,'photo_history','[]',true),true);
        }
        if ($bSummary) $aInfo['photoSummary']=$this->photoSummary($aSources);
        return $aInfo;
    }


    /** Ověří správce, provede vybranou operaci nad indexem a zapíše posledních 20 akcí. */
    public function manage(string $sAction): void {
        if (!$this->oGroups->isAdmin($this->uid())) throw new \RuntimeException('Access denied.',403);
        if (!in_array($sAction,['run','pause','off','clear','rebuild'],true)) throw new \InvalidArgumentException();
        $this->locked(function () use ($sAction): void {
            $sMode=$sAction;
            if (in_array($sAction,['clear','rebuild'],true)) {
                $this->oConfig->setValueString(self::APP,'photo_mode','off');
                $this->change(self::PHOTO,[]);
                $this->change(self::QUEUE,[]);
                $this->change(self::SOURCE,[],['cursor_id'=>0,'scan_seen'=>0,'scan_total'=>0,'scan_time'=>0,'scan_state'=>0,'scan_errors'=>0]);
                $sMode=$sAction==='clear'?'off':'run';
            }
            $this->oConfig->setValueString(self::APP,'photo_mode',$sMode);
            $aHistory=json_decode($this->oConfig->getValueString(self::APP,'photo_history','[]',true),true)?:[];
            array_unshift($aHistory,[time(),$sAction,$this->uid()]);
            $this->oConfig->setValueString(self::APP,'photo_history',json_encode(array_slice($aHistory,0,20)),true);
        });
        if (in_array($sAction,['run','rebuild'],true)) $this->process(true);
    }

    /** Z události média zařadí pouze ID v nakonfigurovaném umístění. Nečte obsah souboru. */
    public function enqueue(Node $oNode): void {
        if (!$oNode instanceof File || !MediaMetadata::kind($oNode->getName())) return;
        $nId=(int)$oNode->getId();
        if ($nId<=0) return;
        $aSources=$this->rows($this->query(self::SOURCE,['mount'=>$oNode->getStorage()->getId()]));
        foreach ($aSources as $aSource) {
            if ($aSource['folder']==='' || self::relative($aSource,$oNode->getInternalPath())===null) continue;
            $aKey=['file_id'=>$nId];
            $aValue=['stamp'=>bin2hex(random_bytes(16))];
            try { $this->insert(self::QUEUE,$aKey+$aValue); }
            catch (\OCP\DB\Exception $oError) {
                if ($oError->getReason()!==\OCP\DB\Exception::REASON_UNIQUE_CONSTRAINT_VIOLATION) throw $oError;
                $this->change(self::QUEUE,$aKey,$aValue);
            }
            return;
        }
    }

    /** Ověří hranice zdroje a vrátí relativní cestu média bez systémových adresářů nebo null. */
    public static function relative(array $aSource,string $sPath): ?string {
        $sPrefix=$aSource['prefix']===''?'':$aSource['prefix'].'/';
        if (!str_starts_with($sPath,$sPrefix)) return null;
        $sRelative=substr($sPath,strlen($sPrefix));
        if (preg_match('~(?:^|/)(?:\.{0,2}|@eaDir)(?:/|$)|[\x00-\x1f\\\\]~i',$sRelative)) return null;
        return MediaMetadata::kind($sRelative)?$sRelative:null;
    }

    /** Pro zdroj a relativní cestu ověří právě platná práva, identitu a typ. Vrátí médium nebo null. */
    private function resolve(Folder $oFolder,array $aSource,string $sRelative,int $nId): ?File {
        if ((int)$oFolder->getId()!==(int)$aSource['root_id']) return null;
        try { $oFile=$oFolder->get($sRelative); }
        catch (NotFoundException $oError) { return null; }
        return $oFile instanceof File && $oFile->isReadable() && (int)$oFile->getId()===$nId
            && MediaMetadata::accepts($oFile->getName(),$oFile->getMimeType()) && $oFile->getStorage()->getId()===$aSource['mount']
            && self::relative($aSource,$oFile->getInternalPath())===$sRelative ? $oFile : null;
    }

    /** Z položky souborové cache aktualizuje jeden bod. Originál nemění, při chybě uloží varování. Vrací počet chyb. */
    private function index(Folder $oFolder,array $aSource,array $aEntry): int {
        $sPath=self::relative($aSource,$aEntry['path']);
        if ($sPath===null) return 0;
        $nId=(int)$aEntry['fileid'];
        $aKey=['account'=>$aSource['account'],'file_id'=>$nId];
        try {
            $oFile=$this->resolve($oFolder,$aSource,$sPath,$nId);
            if (!$oFile) return 0;
            $sEtag=$oFile->getEtag();
            $aMeta=MediaMetadata::read($oFile);
            $this->change(self::PHOTO,$aKey);
            if ($aMeta) $this->insert(self::PHOTO,$aKey+$aMeta+['media_kind'=>MediaMetadata::kind($sPath),'relative_path'=>$sPath,'etag'=>$sEtag]);
        } catch (\Throwable $oError) {
            $this->oLog->warning('Photo indexing failed',['app'=>self::APP,'fileId'=>$nId,'type'=>get_class($oError)]);
            return 1;
        }
        return 0;
    }

    /** Pro kořen úložiště a poslední ID vrátí parametrizovaný dotaz na zbývající položky. */
    private function scanQuery(array $aRoot,int $nCursor): IQueryBuilder {
        $oQuery=$this->query('filecache',['storage'=>$aRoot['storage']]);
        $oQuery->select('fileid','path')->andWhere($oQuery->expr()->gt('fileid',$oQuery->createNamedParameter($nCursor)));
        if ($aRoot['path']!=='') $oQuery->andWhere($oQuery->expr()->like('path',$oQuery->createNamedParameter($this->oDb->escapeLikeParameter($aRoot['path']).'/%')));
        return $oQuery;
    }

    /** Provede omezenou dávku fronty a prvotního průchodu. Příznak rychlého startu zkrátí dávku, mění jen index. */
    public function process(bool $bQuick=false): void {
        if ($this->mode()!=='run') return;
        $this->locked(function () use ($bQuick): void {
            $nEnd=microtime(true)+($bQuick?2:8);
            $aJobs=$this->rows($this->query(self::QUEUE)->orderBy('file_id')->setMaxResults(80));
            $oPending=$this->query(self::SOURCE);
            $oPending->andWhere($oPending->expr()->gte('cursor_id',$oPending->createNamedParameter(0)));
            $aSources=$this->rows(($aJobs?$this->query(self::SOURCE):$oPending)->orderBy('scan_time','ASC'));
            if (!$bQuick && ($aJobs || $aSources)) $this->oConfig->setValueString(self::APP,'photo_cron',(string)time(),true);
            $aFolders=[];
            foreach ($aSources as $aSource) {
                if ($aSource['folder']==='') continue;
                try { $aFolders[$aSource['account']]=$this->folder($aSource['uid'],$aSource['folder']); }
                catch (\Throwable $oError) {
                    $this->change(self::SOURCE,['account'=>$aSource['account']],['scan_state'=>2,'scan_time'=>time()]);
                }
            }
            foreach ($aJobs as $aJob) {
                if (microtime(true)>$nEnd-($bQuick?1.5:4)) break;
                $aEntry=$this->rows($this->query('filecache',['fileid'=>$aJob['file_id']]))[0]??null;
                $this->change(self::PHOTO,['file_id'=>$aJob['file_id']]);
                if ($aEntry) foreach ($aSources as $aSource) {
                    $oFolder=$aFolders[$aSource['account']]??null;
                    if ($oFolder) $this->index($oFolder,$aSource,$aEntry);
                }
                $this->change(self::QUEUE,$aJob);
            }
            $nLeft=$bQuick?60:400;
            foreach ($aSources as $aSource) {
                $oFolder=$aFolders[$aSource['account']]??null;
                if ($aSource['folder']==='' && (int)$aSource['cursor_id']>=0) {
                    $this->change(self::SOURCE,['account'=>$aSource['account']],['cursor_id'=>-1]);
                }
                if (!$oFolder || (int)$aSource['cursor_id']<0) continue;
                $aRoot=$this->rows($this->query('filecache',['fileid'=>$aSource['root_id']]))[0]??null;
                $aKey=['account'=>$aSource['account']];
                if (!$aRoot || $aRoot['path']!==$aSource['prefix'] || (int)$oFolder->getId()!==(int)$aSource['root_id']) {
                    $this->change(self::SOURCE,$aKey,['scan_state'=>3,'scan_time'=>time()]);
                    continue;
                }
                $oQuery=$this->scanQuery($aRoot,(int)$aSource['cursor_id']);
                $nSeen=(int)$aSource['scan_seen'];
                $nErrors=(int)$aSource['scan_errors'];
                $nTotal=(int)$aSource['scan_total'];
                if (!$nTotal) {
                    $oCount=$this->scanQuery($aRoot,(int)$aSource['cursor_id']);
                    $oCount->selectAlias($oCount->func()->count('fileid'),'total');
                    $nTotal=$nSeen+(int)$this->rows($oCount)[0]['total'];
                }
                $this->change(self::SOURCE,$aKey,['scan_state'=>1,'scan_total'=>$nTotal,'scan_time'=>time()]);
                $aEntries=$this->rows($oQuery->orderBy('fileid')->setMaxResults($nLeft));
                $nCursor=-1;
                $bDone=count($aEntries)<$nLeft;
                foreach ($aEntries as $aEntry) {
                    $nErrors+=$this->index($oFolder,$aSource,$aEntry);
                    ++$nSeen;
                    $nCursor=(int)$aEntry['fileid'];
                    --$nLeft;
                    if (microtime(true)>$nEnd) { $bDone=false; break; }
                }
                $this->change(self::SOURCE,$aKey,['cursor_id'=>$bDone?-1:$nCursor,'scan_time'=>time(),
                    'scan_seen'=>$nSeen,'scan_errors'=>$nErrors,'scan_state'=>$bDone?4:5,
                    'scan_total'=>$bDone?$nSeen:max($nSeen,$nTotal)]);
                if (!$nLeft || microtime(true)>$nEnd) break;
            }
        });
    }

    //** -------------------------------------------------------------------
    /** Pro druh média získá nejstarší a nejnovější ověřený čas ze zdrojů uživatele.
     * Čas nula označuje chybějící údaj. Vrací sekundy UTC nebo prázdné pole, nic nezapisuje.
     */
    public function period(string $sKind): array {
        if (!in_array($sKind,['all','photo','video'],true)) throw new \InvalidArgumentException();
        if ($this->mode()==='off') return [];
        $aTimes=[];
        foreach ($this->sources($this->uid()) as $aSource) {
            if ($aSource['folder']==='') continue;
            try { $oFolder=$this->folder($aSource['uid'],$aSource['folder']); }
            catch (\Throwable $oError) { continue; }
            foreach (['ASC','DESC'] as $sOrder) {
                $nTime=$this->edgeTime($aSource,$oFolder,$sKind,$sOrder);
                if ($nTime!==null) $aTimes[]=$nTime;
            }
        }
        return $aTimes?['from'=>min($aTimes),'to'=>max($aTimes)]:[];
    }

    //** -------------------------------------------------------------------
    /** Pro zdroj, čitelnou složku, druh a směr řazení vrátí první dostupný čas nebo null.
     * Ověří identitu i etag souboru stejně jako při načtení bodů. Index nemění.
     */
    private function edgeTime(array $aSource,Folder $oFolder,string $sKind,string $sOrder): ?int {
        $aWhere=['account'=>$aSource['account']];
        if ($sKind!=='all') $aWhere['media_kind']=$sKind;
        $oQuery=$this->query(self::PHOTO,$aWhere);
        $oQuery->andWhere($oQuery->expr()->neq('taken_at',$oQuery->createNamedParameter(0)))
            ->orderBy('taken_at',$sOrder)->addOrderBy('file_id',$sOrder)->setMaxResults(32);
        for ($nOffset=0;;$nOffset+=32) {
            $aRows=$this->rows($oQuery->setFirstResult($nOffset));
            foreach ($aRows as $aRow) {
                try {
                    $oFile=$this->resolve($oFolder,$aSource,$aRow['relative_path'],(int)$aRow['file_id']);
                    if ($oFile && $oFile->getEtag()===$aRow['etag']) return (int)$aRow['taken_at'];
                } catch (\Throwable $oError) { continue; }
            }
            if (count($aRows)<32) return null;
        }
    }

    //** -------------------------------------------------------------------
    /** Z výřezu mapy, období a kurzoru vrátí stránku dostupných bodů. Cizí účet nelze zadat. */
    public function points(float $nSouth,float $nNorth,float $nWest,float $nEast,int $nFrom,int $nTo,int $nAfter,string $sSubfolder='',string $sKind='all',int $nLimit=100): array {
        if ($this->mode()==='off') return ['items'=>[]];
        $oQuery=$this->query(self::PHOTO);
        $aSources=$aFolders=$aWhere=[];
        foreach ($this->sources($this->uid()) as $aSource) {
            if ($aSource['folder']==='') continue;
            $sKey=$aSource['account'];
            $aSources[$sKey]=$aSource;
            $aWhere[]=$oQuery->expr()->eq('account',$oQuery->createNamedParameter($sKey));
        }
        if (!$aWhere) return ['items'=>[]];
        $oQuery->andWhere(count($aWhere)===1?$aWhere[0]:$oQuery->expr()->orX(...$aWhere));
        if ($sKind!=='all') {
            if (!in_array($sKind,['photo','video'],true)) throw new \InvalidArgumentException();
            $oQuery->andWhere($oQuery->expr()->eq('media_kind',$oQuery->createNamedParameter($sKind)));
        }
        $sSubfolder=trim($sSubfolder,'/');
        if ($sSubfolder!=='') {
            if (strlen($sSubfolder)>1024) throw new \InvalidArgumentException();
            $oQuery->andWhere($oQuery->expr()->like('relative_path',$oQuery->createNamedParameter($this->oDb->escapeLikeParameter($sSubfolder).'/%')));
        }
        $oExpr=$oQuery->expr();
        foreach ([['lat_e6','gte',$nSouth*1e6],['lat_e6','lte',$nNorth*1e6],['file_id','gt',$nAfter],
            ['taken_at','gte',$nFrom],['taken_at','lte',$nTo]] as [$sColumn,$sOp,$nValue]) {
            $oQuery->andWhere($oExpr->$sOp($sColumn,$oQuery->createNamedParameter((int)$nValue)));
        }
        if ($nEast-$nWest<360) {
            $nWest=($nWest+180)-360*floor(($nWest+180)/360)-180;
            $nEast=($nEast+180)-360*floor(($nEast+180)/360)-180;
            $oLeft=$oExpr->gte('lon_e6',$oQuery->createNamedParameter((int)($nWest*1e6)));
            $oRight=$oExpr->lte('lon_e6',$oQuery->createNamedParameter((int)($nEast*1e6)));
            $oQuery->andWhere($nWest>$nEast?$oExpr->orX($oLeft,$oRight):$oExpr->andX($oLeft,$oRight));
        }
        $nLimit=max(1,min(250,$nLimit));
        $aRows=$this->rows($oQuery->orderBy('file_id')->setMaxResults($nLimit));
        $aItems=[];
        foreach ($aRows as $aRow) {
            try {
                $aSource=$aSources[$aRow['account']];
                $oFolder=$aFolders[$aRow['account']]??=$this->folder($aSource['uid'],$aSource['folder']);
                $oFile=$this->resolve($oFolder,$aSource,$aRow['relative_path'],(int)$aRow['file_id']);
                if (!$oFile || $oFile->getEtag()!==$aRow['etag']) continue;
                $bVideo=$aRow['media_kind']==='video';
                if (isset($aItems[$aRow['file_id']])) continue;
                $aItems[$aRow['file_id']]=['kind'=>$aRow['media_kind'],'path'=>$bVideo?$aSource['folder'].'/'.$aRow['relative_path']:null,
                    'id'=>(int)$aRow['file_id'],'name'=>$oFile->getName(),'time'=>(int)$aRow['taken_at'],
                    'lat'=>$aRow['lat_e6']/1e6,'lon'=>$aRow['lon_e6']/1e6];
            } catch (\Throwable $oError) { continue; }
        }
        return ['items'=>array_values($aItems),'next'=>count($aRows)===$nLimit?(int)end($aRows)['file_id']:null];
    }
}
