<?php
/* 2026-12-26 / 1.9.14: nezávislé nastavení hranic více zemí. */
/* 2026-12-25 / 1.9.12: nezávislé nastavení viditelnosti hranic krajů. */
/* 2026-12-25 / 1.9.10: osobní předvolba hranic krajů v mapě. */
/* 2026-12-16 / 1.8.13: mobilní orientace mapy podle pohybu. Předpony o objekt, h prvek, s text, n číslo, a pole, b příznak, fn funkce. */
/* 2026-12-15 / 1.8.10: předvolba zobrazení fotografií po otevření. Předpony h prvek, s text, a pole, n číslo, o objekt, b příznak, fn funkce. */
/* 2026-12-15 / 1.8.9: volitelný zoom, časové meze médií a práce s cache. Předpony h prvek, s text, a pole, n číslo, o objekt, b příznak, fn funkce. */
/* 2026-12-15 / 1.8.8: digitální přiblížení a měřítko. Předpony h prvek, s text, a pole, n číslo, o objekt, b příznak, fn funkce. */
/* 2026-12-14 / 1.8.3: karty, volba složky a Dashboard. Předpony s text, n číslo, a pole, o objekt, h prvek, b logická hodnota, fn funkce. */
/* 2026-12-10 / 1.7.1: uživatelské volby zobrazení poloh a dobrovolného záznamu při sdílení. */
/* 2026-12-06 / 1.1.15: validace společných předvoleb grafů. */
/* 2026-12-06 / 1.1.13: procentuální rozměry karty, oddělené klíče pro bezpečný převod.
 * 2026-12-06 / 1.1.7: rozměry a průhlednost karty GPS v uživatelské konfiguraci. Předpony s text, n číslo, a pole, o objekt, b bool. */

declare(strict_types=1);
namespace OCA\HcNavigation\Service;

use OCA\HcNavigation\AppInfo\Application;
use OCP\IConfig;
use OCP\IL10N;
use OCP\IUserSession;

class SettingsService {
    public const NAMESPACE = 'hc_navigation';
    public const BOUNDARY_COUNTRIES = ['cz', 'sk', 'at', 'de', 'nl', 'gr', 'hr', 'hu'];
    public function __construct(private IConfig $config, private IUserSession $userSession, private IL10N $l) {}
    private function uid(): string { return $this->userSession->getUser()?->getUID() ?? ''; }
    private const CARDS=['places','tracks','photos','people'];

    /** Zkontroluje seznam klíčů a vrátí pravdu pouze pro úplnou permutaci čtyř karet. Bez zápisu. */
    private function validOrder(array $aOrder): bool {
        return array_is_list($aOrder) && count($aOrder)===4 && count(array_filter($aOrder,'is_string'))===4
            && !array_diff(self::CARDS,$aOrder);
    }

    /** Bez vstupu načte pořadí karet účtu, při chybě vrátí výchozí hodnotu. */
    public function order(): array {
        $aOrder=explode(',',$this->config->getUserValue($this->uid(),Application::APP_ID,'card_order',''));
        return $this->validOrder($aOrder)?$aOrder:self::CARDS;
    }

    /** Uloží ověřené pořadí do předvoleb účtu a vrátí uložený seznam. */
    public function saveOrder(array $aOrder): array {
        if (!$this->validOrder($aOrder)) throw new \InvalidArgumentException();
        $this->config->setUserValue($this->uid(),Application::APP_ID,'card_order',implode(',',$aOrder));
        return $aOrder;
    }

    private function nullableNumber(string $key): ?float {
        $value = $this->config->getUserValue($this->uid(), Application::APP_ID, $key, '');
        return $value !== '' && is_numeric($value) ? (float)$value : null;
    }

    //** -------------------------------------------------------------------
    /** Uloží jedinou osobní volbu vrstvy hranic ČR. */
    public function setCzechRegions(bool $bVisible): bool {
        return $this->setRegionBoundaries('cz', $bVisible);
    }

