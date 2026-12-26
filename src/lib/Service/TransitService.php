<?php
/* 2026-12-26 / 1.9.14: stav všech zdrojů, trajekty a ověřené doručení GTFS OASA. */
/* 2026-12-26 / 1.9.13: měřitelný průběh přípravy výřezů oddělený od chyb dopravy. */
/* 2026-12-25 / 1.9.11: trvalá místní cache všech povolených souborových zdrojů dopravy. */
/* 2026-12-25 / 1.9.9: chyby Overpassu ukládá po výřezech a oznamuje neúspěšnou obnovu dat. */
/* 2026-12-25 / 1.9.8: celostátní zastávky z místního indexu připravovaného na pozadí. */
/* 2026-12-24 / 1.9.7: volitelný styl linek veřejné dopravy. */
/* 2026-12-24 / 1.9.6: dočasně čte staré výřezy při obnově z místního archivu. */
/* 2026-12-23 / 1.9.1: regionální katalog, omezené dotazy OSM a GeoJSON ze Soubory.
 * Předpony a pole, b příznak, m smíšená hodnota, n číslo, o objekt, s text, x proud.
 */

declare(strict_types=1);

namespace OCA\HcNavigation\Service;

use OCA\HcNavigation\AppInfo\Application;
use OCA\HcNavigation\BackgroundJob\RefreshTransitFeed;
use OCA\HcNavigation\BackgroundJob\PrepareLocalTransitFeed;
use OCP\BackgroundJob\IJobList;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IAppData;
use OCP\Lock\ILockingProvider;
use OCP\Lock\LockedException;
use OCP\Files\NotFoundException;
use OCP\Files\IRootFolder;
use OCP\Http\Client\IClientService;
use OCP\ICacheFactory;
use OCP\IConfig;
use OCP\IUserSession;
use OCP\Security\ICredentialsManager;

final class TransitService {
    private const MODES = ['bus', 'train', 'tram', 'subway', 'trolleybus', 'light_rail', 'ferry'];
    private const MAX_BYTES = 8388608;
    private const MAX_GTFS_BYTES = 67108864;
    private const MAX_NATIONAL_GTFS_BYTES = 134217728;
    private const FEED_TTL = 21600;
    private const FEED_FALLBACK_TTL = 604800;
    private const IMPORT_FOLDER = 'Places and Navigation transit';

    //** -------------------------------------------------------------------
    /** Přijme závislosti ke čtení předvoleb, souborů a veřejného OSM zdroje. */
    public function __construct(
        private IConfig $oConfig,
        private IUserSession $oSession,
        private IRootFolder $oFiles,
        private IClientService $oHttp,
        private ICacheFactory $oCache,
        private ICredentialsManager $oCredentials,
        private IAppData $oAppData,
        private ILockingProvider $oLocks,
        private IJobList $oJobs,
        private TransitFeedIndex $oFeedIndex,
    ) {}

    //** -------------------------------------------------------------------
    /** Vrátí identifikátor účtu z aktuální relace. */
    private function uid(): string {
        return $this->oSession->getUser()?->getUID() ?? throw new \RuntimeException();
    }

    //** -------------------------------------------------------------------
    /** Načte zabudované regiony a jejich informační odkazy. */
    private function catalog(): array {
        return array_column(json_decode((string)file_get_contents(dirname(__DIR__, 2).'/appinfo/transit-regions.json'), true, 16, JSON_THROW_ON_ERROR), null, 'id');
    }

    //** -------------------------------------------------------------------
    /** Vrátí katalog, vlastní regiony a uložené volby účtu. */
    public function settings(): array {
        return $this->settingsFor($this->uid());
    }

    //** -------------------------------------------------------------------
    /** Načte uložené volby účtu také pro naplánovanou úlohu bez přihlášené relace. */
    private function settingsFor(string $sUid): array {
        $sStored = $this->oConfig->getUserValue($sUid, Application::APP_ID, 'transit', '{}');
        $aPreferences = json_decode($sStored, true) ?: [];
        if (isset($aPreferences['modes']) && !isset($aPreferences['modeVersion'])) {
            $aPreferences['modes'][] = 'ferry';
        }
        return [
            'catalog' => array_values($this->catalog()),
            'preferences' => $aPreferences + ['visible' => false, 'custom' => [], 'sources' => [], 'modes' => self::MODES, 'routeStyle' => 'colored'],
        ];
    }

    //** -------------------------------------------------------------------
    /** Ověří omezený text určený k zobrazení a vrátí upravenou hodnotu. */
    private function label(mixed $mValue, int $nMax = 180): string {
        if (!is_string($mValue) || strlen($mValue) > $nMax) {
            throw new \InvalidArgumentException('invalid_transit_config');
        }
        return trim($mValue);
    }

    //** -------------------------------------------------------------------
    /** Přijme pouze nepovinný odkaz HTTPS bez vloženého přihlášení. Odkazy server nikdy nenačítá. */
    private function link(mixed $mValue): string {
        $sUrl = $this->label($mValue, 600);
        if ($sUrl !== '' && (!filter_var($sUrl, FILTER_VALIDATE_URL) || !str_starts_with($sUrl, 'https://') || parse_url($sUrl, PHP_URL_USER) !== null)) {
            throw new \InvalidArgumentException('invalid_transit_config');
        }
        return $sUrl;
    }

    //** -------------------------------------------------------------------
    /** Ověří obdélník v pořadí jih, západ, sever, východ. */
    private function bounds(array $aBounds): array {
        if (count($aBounds) !== 4 || !array_is_list($aBounds) || count(array_filter($aBounds, 'is_numeric')) !== 4) {
            throw new \InvalidArgumentException('invalid_transit_bounds');
        }
        [$nS, $nW, $nN, $nE] = array_map('floatval', $aBounds);
        if (!($nS >= -90 && $nN <= 90 && $nS < $nN && $nW >= -180 && $nE <= 180 && $nW < $nE)) {
            throw new \InvalidArgumentException('invalid_transit_bounds');
        }
        return [$nS, $nW, $nN, $nE];
    }

    //** -------------------------------------------------------------------
    /** Normalizuje vlastní regiony a volby a zapíše je atomicky jako jednu uživatelskou preferenci. */
    public function save(array $aInput, array $aKeys = []): array {
        $aCatalog = $this->catalog();
        $aCustom = $aInput['custom'] ?? [];
        $aSources = $aInput['sources'] ?? [];
        if (!is_array($aCustom) || !array_is_list($aCustom) || count($aCustom) > 24 || !is_array($aSources) || count($aSources) > count($aCatalog) + 24) {
            throw new \InvalidArgumentException('invalid_transit_config');
        }
        $aRegions = [];
        foreach ($aCustom as $aRegion) {
            if (!is_array($aRegion) || !is_string($aRegion['id'] ?? null) || !preg_match('/^[a-z][a-z0-9-]{0,39}$/D', $aRegion['id'])
                || isset($aCatalog[$aRegion['id']]) || isset($aRegions[$aRegion['id']]) || !is_array($aRegion['bounds'] ?? null)) {
                throw new \InvalidArgumentException('invalid_transit_config');
            }
            $sId = $aRegion['id'];
            $sName = $this->label($aRegion['name'] ?? '');
            if ($sName === '') {
                throw new \InvalidArgumentException('invalid_transit_config');
            }
            $aRegions[$sId] = [
                'id' => $sId, 'name' => $sName, 'bounds' => $this->bounds($aRegion['bounds']),
                'provider' => $this->label($aRegion['provider'] ?? ''), 'url' => $this->link($aRegion['url'] ?? ''),
                'registrationUrl' => $this->link($aRegion['registrationUrl'] ?? ''),
                'notes' => $this->label($aRegion['notes'] ?? '', 1000),
            ];
        }
        $aSaved = [];
        $aOld = $this->settings()['preferences']['sources'];
        $aCredentials = [];
        foreach ($aSources as $sId => $aSource) {
            if (!isset($aCatalog[$sId]) && !isset($aRegions[$sId])) {
                continue;
            }
            if (!is_array($aSource)) {
                throw new \InvalidArgumentException('invalid_transit_config');
            }
            $sPath = trim($this->label($aSource['file'] ?? '', 600), '/');
            if ($sPath !== '' && (!preg_match('/\.(geojson|json|zip)$/iD', $sPath) || preg_match('~(?:^|/)\.\.?(/|$)|[[:cntrl:]\\\\:]~', $sPath))) {
                throw new \InvalidArgumentException('invalid_transit_config');
            }
            $sDataUrl = $this->link($aSource['dataUrl'] ?? '');
            $sFormat = $aSource['format'] ?? 'geojson';
            $sAuth = $aSource['auth'] ?? 'none';
            if (!in_array($sFormat, ['geojson', 'gtfs'], true) || !in_array($sAuth, ['none', 'bearer', 'x-api-key'], true)
                || ($sPath !== '' && $sDataUrl !== '') || (($aSource['fileEnabled'] ?? false) === true && $sPath === '' && $sDataUrl === '')) {
                throw new \InvalidArgumentException('invalid_transit_config');
            }
            $sCredit = $this->label($aSource['credit'] ?? '');
            if (($sPath !== '' || $sDataUrl !== '') && $sCredit === '') {
                throw new \InvalidArgumentException('transit_credit_required');
            }
            $sToken = $this->label($aKeys[$sId] ?? '', 1000);
            if ($sToken !== '' && ($sDataUrl === '' || $sAuth === 'none' || preg_match('/[[:cntrl:]]/', $sToken))) {
                throw new \InvalidArgumentException('invalid_transit_config');
            }
            if ($sToken !== '') {
                $aCredentials[$sId] = ['url' => $sDataUrl, 'auth' => $sAuth, 'token' => $sToken];
            }
            $bKey = $sToken !== '' || (empty($aSource['clearKey']) && !empty($aOld[$sId]['hasKey'])
                && $sDataUrl === $aOld[$sId]['dataUrl'] && $sAuth === $aOld[$sId]['auth']);
            $aSaved[$sId] = [
                'osm' => ($aSource['osm'] ?? false) === true, 'fileEnabled' => ($aSource['fileEnabled'] ?? false) === true,
                'file' => $sPath, 'credit' => $sCredit, 'dataUrl' => $sDataUrl, 'format' => $sFormat,
                'auth' => $sAuth, 'hasKey' => $bKey,
            ];
        }
        $aModes = is_array($aInput['modes'] ?? null) ? array_values(array_intersect(self::MODES, array_filter($aInput['modes'], 'is_string'))) : self::MODES;
        $sRouteStyle = $aInput['routeStyle'] ?? 'colored';
        $aPreferences = [
            'modes' => $aModes, 'modeVersion' => 1, 'visible' => ($aInput['visible'] ?? false) === true, 'custom' => array_values($aRegions), 'sources' => $aSaved,
            'routeStyle' => in_array($sRouteStyle, ['colored', 'single', 'hidden'], true) ? $sRouteStyle : 'colored',
        ];
        $sEncoded = json_encode($aPreferences, JSON_THROW_ON_ERROR);
        if (strlen($sEncoded) > 60000) {
            throw new \InvalidArgumentException('invalid_transit_config');
        }
        $sUid = $this->uid();
        foreach ($aCredentials as $sId => $aCredential) {
            $this->oCredentials->store($sUid, Application::APP_ID.'.transit.'.$sId, $aCredential);
        }
        foreach ($aOld as $sId => $aOldSource) {
            if (!empty($aOldSource['hasKey']) && empty($aSaved[$sId]['hasKey'])) {
                $this->oCredentials->delete($sUid, Application::APP_ID.'.transit.'.$sId);
            }
        }
        $this->oConfig->setUserValue($sUid, Application::APP_ID, 'transit', $sEncoded);
        return ['catalog' => array_values($aCatalog), 'preferences' => $aPreferences];
    }

    //** -------------------------------------------------------------------
    /** Ověří formát nahraného souboru a bez přepisování jej uloží do Souborů účtu. */
    public function importFeed(string $pTemp, string $sOriginalName): array {
        $sExtension = strtolower(pathinfo($sOriginalName, PATHINFO_EXTENSION));
        $sFormat = $sExtension === 'zip' ? 'gtfs' : 'geojson';
        if (!in_array($sExtension, ['zip', 'geojson', 'json'], true)) {
            throw new \InvalidArgumentException('transit_invalid_feed');
        }
        $nSize = filesize($pTemp);
        if ($nSize === false || $nSize === 0 || $nSize > ($sFormat === 'gtfs' ? self::MAX_GTFS_BYTES : self::MAX_BYTES)) {
            throw new \InvalidArgumentException('transit_size');
        }
        if ($sFormat === 'gtfs') {
            $oZip = new \ZipArchive();
            if ($oZip->open($pTemp, \ZipArchive::RDONLY) !== true) {
                throw new \InvalidArgumentException('transit_invalid_feed');
            }
            try {
                if ($oZip->statName('stops.txt') === false) {
                    throw new \InvalidArgumentException('transit_invalid_feed');
                }
            } finally {
                $oZip->close();
            }
        } else {
            $aData = json_decode((string)file_get_contents($pTemp), true, 24);
            if (($aData['type'] ?? '') !== 'FeatureCollection' || !is_array($aData['features'] ?? null)) {
                throw new \InvalidArgumentException('transit_invalid_feed');
            }
        }
        $oHome = $this->oFiles->getUserFolder($this->uid());
        try {
            $oFolder = $oHome->get(self::IMPORT_FOLDER);
        } catch (NotFoundException) {
            try {
                $oFolder = $oHome->newFolder(self::IMPORT_FOLDER);
            } catch (\Throwable $oError) {
                if (!$oHome->nodeExists(self::IMPORT_FOLDER)) {
                    throw $oError;
                }
                $oFolder = $oHome->get(self::IMPORT_FOLDER);
            }
        }
        if (!$oFolder instanceof Folder) {
            throw new \RuntimeException();
        }
        $sBase = preg_replace('/[^a-zA-Z0-9_-]+/', '-', pathinfo($sOriginalName, PATHINFO_FILENAME));
        $sName = (trim(substr($sBase, 0, 60), '-') ?: 'transit').'-'.bin2hex(random_bytes(6)).'.'.$sExtension;
        $xInput = fopen($pTemp, 'rb');
        if (!is_resource($xInput)) {
            throw new \RuntimeException();
        }
        try {
            $oFolder->newFile($sName, $xInput);
        } finally {
            if (is_resource($xInput)) {
                fclose($xInput);
            }
        }
        return ['file' => self::IMPORT_FOLDER.'/'.$sName, 'format' => $sFormat];
    }