    //** -------------------------------------------------------------------
    /**
     * Zapíše viditelnost hranic pro jednu podporovanou zemi v účtu.
     * @param string $sCountry Kód země z katalogu.
     * @param bool $bVisible Nová viditelnost.
     * @return bool Uložená viditelnost.
     */
    public function setRegionBoundaries(string $sCountry, bool $bVisible): bool {
        if (!in_array($sCountry, self::BOUNDARY_COUNTRIES, true)) {
            throw new \InvalidArgumentException('region_boundaries_unavailable');
        }
        $sKey = $sCountry === 'cz' ? 'show_czech_regions' : 'show_region_boundaries_'.$sCountry;
        $this->config->setUserValue($this->uid(), Application::APP_ID, $sKey, $bVisible ? '1' : '0');
        return $bVisible;
    }
    /** Načte nastavení přihlášeného uživatele; vrátí pole bez zápisu. */
    public function load(): array {
        $sUid = $this->uid();
        $aBoundaries = [];
        foreach (self::BOUNDARY_COUNTRIES as $sCountry) {
            $sKey = $sCountry === 'cz' ? 'show_czech_regions' : 'show_region_boundaries_'.$sCountry;
            $aBoundaries[$sCountry] = $this->config->getUserValue($sUid, Application::APP_ID, $sKey, '0') === '1';
        }
        return [
            'regionBoundaries' => $aBoundaries,
            'cardOrder' => $this->order(),
            'mapLayer' => $this->config->getUserValue($this->uid(), Application::APP_ID, 'map_layer', 'osm'),
            'showCzechRegions' => $aBoundaries['cz'],
            'photoStartup' => $this->config->getUserValue($this->uid(), Application::APP_ID, 'photo_startup', 'last'),
            'headingUp' => $this->config->getUserValue($this->uid(), Application::APP_ID, 'heading_up', '0')==='1',
            'compassOpacity' => (int)$this->config->getUserValue($this->uid(), Application::APP_ID, 'compass_opacity', '60'),
            'digitalZoom' => $this->config->getUserValue($this->uid(), Application::APP_ID, 'digital_zoom', '1')==='1',
            'defaultZoom' => (int)$this->config->getUserValue($this->uid(), Application::APP_ID, 'default_zoom', '14'),
            'navigationProvider' => $this->config->getUserValue($this->uid(), Application::APP_ID, 'navigation_provider', 'ask'),
            'defaultTravelMode' => $this->config->getUserValue($this->uid(), Application::APP_ID, 'default_travel_mode', 'walking'),
            'directNavigation' => $this->config->getUserValue($this->uid(), Application::APP_ID, 'direct_navigation', '0') === '1',
            'customNavigationUrl' => $this->config->getUserValue($this->uid(), Application::APP_ID, 'custom_navigation_url', ''),
            'trackCardWidthPercent' => $this->nullableNumber('track_card_width_percent'),
            'trackCardHeightPercent' => $this->nullableNumber('track_card_height_percent'),
            'trackCardWidth' => $this->nullableNumber('track_card_width'),
            'trackCardHeight' => $this->nullableNumber('track_card_height'),
            'trackCardOpacity' => $this->nullableNumber('track_card_opacity'),
            'trackChartAxis' => $this->config->getUserValue($this->uid(), Application::APP_ID, 'track_chart_axis', 'time'),
            'trackChartLayout' => $this->config->getUserValue($this->uid(), Application::APP_ID, 'track_chart_layout', 'combined'),
            'trackChartShowBreaks' => $this->config->getUserValue($this->uid(), Application::APP_ID, 'track_chart_breaks', '0') === '1',
            'trackChartHistogram' => $this->config->getUserValue($this->uid(), Application::APP_ID, 'track_chart_histogram', 'Speed'),
            'recordWhileSharing' => $this->config->getUserValue($this->uid(), Application::APP_ID, 'record_while_sharing', '0') === '1',
            'showSharedLocations' => $this->config->getUserValue($this->uid(), Application::APP_ID, 'show_shared_locations', '1') === '1',
            'overlayOpacity' => (int)$this->config->getUserValue($this->uid(), Application::APP_ID, 'overlay_opacity', '88'),
            'lastLatitude' => $this->nullableNumber('last_latitude'),
            'lastLongitude' => $this->nullableNumber('last_longitude'),
            'lastAccuracy' => $this->nullableNumber('last_accuracy'),
            'lastLocatedAt' => $this->nullableNumber('last_located_at'),
        ];
    }