    //** -------------------------------------------------------------------
    /** Vrátí průnik obou oblastí, případně null při oddělených výřezech. */
    private function intersect(array $aFirst, array $aSecond): ?array {
        $aOverlap = [max($aFirst[0], $aSecond[0]), max($aFirst[1], $aSecond[1]), min($aFirst[2], $aSecond[2]), min($aFirst[3], $aSecond[3])];
        return $aOverlap[0] < $aOverlap[2] && $aOverlap[1] < $aOverlap[3] ? $aOverlap : null;
    }

    //** -------------------------------------------------------------------
    /** Zkombinuje povolené zdroje v zobrazené oblasti; zachová použitelné výsledky při částečném výpadku. */
    public function viewport(string $sBounds, string $sLayer = 'all', bool $bRetry = false): array {
        if (!in_array($sLayer, ['all', 'feeds', 'osm'], true)) {
            throw new \InvalidArgumentException('invalid_transit_layer');
        }
        if (strlen($sBounds) > 85) {
            throw new \InvalidArgumentException('invalid_transit_bounds');
        }
        $aBounds = $this->bounds(explode(',', $sBounds));
        if ($aBounds[2] - $aBounds[0] > 0.30 || $aBounds[3] - $aBounds[1] > 0.45) {
            throw new \InvalidArgumentException('invalid_transit_bounds');
        }
        $aSettings = $this->settings();
        $aPrefs = $aSettings['preferences'];
        $aOsmBounds = [];
        $aLayers = [];
        $aFailed = [];
        $aIssues = [];
        $aProgress = [];
        $nExtraSources = 0;
        foreach (array_merge($aSettings['catalog'], $aPrefs['custom']) as $aRegion) {
            $aSource = $aPrefs['sources'][$aRegion['id']] ?? [];
            $aOverlap = $this->intersect($aRegion['bounds'], $aBounds);
            if ($aOverlap === null) {
                continue;
            }
            if ($sLayer !== 'feeds' && !empty($aSource['osm'])) {
                $aOsmBounds[] = $aOverlap;
            }
            if ($sLayer !== 'osm' && !empty($aSource['fileEnabled'])) {
                $bNational = isset($aRegion['stopMode']) && $aSource['dataUrl'] === $aRegion['dataUrl']
                    && $aSource['auth'] === 'none' && $aSource['format'] === 'gtfs';
                if (!$bNational && ++$nExtraSources > 3) {
                    $aFailed[] = $aRegion['name'];
                    $aIssues[] = ['source' => $aRegion['name'], 'code' => 'transit_limit'];
                    continue;
                }
                try {
                    $aPrepared = $this->externalFeatures($aRegion, $aSource, $aOverlap);
                    if ($aPrepared['features'] !== null) {
                        $aLayers[] = [
                            'features' => $aPrepared['features'], 'stale' => $aPrepared['stale'],
                            'credit' => $aSource['credit'], 'url' => $bNational ? $aRegion['url'] : '',
                        ];
                    }
                    if ($aPrepared['progress'] !== null) {
                        $aProgress[] = $aPrepared['progress'] + ['source' => $aRegion['name']];
                    }
                    if ($aPrepared['issue'] !== null) {
                        $aFailed[] = $aRegion['name'];
                        $aIssues[] = $aPrepared['issue'] + ['source' => $aRegion['name'], 'stale' => $aPrepared['stale']];
                    }
                } catch (\Throwable $oError) {
                    $aFailed[] = $aRegion['name'];
                    $aIssues[] = $this->feedIssue($oError) + ['source' => $aRegion['name']];
                }
            }
        }
        if ($aOsmBounds) {
            try {
                $aOsm = $this->osmFeatures($aOsmBounds, $bRetry);
            } catch (\Throwable) {
                $aOsm = ['available' => false, 'issue' => ['source' => 'OpenStreetMap', 'code' => 'transit_connection', 'status' => 0]];
            }
            if ($aOsm['available']) {
                $aLayers[] = [
                    'features' => $aOsm['features'], 'stale' => $aOsm['stale'],
                    'credit' => '© OpenStreetMap contributors', 'url' => 'https://www.openstreetmap.org/copyright',
                ];
            }
            if ($aOsm['issue'] !== null) {
                $aFailed[] = 'OpenStreetMap';
                $aIssues[] = $aOsm['issue'];
            }
        }
        return ['layers' => $aLayers, 'failed' => $aFailed, 'issues' => $aIssues, 'progress' => $aProgress];
    }

    //** -------------------------------------------------------------------
    /** Načte čerstvý výřez nebo vrátí starší kopii společně s příčinou neúspěšné obnovy. */
    private function osmFeatures(array $aAllowed, bool $bRetry): array {
        $sBox = implode(',', [min(array_column($aAllowed, 0)), min(array_column($aAllowed, 1)),
            max(array_column($aAllowed, 2)), max(array_column($aAllowed, 3))]);
        $oStore = $this->oCache->createDistributed(Application::APP_ID.':transit');
        // Samostatný klíč udržuje starší výřezy dostupné i po vypršení běžné platnosti.
        $sPreviousKey = hash('sha256', $sBox);
        $sKey = 'osm-v2-'.$sPreviousKey;
        $aEntry = $oStore->get($sKey);
        $aLegacy = $oStore->get($sPreviousKey);
        if (!is_array($aEntry) && is_array($aLegacy)) {
            $aEntry = ['features' => $aLegacy, 'until' => 0];
        }
        $bStale = !is_array($aEntry) || $aEntry['until'] <= time();
        $aIssue = null;
        if ($bStale) {
            $sFailureKey = 'osm-failure-'.$sPreviousKey;
            $aPreviousFailure = $oStore->get($sFailureKey);
            if ($oStore->get('osm-provider-rate-limited')) {
                $aIssue = ['code' => 'transit_osm_rate_limit', 'status' => 429];
            } elseif (is_array($aPreviousFailure) && (!$bRetry || $aPreviousFailure['at'] > time() - 10)) {
                $aIssue = $aPreviousFailure['issue'] + ['cached' => true];
            } else {
                try {
                    $aEntry = $this->refreshOsm($sBox, $sKey);
                    $oStore->remove($sFailureKey);
                    $bStale = false;
                } catch (\Throwable $oError) {
                    $sCode = $oError->getMessage();
                    $aIssue = [
                        'code' => in_array($sCode, ['transit_osm_http', 'transit_osm_incomplete', 'transit_osm_rate_limit'], true) ? $sCode : 'transit_connection',
                        'status' => (int)$oError->getCode(),
                    ];
                    $oStore->set($sFailureKey, ['at' => time(), 'issue' => $aIssue], 60);
                }
            }
        }
        $aFeatures = array_filter($aEntry['features'] ?? [], function (array $aFeature) use ($aAllowed): bool {
            foreach ($aAllowed as $aArea) {
                if ($this->touches($aFeature, $aArea)) {
                    return true;
                }
            }
            return false;
        });
        return [
            'features' => array_values($aFeatures), 'stale' => $bStale, 'available' => is_array($aEntry),
            'issue' => $aIssue === null ? null : $aIssue + ['source' => 'OpenStreetMap', 'stale' => (bool)$aFeatures],
        ];
    }

    //** -------------------------------------------------------------------
    /** Aktualizuje výřez OSM. Po zahlcení služby nechá nejprve doběhnout krátkou pauzu. */
    private function refreshOsm(string $sBox, string $sKey): array {
        $oStore = $this->oCache->createDistributed(Application::APP_ID.':transit');
        $sLock = Application::APP_ID.'/transit/'.$sKey;
        $this->oLocks->acquireLock($sLock, ILockingProvider::LOCK_EXCLUSIVE);
        try {
            $aExisting = $oStore->get($sKey);
            if (is_array($aExisting) && $aExisting['until'] > time()) {
                return $aExisting;
            }
            $sModes = implode('|', self::MODES);
            $sQuery = '[out:json][timeout:9][maxsize:33554432];'
                . '(nwr[public_transport=platform]["name"]('.$sBox.');nwr[highway=bus_stop]('.$sBox.');'
                . 'nwr[railway~"^(station|halt|tram_stop)$"]('.$sBox.');nwr[amenity=ferry_terminal]('.$sBox.'););out center 1400;'
                . 'rel[route~"^('.$sModes.')$"]('.$sBox.');out geom('.$sBox.') 240;';
            $oResponse = $this->oHttp->newClient()->post('https://overpass.private.coffee/api/interpreter', [
                'body' => http_build_query(['data' => $sQuery]), 'timeout' => 13, 'connect_timeout' => 5, 'read_timeout' => 6,
                'allow_redirects' => false, 'http_errors' => false, 'stream' => true,
                'headers' => ['Content-Type' => 'application/x-www-form-urlencoded', 'Accept' => 'application/json',
                    'User-Agent' => 'HaCeSOFT-Places-Navigation (+https://github.com/hacesoft/Places-and-Navigation)'],
            ]);
            $nStatus = $oResponse->getStatusCode();
            if ($nStatus !== 200) {
                if ($nStatus === 429) {
                    $oStore->set('osm-provider-rate-limited', true, 60);
                    throw new \RuntimeException('transit_osm_rate_limit', 429);
                }
                throw new \RuntimeException('transit_osm_http', $nStatus);
            }
            $aDecoded = json_decode($this->readStream($oResponse->getBody()), true, 128, JSON_THROW_ON_ERROR);
            if (!is_array($aDecoded['elements'] ?? null) || isset($aDecoded['remark'])) {
                throw new \RuntimeException('transit_osm_incomplete');
            }
            $aEntry = ['features' => $this->normalizeOsm($aDecoded['elements']), 'until' => time() + 43200];
            $oStore->set($sKey, $aEntry, self::FEED_FALLBACK_TTL);
            return $aEntry;
        } finally {
            $this->oLocks->releaseLock($sLock, ILockingProvider::LOCK_EXCLUSIVE);
        }
    }

    //** -------------------------------------------------------------------
    /** Přečte omezený počet bajtů a uzavře proud i při chybě. */
    private function readStream(mixed $xBody, int $nLimit = self::MAX_BYTES, ?\Closure $fnBytes = null): string {
        if (is_string($xBody)) {
            if (strlen($xBody) > $nLimit) {
                throw new \RuntimeException('transit_size');
            }
            $fnBytes?->__invoke(strlen($xBody));
            return $xBody;
        }
        if (!is_resource($xBody)) {
            throw new \RuntimeException('transit_read');
        }
        try {
            $sContent = '';
            $nDeadline = microtime(true) + ($nLimit > self::MAX_GTFS_BYTES ? 90 : 32);
            while (!feof($xBody)) {
                $sChunk = @fread($xBody, 65536);
                if ($sChunk === false || ($sChunk === '' && !feof($xBody)) || microtime(true) > $nDeadline) {
                    throw new \RuntimeException('transit_read');
                }
                $sContent .= $sChunk;
                if (strlen($sContent) > $nLimit) {
                    throw new \RuntimeException('transit_size');
                }
                $fnBytes?->__invoke(strlen($sContent));
            }
            return $sContent;
        } finally {
            fclose($xBody);
        }
    }

    //** -------------------------------------------------------------------
    /** Převede odpověď OSM na linie spojů a body zastávek se základními popisky. */
    private function normalizeOsm(array $aElements): array {
        $aFeatures = [];
        foreach ($aElements as $aItem) {
            $aTags = $aItem['tags'] ?? [];
            $aProps = ['name' => $aTags['name'] ?? '', 'ref' => $aTags['ref'] ?? '', 'mode' => ''];
            if (isset($aTags['route'])) {
                $aProps['mode'] = $aTags['route'];
                $aProps['color'] = $this->routeColor($aTags['colour'] ?? '');
                foreach ($aItem['members'] ?? [] as $aMember) {
                    if ($aMember['type'] !== 'way' || preg_match('/^(platform|stop)/', $aMember['role'] ?? '')) {
                        continue;
                    }
                    $aLine = [];
                    foreach (array_merge($aMember['geometry'] ?? [], [null]) as $aPoint) {
                        if (isset($aPoint['lon'], $aPoint['lat'])) {
                            $aLine[] = [$aPoint['lon'], $aPoint['lat']];
                        } else {
                            if (count($aLine) > 1 && count($aFeatures) < 2800) {
                                $aFeatures[] = ['geometry' => ['type' => 'LineString', 'coordinates' => $aLine], 'properties' => $aProps];
                            }
                            $aLine = [];
                        }
                    }
                }
            } else {
                $aPoint = $aItem['center'] ?? $aItem;
                if (!isset($aPoint['lat'], $aPoint['lon'])) {
                    continue;
                }
                $aProps['mode'] = match (true) {
                    ($aTags['station'] ?? '') === 'subway', ($aTags['subway'] ?? '') === 'yes' => 'subway',
                    ($aTags['tram'] ?? '') === 'yes', ($aTags['railway'] ?? '') === 'tram_stop' => 'tram',
                    ($aTags['trolleybus'] ?? '') === 'yes' => 'trolleybus',
                    ($aTags['amenity'] ?? '') === 'ferry_terminal', ($aTags['ferry'] ?? '') === 'yes' => 'ferry',
                    isset($aTags['railway']), ($aTags['train'] ?? '') === 'yes' => 'train',
                    isset($aTags['highway']), ($aTags['bus'] ?? '') === 'yes' => 'bus',
                    default => '',
                };
                $aFeatures[] = ['geometry' => ['type' => 'Point', 'coordinates' => [$aPoint['lon'], $aPoint['lat']]], 'properties' => $aProps];
            }
        }
        return $aFeatures;
    }