    //** -------------------------------------------------------------------
    /** Validuje dodané preference, zapíše pouze platné hodnoty a vrátí výsledné nastavení uživatele. */
    public function validateAndSave(array $aValues): array {
        $sMapLayer = (string)($aValues['mapLayer'] ?? 'osm');
        $nDefaultZoom = (int)($aValues['defaultZoom'] ?? 14);
        $sProvider = (string)($aValues['navigationProvider'] ?? 'ask');
        $sMode = (string)($aValues['defaultTravelMode'] ?? 'walking');
        $bDirect = (bool)($aValues['directNavigation'] ?? false);
        $sCustomUrl = mb_substr(trim((string)($aValues['customNavigationUrl'] ?? '')), 0, 1000);
        $nOverlayOpacity = max(20, min(100, (int)($aValues['overlayOpacity'] ?? 88)));
        if (!in_array($sMapLayer, ['osm','cyclosm','topo','satelliteLabels','satellite'], true)) $sMapLayer = 'osm';
        if (!in_array($sProvider, ['ask','mapy','google','custom'], true)) $sProvider = 'ask';
        if (!in_array($sMode, ['walking','bicycling','driving'], true)) $sMode = 'walking';
        $bDigital=is_bool($aValues['digitalZoom']??null)?$aValues['digitalZoom']:
            $this->config->getUserValue($this->uid(),Application::APP_ID,'digital_zoom','1')==='1';
        $nDefaultZoom = max(2, min($bDigital?22:19, $nDefaultZoom));
        if ($sCustomUrl !== '' && !preg_match('#^https?://#i', $sCustomUrl)) throw new \InvalidArgumentException($this->l->t('Custom navigation URL must start with http:// or https://.'));
        $sUid = $this->uid();
        $sPhotoStartup = $aValues['photoStartup'] ?? null;
        if (in_array($sPhotoStartup, ['last', 'hidden'], true)) {
            $this->config->setUserValue($sUid, Application::APP_ID, 'photo_startup', $sPhotoStartup);
        }
        if (is_bool($aValues['showCzechRegions'] ?? null)) {
            $this->setCzechRegions($aValues['showCzechRegions']);
        }
        foreach (['headingUp'=>'heading_up','digitalZoom'=>'digital_zoom','recordWhileSharing'=>'record_while_sharing','showSharedLocations'=>'show_shared_locations'] as $sField=>$sKey) if (isset($aValues[$sField]) && is_bool($aValues[$sField])) $this->config->setUserValue($sUid, Application::APP_ID, $sKey, $aValues[$sField] ? '1' : '0');
        if (isset($aValues['compassOpacity']) && is_numeric($aValues['compassOpacity'])) {
            $nCompassOpacity = max(20, min(100, (int)$aValues['compassOpacity']));
            $this->config->setUserValue($sUid, Application::APP_ID, 'compass_opacity', (string)$nCompassOpacity);
        }
        foreach (['trackCardWidthPercent'=>['track_card_width_percent',25,100],'trackCardHeightPercent'=>['track_card_height_percent',20,100],'trackCardWidth'=>['track_card_width',240,1100],'trackCardHeight'=>['track_card_height',180,900],'trackCardOpacity'=>['track_card_opacity',45,100]] as $sField=>$aBounds) {
            if (isset($aValues[$sField]) && is_numeric($aValues[$sField])) $this->config->setUserValue($sUid, Application::APP_ID, $aBounds[0], (string)max($aBounds[1], min($aBounds[2], (int)$aValues[$sField])));
        }
        foreach (['trackChartAxis'=>['track_chart_axis',['time','distance']], 'trackChartLayout'=>['track_chart_layout',['combined','separate']], 'trackChartHistogram'=>['track_chart_histogram',['Elevation profile','Speed','Temperature','Heart rate','Cadence','Power']]] as $sField=>$aChoice) {
            if (isset($aValues[$sField]) && in_array($aValues[$sField], $aChoice[1], true)) $this->config->setUserValue($sUid, Application::APP_ID, $aChoice[0], $aValues[$sField]);
        }
        if (isset($aValues['trackChartShowBreaks']) && is_bool($aValues['trackChartShowBreaks'])) $this->config->setUserValue($sUid, Application::APP_ID, 'track_chart_breaks', $aValues['trackChartShowBreaks'] ? '1' : '0');
        $this->config->setUserValue($sUid, Application::APP_ID, 'map_layer', $sMapLayer);
        $this->config->setUserValue($sUid, Application::APP_ID, 'default_zoom', (string)$nDefaultZoom);
        $this->config->setUserValue($sUid, Application::APP_ID, 'navigation_provider', $sProvider);
        $this->config->setUserValue($sUid, Application::APP_ID, 'default_travel_mode', $sMode);
        $this->config->setUserValue($sUid, Application::APP_ID, 'direct_navigation', $bDirect ? '1' : '0');
        $this->config->setUserValue($sUid, Application::APP_ID, 'custom_navigation_url', $sCustomUrl);
        $this->config->setUserValue($sUid, Application::APP_ID, 'overlay_opacity', (string)$nOverlayOpacity);
        if (array_key_exists('lastLatitude', $aValues) && array_key_exists('lastLongitude', $aValues)
            && is_numeric($aValues['lastLatitude']) && is_numeric($aValues['lastLongitude'])) {
            $nLatitude = (float)$aValues['lastLatitude'];
            $nLongitude = (float)$aValues['lastLongitude'];
            if ($nLatitude >= -90 && $nLatitude <= 90 && $nLongitude >= -180 && $nLongitude <= 180) {
                $this->config->setUserValue($sUid, Application::APP_ID, 'last_latitude', (string)$nLatitude);
                $this->config->setUserValue($sUid, Application::APP_ID, 'last_longitude', (string)$nLongitude);
                if (isset($aValues['lastAccuracy']) && is_numeric($aValues['lastAccuracy']) && (float)$aValues['lastAccuracy'] >= 0) {
                    $this->config->setUserValue($sUid, Application::APP_ID, 'last_accuracy', (string)(float)$aValues['lastAccuracy']);
                }
                if (isset($aValues['lastLocatedAt']) && is_numeric($aValues['lastLocatedAt']) && (float)$aValues['lastLocatedAt'] > 0) {
                    $this->config->setUserValue($sUid, Application::APP_ID, 'last_located_at', (string)(int)$aValues['lastLocatedAt']);
                }
            }
        }
        return $this->load();
    }
}