    //** -------------------------------------------------------------------
    /**
     * Vrátí průběh všech zapnutých souborových zdrojů účtu mimo závislost na výřezu mapy.
     * @return array Seznam stavů včetně čekajících, připravených a chybných zdrojů.
     */
    public function preparation(): array {
        $aSettings = $this->settings();
        $aPreferences = $aSettings['preferences'];
        $aStatus = [];
        foreach (array_merge($aSettings['catalog'], $aPreferences['custom']) as $aRegion) {
            $sId = $aRegion['id'];
            $aSource = $aPreferences['sources'][$sId] ?? [];
            if (empty($aSource['fileEnabled'])) {
                continue;
            }
            $aEntry = ['id' => $sId, 'source' => $aRegion['name']];
            try {
                $aPrepared = $this->externalFeatures($aRegion, $aSource, null);
                if ($aPrepared['progress'] !== null) {
                    $aEntry += $aPrepared['progress'];
                } elseif ($aPrepared['issue'] !== null) {
                    $aEntry += ['stage' => 'failed', 'issue' => $aPrepared['issue'], 'stale' => $aPrepared['stale']];
                } else {
                    $aEntry['stage'] = 'ready';
                }
            } catch (\Throwable $oError) {
                $aEntry += ['stage' => 'failed', 'issue' => $this->feedIssue($oError)];
            }
            $aStatus[] = $aEntry;
        }
        return $aStatus;
    }

    //** -------------------------------------------------------------------
    /**
     * Naplánuje zdroj a vrátí jeho stav. Dlaždice čte jen při požadavku na výřez.
     * @param array $aRegion Oblast z katalogu nebo z nastavení účtu.
     * @param array $aSource Předvolby zdroje, jeho formát a umístění.
     * @param array|null $aBounds Výřez nebo null pro přehled stavu.
     * @return array Dlaždice, stav přípravy a případná chyba.
     */
    private function externalFeatures(array $aRegion, array $aSource, ?array $aBounds): array {
        $sId = $aRegion['id'];
        $sUrl = $aSource['dataUrl'];
        $bOfficial = $aSource['format'] === 'gtfs' && $aSource['auth'] === 'none'
            && ($this->catalog()[$sId]['dataUrl'] ?? null) === $sUrl;
        $sUid = $this->uid();
        $mJob = $bOfficial ? $sId : ['uid' => $sUid, 'region' => $sId];
        if ($bOfficial) {
            [$sIndex, $sRevision] = [$sId, $sUrl];
        } elseif ($sUrl !== '') {
            [$sIndex, $sRevision] = $this->remoteFeedIdentity($sUid, $aRegion, $aSource);
        } else {
            $oFile = $this->localFeedFile($sUid, $aSource);
            [$sIndex, $sRevision] = $this->localFeedIdentity($sUid, $aRegion, $oFile, $aSource['format']);
        }

        $bCurrent = false;
        $aPrepared = $this->preparedFeatures($sIndex, $sRevision, $aBounds, $bCurrent);
        if ($sUrl !== '') {
            $this->scheduleFeed(RefreshTransitFeed::class, $mJob);
        }
        if (!$bCurrent && ($aPrepared['progress']['stage'] ?? null) === 'queued') {
            $this->scheduleFeed(PrepareLocalTransitFeed::class, $mJob);
        }
        return $aPrepared;
    }

    //** -------------------------------------------------------------------
    /** Zachová pouze jednu úlohu pro stejný zdroj. */
    private function scheduleFeed(string $sClass, array|string $mArgument): void {
        if (!$this->oJobs->has($sClass, $mArgument)) {
            $this->oJobs->add($sClass, $mArgument);
        }
    }

    //** -------------------------------------------------------------------
    /** Vrátí aktuální či starší dlaždice a stav přípravy správné revize zdroje. */
    private function preparedFeatures(string $sIndex, string $sRevision, ?array $aBounds, ?bool &$bCurrent = null): array {
        try {
            if ($aBounds === null) {
                $aManifest = $this->oFeedIndex->manifest($sIndex, $sRevision);
                $bCurrent = ($aManifest['version'] ?? 0) === TransitFeedIndex::FORMAT_VERSION;
                $aFeatures = $aManifest === null ? null : [];
            } else {
                $aFeatures = $this->oFeedIndex->features($sIndex, $sRevision, $aBounds, $this->touches(...), $bCurrent);
            }
        } catch (\Throwable) {
            $aFeatures = null;
            $bCurrent = false;
        }
        $oStore = $this->oCache->createDistributed(Application::APP_ID.':transit');
        $aProgress = $oStore->get($this->progressKey($sIndex, $sRevision));
        $aFailure = $oStore->get('index-error-'.$sIndex);
        $aIssue = !is_array($aProgress) && ($aFailure['revision'] ?? null) === $sRevision ? $aFailure['issue'] : null;
        if (!$bCurrent && $aIssue === null && !is_array($aProgress)) {
            $aProgress = ['stage' => 'queued'];
        }
        return [
            'features' => $aFeatures, 'stale' => $aIssue !== null && $aFeatures !== null,
            'issue' => $aIssue, 'progress' => is_array($aProgress) ? $aProgress : null,
        ];
    }

    //** -------------------------------------------------------------------
    /** Udržuje stav pro konkrétní index a revizi, včetně účtu u soukromých zdrojů. */
    private function progressKey(string $sIndex, string $sRevision): string {
        return 'index-progress-'.hash('sha256', $sIndex.'|'.$sRevision);
    }

    //** -------------------------------------------------------------------
    /** Sdílí průběh mezi cronem a webem; během rychlých dávek zapisuje nejvýše jednou za sekundu. */
    private function feedProgress(string $sIndex, string $sRevision): \Closure {
        $oStore = $this->oCache->createDistributed(Application::APP_ID.':transit');
        $sKey = $this->progressKey($sIndex, $sRevision);
        $sLastStage = '';
        $nLastWrite = 0.0;
        return static function (?string $sStage = null, int $nDone = 0, int $nTotal = 0) use ($oStore, $sKey, &$sLastStage, &$nLastWrite): void {
            if ($sStage === null) {
                if ($sLastStage !== '') {
                    $oStore->remove($sKey);
                }
                return;
            }
            $nNow = microtime(true);
            if ($sStage === $sLastStage && $nNow - $nLastWrite < 1 && ($nTotal === 0 || ($nDone > 0 && $nDone !== $nTotal))) {
                return;
            }
            $aState = ['stage' => $sStage];
            if ($nTotal > 0) {
                $aState['percent'] = (int)floor(100 * min($nDone, $nTotal) / $nTotal);
            }
            $oStore->set($sKey, $aState, 300);
            $sLastStage = $sStage;
            $nLastWrite = $nNow;
        };
    }

    //** -------------------------------------------------------------------
    /** Oddělí cache účetních zdrojů a změní revizi po úpravě adresy, oprávnění nebo výřezu. */
    private function remoteFeedIdentity(string $sUid, array $aRegion, array $aSource): array {
        $sUrl = $aSource['dataUrl'];
        $bPublic = $aSource['auth'] === 'none' && ($this->catalog()[$aRegion['id']]['dataUrl'] ?? null) === $sUrl;
        if (!$bPublic && $this->oConfig->getSystemValueBool('allow_local_remote_servers', false)) {
            throw new \RuntimeException('transit_local_policy');
        }
        $aHeaders = ['Accept' => '*/*'];
        if ($aSource['auth'] !== 'none') {
            $aKey = $this->oCredentials->retrieve($sUid, Application::APP_ID.'.transit.'.$aRegion['id']);
            if (empty($aSource['hasKey']) || !is_array($aKey) || $aKey['url'] !== $sUrl || $aKey['auth'] !== $aSource['auth']) {
                throw new \RuntimeException('transit_key');
            }
            if ($aSource['auth'] === 'bearer') {
                $aHeaders['Authorization'] = 'Bearer '.$aKey['token'];
            } else {
                $aHeaders['X-API-Key'] = $aKey['token'];
            }
        }
        return [
            'remote-'.substr(hash('sha256', $sUid.'|'.$aRegion['id']), 0, 40),
            'remote:'.hash('sha256', json_encode([$sUrl, $aSource['format'], $aRegion['bounds'], $aHeaders], JSON_THROW_ON_ERROR)),
            $aHeaders,
        ];
    }

    //** -------------------------------------------------------------------
    /** Ověří, že zdroj je v Souborech účtu stále dostupný a odpovídá limitu formátu. */
    private function localFeedFile(string $sUid, array $aSource): File {
        try {
            $oFile = $this->oFiles->getUserFolder($sUid)->get($aSource['file']);
        } catch (NotFoundException) {
            throw new \RuntimeException('transit_missing_file');
        }
        if (!$oFile instanceof File) {
            throw new \RuntimeException('transit_missing_file');
        }
        if ($oFile->getSize() > ($aSource['format'] === 'gtfs' ? self::MAX_GTFS_BYTES : self::MAX_BYTES)) {
            throw new \RuntimeException('transit_size');
        }
        return $oFile;
    }

    //** -------------------------------------------------------------------
    /** Zachová existující index GTFS a odliší vlastní GeoJSON. */
    private function localFeedIdentity(string $sUid, array $aRegion, File $oFile, string $sFormat): array {
        $sType = $sFormat === 'gtfs' ? '' : '|'.$sFormat;
        return [
            'local-'.substr(hash('sha256', $sUid.'|'.$aRegion['id']), 0, 40),
            'file:'.hash('sha256', $oFile->getId().'|'.$oFile->getETag().'|'.implode(',', $aRegion['bounds']).$sType),
        ];
    }

    //** -------------------------------------------------------------------
    /** Vydá podporované body a úseky GeoJSON, očištěné před zápisem do indexu. */
    private function geoJsonFeatures(string $sData, array $aBounds): \Generator {
        $aData = json_decode($sData, true, 24);
        if (($aData['type'] ?? '') !== 'FeatureCollection' || !is_array($aData['features'] ?? null)) {
            throw new \RuntimeException('transit_invalid_feed');
        }
        foreach ($aData['features'] as $aFeature) {
            if (!is_array($aFeature) || !$this->touches($aFeature, $aBounds)) {
                continue;
            }
            $aGeometry = $aFeature['geometry'];
            $aProps = $aFeature['properties'] ?? [];
            $sMode = $aProps['mode'] ?? '';
            $aSafe = [
                'name' => is_string($aProps['name'] ?? null) ? mb_strcut($aProps['name'], 0, 180) : '',
                'ref' => is_string($aProps['ref'] ?? null) ? mb_strcut($aProps['ref'], 0, 100) : '',
                'mode' => in_array($sMode, self::MODES, true) ? $sMode : '',
                'color' => $this->routeColor($aProps['color'] ?? ''),
            ];
            if ($aGeometry['type'] === 'Point') {
                yield ['geometry' => $aGeometry, 'properties' => $aSafe];
                continue;
            }
            $aLines = $aGeometry['type'] === 'LineString' ? [$aGeometry['coordinates']] : $aGeometry['coordinates'];
            foreach ($aLines as $aLine) {
                if (count($aLine) > 1) {
                    yield ['geometry' => ['type' => 'LineString', 'coordinates' => $aLine], 'properties' => $aSafe];
                }
            }
        }
    }

    //** -------------------------------------------------------------------
    /** Připraví aktuálně povolený zdroj účtu a nahradí index až po úspěšném zápisu. */
    public function prepareAccountFeed(string $sUid, string $sId, bool $bRemoteOnly = false): void {
        $aSettings = $this->settingsFor($sUid);
        $aSource = $aSettings['preferences']['sources'][$sId] ?? [];
        $aRegions = array_column(array_merge($aSettings['catalog'], $aSettings['preferences']['custom']), null, 'id');
        if (empty($aSource['fileEnabled']) || !isset($aRegions[$sId])) {
            return;
        }
        $aRegion = $aRegions[$sId];
        $sFormat = $aSource['format'];
        $sUrl = $aSource['dataUrl'];
        if ($bRemoteOnly && $sUrl === '') {
            return;
        }
        if ($sUrl !== '' && $sFormat === 'gtfs' && $aSource['auth'] === 'none'
            && ($this->catalog()[$sId]['dataUrl'] ?? null) === $sUrl) {
            return;
        }

        $nLimit = $sFormat === 'gtfs' ? self::MAX_GTFS_BYTES : self::MAX_BYTES;
        if ($sUrl !== '') {
            [$sIndex, $sRevision, $aHeaders] = $this->remoteFeedIdentity($sUid, $aRegion, $aSource);
        } else {
            $oFile = $this->localFeedFile($sUid, $aSource);
            [$sIndex, $sRevision] = $this->localFeedIdentity($sUid, $aRegion, $oFile, $sFormat);
        }
        $sLock = Application::APP_ID.'/transit/index/'.$sIndex;
        $this->oLocks->acquireLock($sLock, ILockingProvider::LOCK_EXCLUSIVE);
        $fnProgress = $this->feedProgress($sIndex, $sRevision);
        try {
            $aManifest = $this->oFeedIndex->manifest($sIndex, $sRevision);
            $bCurrent = ($aManifest['version'] ?? 0) === TransitFeedIndex::FORMAT_VERSION;
            $aCheck = $sUrl !== '' && $bCurrent ? $this->feedCheck($sIndex, $sRevision, false) : [];
            if ($bCurrent && ($sUrl === '' || ($aCheck['checked'] ?? 0) > time() - self::FEED_TTL)) {
                return;
            }

            $aValidators = [];
            if ($sUrl !== '') {
                $sData = $this->downloadFeed($sUrl, $aHeaders + ($aCheck['headers'] ?? []), $nLimit, $aValidators, $fnProgress);
            } else {
                $nSize = $oFile->getSize();
                $fnProgress('reading', 0, $nSize);
                $sData = $this->readStream($oFile->fopen('r'), $nLimit, static fn(int $nBytes) => $fnProgress('reading', $nBytes, $nSize));
            }
            if ($sData !== null) {
                $fnFeatures = $sFormat === 'geojson' ? fn(): \Generator => $this->geoJsonFeatures($sData, $aRegion['bounds']) : null;
                $this->oFeedIndex->build($sIndex, $sRevision, $sData, $aRegion['bounds'], null, $fnFeatures, $fnProgress);
            } elseif (!$bCurrent) {
                throw new \RuntimeException('transit_http', 304);
            }
            if ($sUrl !== '') {
                $this->storeFeedValidators($sIndex, $sRevision, $sData === null ? $aValidators + ($aCheck['headers'] ?? []) : $aValidators);
            }
            $this->recordFeedIssue($sIndex, $sRevision);
        } catch (\Throwable $oError) {
            $this->recordFeedIssue($sIndex, $sRevision, $oError);
            throw $oError;
        } finally {
            $fnProgress();
            $this->oLocks->releaseLock($sLock, ILockingProvider::LOCK_EXCLUSIVE);
        }
    }

    //** -------------------------------------------------------------------
    /** Zapamatuje bezpečnou příčinu neúspěšné přípravy pouze pro stejnou revizi. */
    private function recordFeedIssue(string $sIndex, string $sRevision, ?\Throwable $oError = null): void {
        $oStore = $this->oCache->createDistributed(Application::APP_ID.':transit');
        $sKey = 'index-error-'.$sIndex;
        if ($oError === null) {
            $oStore->remove($sKey);
            return;
        }
        $oStore->set($sKey, [
            'revision' => $sRevision, 'issue' => $this->feedIssue($oError),
        ], self::FEED_TTL + 3600);
    }

    //** -------------------------------------------------------------------
    /**
     * Přeloží výjimku na bezpečný veřejný kód pro mapu a stavový přehled.
     * @param \Throwable $oError Původní výjimka přípravy.
     * @return array Kód a případný stav HTTP.
     */
    private function feedIssue(\Throwable $oError): array {
        $sCode = $oError->getMessage();
        if ($sCode === 'transit_index_size') {
            $sCode = 'transit_size';
        }
        return ['code' => in_array($sCode, [
            'transit_local_policy', 'transit_http', 'transit_size', 'transit_invalid_feed',
            'transit_missing_file', 'transit_key', 'transit_downloading', 'transit_connection',
        ], true) ? $sCode : 'transit_read', 'status' => (int)$oError->getCode()];
    }

    //** -------------------------------------------------------------------
    /** Pravidelná úloha stáhne změny veřejného zdroje a připraví novou místní generaci. */
    public function refreshOfficialFeed(string $sId): void {
        $aRegion = $this->catalog()[$sId] ?? [];
        if (empty($aRegion['dataUrl'])) {
            return;
        }
        $sStopMode = $aRegion['stopMode'] ?? null;
        $sUrl = $aRegion['dataUrl'];
        $sLock = Application::APP_ID.'/transit/index/'.$sId;
        $this->oLocks->acquireLock($sLock, ILockingProvider::LOCK_EXCLUSIVE);
        $fnProgress = $this->feedProgress($sId, $sUrl);
        try {
            $nLimit = $sStopMode === null ? self::MAX_GTFS_BYTES : self::MAX_NATIONAL_GTFS_BYTES;
            $aManifest = $this->oFeedIndex->manifest($sId, $sUrl);
            $bIndexed = ($aManifest['version'] ?? 0) === TransitFeedIndex::FORMAT_VERSION;
            $oDownloadError = null;
            $aNewValidators = null;
            $sZip = $this->remoteFile($sId, $sUrl, $nLimit, $bIndexed, $oDownloadError, $aNewValidators, $fnProgress);
            if ($sZip !== null) {
                $this->oFeedIndex->build($sId, $sUrl, $sZip, $aRegion['bounds'], $sStopMode, null, $fnProgress);
                if ($aNewValidators !== null && $this->storeOfficialFeed($sId.'.zip', $sZip)) {
                    $this->storeFeedValidators($sId.'.zip', $sUrl, $aNewValidators);
                }
            }
            $this->recordFeedIssue($sId, $sUrl, $oDownloadError);
        } catch (\Throwable $oError) {
            $this->recordFeedIssue($sId, $sUrl, $oError);
            throw $oError;
        } finally {
            $fnProgress();
            $this->oLocks->releaseLock($sLock, ILockingProvider::LOCK_EXCLUSIVE);
        }
    }

    //** -------------------------------------------------------------------
    /** Stáhne a případně obnoví sdílený ZIP z přednastaveného veřejného zdroje. */
    private function remoteFile(string $sId, string $sUrl, int $nLimit, bool $bIndexed, ?\Throwable &$oDownloadError, ?array &$aNewValidators, \Closure $fnProgress): ?string {
        $aHeaders = ['Accept' => '*/*'];
        $sCacheKey = 'feed-v2-'.hash('sha256', '|'.$sUrl.'|gtfs|');
        $sCacheName = $sId.'.zip';
        $oStore = $this->oCache->createDistributed(Application::APP_ID.':transit');
        $sCached = $this->cachedOfficialFeed($sCacheName, self::FEED_TTL, $nLimit);
        if (is_string($sCached)) {
            return $sCached;
        }
        $sLock = Application::APP_ID.'/transit/'.$sCacheKey;
        $sCooldown = 'failure-'.$sCacheKey;
        if ($oStore->get($sCooldown)) {
            $sCached = $this->cachedOfficialFeed($sCacheName, self::FEED_FALLBACK_TTL, $nLimit);
            if ($sCached !== null) {
                return $sCached;
            }
        }
        try {
            $this->oLocks->acquireLock($sLock, ILockingProvider::LOCK_EXCLUSIVE);
        } catch (LockedException) {
            $sCached = $this->cachedOfficialFeed($sCacheName, self::FEED_FALLBACK_TTL, $nLimit);
            return $sCached ?? throw new \RuntimeException('transit_downloading');
        }
        try {
            $sCached = $this->cachedOfficialFeed($sCacheName, self::FEED_TTL, $nLimit);
            if (is_string($sCached)) {
                return $sCached;
            }
            try {
                $aValidators = $this->feedCheck($sCacheName, $sUrl, !$bIndexed)['headers'] ?? [];
                $aResponseValidators = [];
                $sContent = $this->downloadFeed($sUrl, $aHeaders + $aValidators, $nLimit, $aResponseValidators, $fnProgress, true);
                if ($sContent === null) {
                    if ($bIndexed) {
                        $this->storeFeedValidators($sCacheName, $sUrl, $aResponseValidators + $aValidators);
                        return null;
                    }
                    $sContent = $this->cachedOfficialFeed($sCacheName, PHP_INT_MAX, $nLimit);
                    if ($sContent !== null) {
                        $this->storeFeedValidators($sCacheName, $sUrl, $aResponseValidators + $aValidators);
                        return $sContent;
                    }
                    $sContent = $this->downloadFeed($sUrl, $aHeaders, $nLimit, $aResponseValidators, $fnProgress, true);
                    if ($sContent === null) {
                        throw new \RuntimeException('transit_http', 304);
                    }
                }
                TransitGtfs::validate($sContent);
            } catch (\RuntimeException $oError) {
                $sCached = $this->cachedOfficialFeed($sCacheName, self::FEED_FALLBACK_TTL, $nLimit);
                if ($sCached !== null) {
                    $oStore->set($sCooldown, true, 300);
                    $oDownloadError = $oError;
                    return $sCached;
                }
                throw $oError;
            }
            $aNewValidators = $aResponseValidators;
            return $sContent;
        } finally {
            $this->oLocks->releaseLock($sLock, ILockingProvider::LOCK_EXCLUSIVE);
        }
    }

    //** -------------------------------------------------------------------
    /** Stáhne pouze přímou adresu HTTPS pomocí klienta Nextcloudu. */
    private function downloadFeed(string $sUrl, array $aHeaders, int $nLimit, array &$aValidators, \Closure $fnProgress, bool $bOfficial = false): ?string {
        $fnProgress('download');
        $aOptions = [
            'timeout' => $nLimit > self::MAX_GTFS_BYTES ? 90 : 24, 'connect_timeout' => 8, 'read_timeout' => 10,
            'allow_redirects' => false, 'http_errors' => false, 'stream' => true, 'headers' => $aHeaders,
            'nextcloud' => ['allow_local_address' => false],
        ];
        try {
            $oClient = $this->oHttp->newClient();
            $oResponse = $oClient->get($sUrl, $aOptions);
            if ($bOfficial && parse_url($sUrl, PHP_URL_HOST) === 'data.gov.gr'
                && in_array($oResponse->getStatusCode(), [301, 302, 303, 307, 308], true)) {
                $sLocation = $oResponse->getHeader('Location');
                if (preg_match('~^https://min01rg96sablob01\.blob\.core\.windows\.net/new-opendata/resources/[0-9a-f-]{36}/(?:stasy|osy)_gtfs\.zip(?:\?[^[:cntrl:]#]*)?$~D', $sLocation)) {
                    $aOptions['headers'] = array_intersect_key($aHeaders, array_flip(['Accept', 'If-None-Match', 'If-Modified-Since']));
                    $oResponse = $oClient->get($sLocation, $aOptions);
                }
            }
        } catch (\Throwable) {
            // Adresa přesměrování může obsahovat dočasný podepsaný parametr; nezapisuje se do logu.
            throw new \RuntimeException('transit_connection');
        }
        $nStatus = $oResponse->getStatusCode();
        if (!in_array($nStatus, [200, 304], true)) {
            throw new \RuntimeException('transit_http', $nStatus);
        }
        $aValidators = array_filter([
            'If-None-Match' => $oResponse->getHeader('ETag'),
            'If-Modified-Since' => $oResponse->getHeader('Last-Modified'),
        ], static fn(string $sValue): bool => $sValue !== '' && strlen($sValue) < 400 && !preg_match('/[[:cntrl:]]/', $sValue));
        if ($nStatus === 304) {
            return null;
        }
        $sEncoding = strtolower($oResponse->getHeader('Content-Encoding'));
        $sLength = $oResponse->getHeader('Content-Length');
        $nTotal = in_array($sEncoding, ['', 'identity'], true) && preg_match('/^[0-9]+$/D', $sLength) ? (int)$sLength : 0;
        $fnProgress('download', 0, $nTotal);
        return $this->readStream($oResponse->getBody(), $nLimit, static fn(int $nBytes) => $fnProgress('download', $nBytes, $nTotal));
    }

    //** -------------------------------------------------------------------
    /** Přečte pouze ještě platnou kopii přednastaveného veřejného archivu. */
    private function cachedOfficialFeed(string $sName, int $nAge, int $nLimit): ?string {
        try {
            $oFolder = $this->oAppData->getFolder('transit-feeds');
            $oFile = $oFolder->getFile($sName);
            $nChecked = $oFolder->fileExists($sName.'.check.json') ? $oFolder->getFile($sName.'.check.json')->getMTime() : 0;
            if (max($oFile->getMTime(), $nChecked) >= time() - $nAge && $oFile->getSize() <= $nLimit) {
                return $oFile->getContent();
            }
        } catch (\Throwable) {
            // Cache může být prázdná, nepřístupná nebo se právě obnovovat.
        }
        return null;
    }

    //** -------------------------------------------------------------------
    /** Aktualizuje jedinou kopii veřejného ZIP pro každý přednastavený region. */
    private function storeOfficialFeed(string $sName, string $sData): bool {
        try {
            try {
                $oFolder = $this->oAppData->getFolder('transit-feeds');
            } catch (NotFoundException) {
                try {
                    $oFolder = $this->oAppData->newFolder('transit-feeds');
                } catch (\Throwable) {
                    $oFolder = $this->oAppData->getFolder('transit-feeds');
                }
            }
            if ($oFolder->fileExists($sName)) {
                $oFolder->getFile($sName)->putContent($sData);
            } else {
                $oFolder->newFile($sName, $sData);
            }
            return true;
        } catch (\Throwable) {
            // Při potížích s úložištěm zůstává čerstvý ZIP dostupný pro tento výřez.
            return false;
        }
    }

    //** -------------------------------------------------------------------
    /** Vrátí pouze známé HTTP validátory pro stejnou adresu archivovaného zdroje. */
    private function feedCheck(string $sName, string $sUrl, bool $bRequireArchive): array {
        try {
            $oFolder = $this->oAppData->getFolder('transit-feeds');
            if ($bRequireArchive && !$oFolder->fileExists($sName)) {
                return [];
            }
            $aCheck = json_decode($oFolder->getFile($sName.'.check.json')->getContent(), true);
            return ($aCheck['url'] ?? null) === $sUrl ? $aCheck : [];
        } catch (\Throwable) {
            return [];
        }
    }

    //** -------------------------------------------------------------------
    /** Uloží čas kontroly a validátory bez opětovného zápisu archivu při HTTP 304. */
    private function storeFeedValidators(string $sName, string $sUrl, array $aValidators): void {
        try {
            $oFolder = $this->oAppData->getFolder('transit-feeds');
            $sFile = $sName.'.check.json';
            $sContent = json_encode(['url' => $sUrl, 'headers' => $aValidators, 'checked' => time()], JSON_THROW_ON_ERROR);
            if ($oFolder->fileExists($sFile)) {
                $oFolder->getFile($sFile)->putContent($sContent);
            } else {
                $oFolder->newFile($sFile, $sContent);
            }
        } catch (\Throwable) {
            // Platný archiv lze použít i bez HTTP validátorů.
        }
    }

    //** -------------------------------------------------------------------
    /** Přijme pouze hexadecimální barvu vhodnou pro mapovou čáru. */
    private function routeColor(mixed $mColor): string {
        return is_string($mColor) && preg_match('/^#?[a-f0-9]{6}$/iD', $mColor) ? '#'.strtolower(ltrim($mColor, '#')) : '';
    }

    //** -------------------------------------------------------------------
    /** Ověří geometrii Point, LineString nebo MultiLineString a zda zasahuje výřez. */
    private function touches(array $aFeature, array $aBounds): bool {
        $aGeometry = $aFeature['geometry'] ?? [];
        $aCoordinates = $aGeometry['coordinates'] ?? null;
        if (!is_array($aCoordinates)) {
            return false;
        }
        $aLines = match ($aGeometry['type'] ?? '') {
            'Point' => [[$aCoordinates]], 'LineString' => [$aCoordinates], 'MultiLineString' => $aCoordinates,
            default => [],
        };
        $bTouches = false;
        foreach ($aLines as $aLine) {
            if (!is_array($aLine)) {
                return false;
            }
            $aPrev = null;
            foreach ($aLine as $aPoint) {
                if (!is_array($aPoint) || !is_numeric($aPoint[0] ?? null) || !is_numeric($aPoint[1] ?? null)
                    || abs((float)$aPoint[0]) > 180 || abs((float)$aPoint[1]) > 90) {
                    return false;
                }
                [$nLon, $nLat] = $aPoint;
                $aPrev ??= $aPoint;
                $bTouches = $bTouches || (max($aPrev[1], $nLat) >= $aBounds[0] && min($aPrev[1], $nLat) <= $aBounds[2]
                    && max($aPrev[0], $nLon) >= $aBounds[1] && min($aPrev[0], $nLon) <= $aBounds[3]);
                $aPrev = $aPoint;
            }
        }
        return $bTouches;
    }
}
