<?php
/* 2026-12-26 / 1.9.14: geometrie trajektových linek a klasifikace GTFS. */
/* 2026-12-26 / 1.9.13: měří přečtenou část tabulky zastávek uvnitř ZIP. */
/* 2026-12-25 / 1.9.8: příprava celostátních zastávek bez čtení všech jízdních řádů. */
/* 2026-12-24 / 1.9.7: rovnoměrný výběr zastávek také před vytvořením indexu GTFS. */
/* 2026-12-24 / 1.9.6: rozpoznání sdílených barev a všech linek vedených stejnou trasou. */
/* 2026-12-23 / 1.9.1: čtení zastávek a mapových linií z GTFS Schedule.
 * Předpony a pole, b příznak, fn funkce, m hodnota, n číslo, o objekt, p cesta, s text, x proud.
 */

declare(strict_types=1);

namespace OCA\HcNavigation\Service;

final class TransitGtfs {
    //** -------------------------------------------------------------------
    /** Z omezeného ZIP vrátí zastávky a skutečné linie přítomné v shapes.txt. */
    public static function features(string $sZip, array $aBounds): array {
        return self::withArchive($sZip, static fn(\ZipArchive $oZip): array => self::readFeatures($oZip, $aBounds));
    }

    //** -------------------------------------------------------------------
    /** Pro přípravu výřezů vydá všechny zastávky a skutečné geometrie v regionu. */
    public static function streamFeatures(string $sZip, array $aBounds, \Closure $fnFeature, ?string $sStopMode = null, ?\Closure $fnProgress = null): void {
        self::withArchive($sZip, static function (\ZipArchive $oZip) use ($aBounds, $fnFeature, $sStopMode, $fnProgress): void {
            $aStops = [];
            $aIndices = [];
            $bHasShapes = $oZip->statName('shapes.txt') !== false;
            $fnStops = $fnProgress === null ? null : static fn(int $nDone, int $nTotal) => $fnProgress('stops', $nDone, $nTotal);
            foreach (self::rows($oZip, 'stops.txt', $fnStops) as $aStop) {
                $aPoint = self::point($aStop['stop_lon'] ?? null, $aStop['stop_lat'] ?? null);
                if ($aPoint === null || !self::contains($aPoint, $aBounds)
                    || !in_array($aStop['location_type'] ?? '', ['', '0', '1'], true)) {
                    continue;
                }
                $aFeature = ['geometry' => ['type' => 'Point', 'coordinates' => $aPoint],
                    'properties' => ['name' => mb_strcut($aStop['stop_name'] ?? '', 0, 180), 'ref' => '', 'mode' => $sStopMode ?? '']];
                if ($bHasShapes || $sStopMode !== null) {
                    $fnFeature($aFeature);
                } else {
                    if (isset($aStop['stop_id'])) {
                        $aIndices[$aStop['stop_id']] = count($aStops);
                    }
                    $aStops[] = $aFeature;
                }
            }
            if ($sStopMode !== null) {
                return;
            }
            $fnProgress?->__invoke('routes');
            if (!$bHasShapes) {
                try {
                    $aStops = self::withStopLines($oZip, $aIndices, $aStops);
                } catch (\RuntimeException) {
                    // Zastávky lze zobrazit i při nedostupné vazbě na linky.
                }
                foreach ($aStops as $aStop) {
                    $fnFeature($aStop);
                }
                return;
            }

            $aRoutes = self::routes($oZip);
            $aByShape = [];
            foreach (self::rows($oZip, 'trips.txt') as $aTrip) {
                if (!empty($aTrip['shape_id']) && isset($aRoutes[$aTrip['route_id'] ?? ''])) {
                    $aByShape[$aTrip['shape_id']][$aTrip['route_id']] = $aRoutes[$aTrip['route_id']];
                }
            }
            $sCurrent = null;
            $aLine = [];
            $aSeen = [];
            foreach (self::rows($oZip, 'shapes.txt') as $aShape) {
                $sShape = $aShape['shape_id'] ?? '';
                if (!isset($aByShape[$sShape])) {
                    continue;
                }
                if ($sCurrent !== $sShape) {
                    if ($sCurrent !== null) {
                        self::emitShape($aLine, $aByShape[$sCurrent], $aBounds, $fnFeature);
                        $aSeen[$sCurrent] = true;
                    }
                    if (isset($aSeen[$sShape])) {
                        throw new \RuntimeException('transit_ungrouped_shapes');
                    }
                    $sCurrent = $sShape;
                    $aLine = [];
                }
                $aPoint = self::point($aShape['shape_pt_lon'] ?? null, $aShape['shape_pt_lat'] ?? null);
                if ($aPoint !== null) {
                    $aLine[(int)($aShape['shape_pt_sequence'] ?? 0)] = $aPoint;
                }
            }
            if ($sCurrent !== null) {
                self::emitShape($aLine, $aByShape[$sCurrent], $aBounds, $fnFeature);
            }
        });
    }

    //** -------------------------------------------------------------------
    /** Předá rozhraní indexu jeden souvislý úsek se zachovaným pořadím bodů. */
    private static function emitShape(array $aLine, array $aRoutes, array $aBounds, \Closure $fnFeature): void {
        if (count($aLine) < 2) {
            return;
        }
        ksort($aLine, SORT_NUMERIC);
        foreach (self::visibleSegments($aLine, $aBounds) as $aSegment) {
            $aGeometry = ['type' => 'LineString', 'coordinates' => $aSegment];
            foreach ($aRoutes as $aProperties) {
                $fnFeature(['geometry' => $aGeometry, 'properties' => $aProperties]);
            }
        }
    }

    //** -------------------------------------------------------------------
    /** Načte barvy z GTFS a poznamená, které barvy zdroj sdílí napříč linkami. */
    private static function routes(\ZipArchive $oZip): array {
        $aRoutes = [];
        $aRefsByColor = [];
        foreach (self::rows($oZip, 'routes.txt') as $aRoute) {
            $sMode = self::mode($aRoute['route_type'] ?? '');
            if (isset($aRoute['route_id']) && $sMode !== '') {
                $sColor = trim($aRoute['route_color'] ?? '');
                $sColor = preg_match('/^[0-9a-f]{6}$/iD', $sColor) ? '#'.strtolower($sColor) : '';
                $sName = mb_strcut($aRoute['route_long_name'] ?? '', 0, 180);
                $sRef = mb_strcut($aRoute['route_short_name'] ?? '', 0, 100);
                $aRoutes[$aRoute['route_id']] = ['name' => $sName, 'ref' => $sRef, 'mode' => $sMode, 'color' => $sColor];
                if ($sColor !== '' && ($sRef !== '' || $sName !== '')) {
                    $aRefsByColor[$sColor][$sMode.'|'.($sRef !== '' ? $sRef : $sName)] = true;
                }
            }
        }
        foreach ($aRoutes as $sId => $aProperties) {
            if (count($aRefsByColor[$aProperties['color']] ?? []) > 1) {
                $aRoutes[$sId]['sharedColor'] = true;
            }
        }
        return $aRoutes;
    }

    //** -------------------------------------------------------------------
    /** Ověří, že stahování skutečně poskytlo ZIP se zastávkami před uložením do cache. */
    public static function validate(string $sZip): void {
        self::withArchive($sZip, static function (\ZipArchive $oZip): void {});
    }

    //** -------------------------------------------------------------------
    /** Předá čitelný GTFS archiv zpracování a po něm odstraní dočasný soubor. */
    private static function withArchive(string $sZip, \Closure $fnRead): mixed {
        $pFile = tempnam(sys_get_temp_dir(), 'hc-transit-');
        if ($pFile === false) {
            throw new \RuntimeException();
        }
        $oZip = new \ZipArchive();
        try {
            if (file_put_contents($pFile, $sZip) !== strlen($sZip) || $oZip->open($pFile, \ZipArchive::RDONLY) !== true) {
                throw new \RuntimeException('transit_invalid_feed');
            }
            try {
                if ($oZip->statName('stops.txt') === false) {
                    throw new \RuntimeException('transit_invalid_feed');
                }
                return $fnRead($oZip);
            } finally {
                $oZip->close();
            }
        } finally {
            unlink($pFile);
        }
    }

    //** -------------------------------------------------------------------
    /** Načte pouze přesně určenou CSV položku ZIP a omezuje velikost i počet řádků. */
    private static function rows(\ZipArchive $oZip, string $sName, ?\Closure $fnProgress = null): \Generator {
        $aInfo = $oZip->statName($sName);
        if ($aInfo === false) {
            return;
        }
        if ($aInfo['size'] > 201326592) {
            throw new \RuntimeException();
        }
        $xFile = $oZip->getStream($sName);
        if ($xFile === false) {
            throw new \RuntimeException();
        }
        try {
            $fnProgress?->__invoke(0, $aInfo['size']);
            $aHeader = fgetcsv($xFile, 65536, ',', '"', '');
            if (!$aHeader || $aHeader[0] === null) {
                return;
            }
            $aHeader[0] = preg_replace('/^\xEF\xBB\xBF/', '', $aHeader[0]);
            for ($nRow = 0; ($aRow = fgetcsv($xFile, 65536, ',', '"', '')) !== false; $nRow++) {
                if ($nRow >= 6000000) {
                    throw new \RuntimeException();
                }
                if ($fnProgress !== null && $nRow % 256 === 0) {
                    $nOffset = ftell($xFile);
                    if ($nOffset !== false) {
                        $fnProgress($nOffset, $aInfo['size']);
                    }
                }
                if (count($aHeader) === count($aRow)) {
                    yield array_combine($aHeader, $aRow);
                }
            }
        } finally {
            fclose($xFile);
        }
    }

    //** -------------------------------------------------------------------
    /** Ověří GPS hodnoty CSV a vrátí pořadí GeoJSON longitude, latitude. */
    private static function point(mixed $sLon, mixed $sLat): ?array {
        if (!is_numeric($sLon) || !is_numeric($sLat) || abs((float)$sLon) > 180 || abs((float)$sLat) > 90) {
            return null;
        }
        return [(float)$sLon, (float)$sLat];
    }

    //** -------------------------------------------------------------------
    /** Porovná bod s výřezem. */
    private static function contains(array $aPoint, array $aBounds): bool {
        return $aPoint[0] >= $aBounds[1] && $aPoint[0] <= $aBounds[3]
            && $aPoint[1] >= $aBounds[0] && $aPoint[1] <= $aBounds[2];
    }

    //** -------------------------------------------------------------------
    /** Sestaví omezené body a linie; při chybějících shapes.txt použije samotné zastávky. */
    private static function readFeatures(\ZipArchive $oZip, array $aBounds): array {
        $aFeatures = [];
        $aStopIndices = [];
        $oStops = new TransitViewportStops($aBounds);
        $bHasShapes = $oZip->statName('shapes.txt') !== false;
        foreach (self::rows($oZip, 'stops.txt') as $aStop) {
            $aPoint = self::point($aStop['stop_lon'] ?? null, $aStop['stop_lat'] ?? null);
            if ($aPoint === null || !self::contains($aPoint, $aBounds) || !in_array($aStop['location_type'] ?? '', ['', '0', '1'], true)) {
                continue;
            }
            $aFeature = ['geometry' => ['type' => 'Point', 'coordinates' => $aPoint],
                'properties' => ['name' => mb_strcut($aStop['stop_name'] ?? '', 0, 180), 'ref' => '', 'mode' => '']];
            $oStops->add($aFeature, $aStop['stop_id'] ?? '');
        }
        foreach ($oStops->sample() as [$aFeature, $sStopId]) {
            if (!$bHasShapes && $sStopId !== '') {
                $aStopIndices[$sStopId] = count($aFeatures);
            }
            $aFeatures[] = $aFeature;
        }
        if (!$bHasShapes) {
            try {
                return self::withStopLines($oZip, $aStopIndices, $aFeatures);
            } catch (\RuntimeException) {
                return $aFeatures;
            }
        }
        $aShapeIds = [];
        foreach (self::rows($oZip, 'shapes.txt') as $aShape) {
            $aPoint = self::point($aShape['shape_pt_lon'] ?? null, $aShape['shape_pt_lat'] ?? null);
            if ($aPoint !== null && self::contains($aPoint, $aBounds) && isset($aShape['shape_id'])) {
                $aShapeIds[$aShape['shape_id']] = true;
                if (count($aShapeIds) >= 500) {
                    break;
                }
            }
        }
        if (!$aShapeIds) {
            return $aFeatures;
        }
        $aRoutes = self::routes($oZip);
        $aShapeRoutes = [];
        foreach (self::rows($oZip, 'trips.txt') as $aTrip) {
            $sShape = $aTrip['shape_id'] ?? '';
            $sRoute = $aTrip['route_id'] ?? '';
            if (isset($aShapeIds[$sShape], $aRoutes[$sRoute])) {
                $aShapeRoutes[$sShape][$sRoute] = $aRoutes[$sRoute];
            }
        }
        $aLines = [];
        $nCount = 0;
        foreach (self::rows($oZip, 'shapes.txt') as $aShape) {
            $sShape = $aShape['shape_id'] ?? '';
            if (!isset($aShapeRoutes[$sShape])) {
                continue;
            }
            $aPoint = self::point($aShape['shape_pt_lon'] ?? null, $aShape['shape_pt_lat'] ?? null);
            if ($aPoint !== null) {
                $aLines[$sShape][(int)($aShape['shape_pt_sequence'] ?? 0)] = $aPoint;
                if (++$nCount >= 100000) {
                    break;
                }
            }
        }
        foreach ($aLines as $sShape => $aLine) {
            if (count($aLine) > 1) {
                ksort($aLine, SORT_NUMERIC);
                $aSegments = self::visibleSegments($aLine, $aBounds);
                if ($aSegments) {
                    $aGeometry = count($aSegments) === 1 ? ['type' => 'LineString', 'coordinates' => $aSegments[0]]
                        : ['type' => 'MultiLineString', 'coordinates' => $aSegments];
                    foreach ($aShapeRoutes[$sShape] as $aProperties) {
                        $aFeatures[] = ['geometry' => $aGeometry, 'properties' => $aProperties];
                    }
                }
            }
        }
        return $aFeatures;
    }

    //** -------------------------------------------------------------------
    /** K zastávkám exportu bez mapových tras přiřadí skutečné linky podle jízdního řádu. */
    private static function withStopLines(\ZipArchive $oZip, array $aStopIndices, array $aFeatures): array {
        if (!$aStopIndices) {
            return $aFeatures;
        }
        $aRoutes = [];
        foreach (self::rows($oZip, 'routes.txt') as $aRoute) {
            $sLabel = trim($aRoute['route_short_name'] ?? '') ?: trim($aRoute['route_long_name'] ?? '');
            if (isset($aRoute['route_id']) && $sLabel !== '') {
                $aRoutes[$aRoute['route_id']] = mb_strcut($sLabel, 0, 100);
            }
        }
        $aTrips = [];
        foreach (self::rows($oZip, 'trips.txt') as $aTrip) {
            if (isset($aTrip['trip_id'], $aTrip['route_id'], $aRoutes[$aTrip['route_id']])) {
                $aTrips[$aTrip['trip_id']] = $aRoutes[$aTrip['route_id']];
                if (count($aTrips) >= 300000) {
                    return $aFeatures;
                }
            }
        }
        $aStopLines = [];
        foreach (self::rows($oZip, 'stop_times.txt') as $aTime) {
            if (isset($aTime['stop_id'], $aTime['trip_id'], $aStopIndices[$aTime['stop_id']], $aTrips[$aTime['trip_id']])) {
                $nStop = $aStopIndices[$aTime['stop_id']];
                $sLine = $aTrips[$aTime['trip_id']];
                $aStopLines[$nStop][$sLine] = $sLine;
            }
        }
        foreach ($aStopLines as $nStop => $aLines) {
            natcasesort($aLines);
            $aFeatures[$nStop]['properties']['routes'] = array_values($aLines);
        }
        return $aFeatures;
    }

    //** -------------------------------------------------------------------
    /** Zachová jen souvislé úseky zasahující výřez. Body mimo něj tvoří konce přesahujících hran. */
    private static function visibleSegments(array $aLine, array $aBounds): array {
        $aSegments = [];
        $aSegment = [];
        $aPrevious = null;
        foreach ($aLine as $aPoint) {
            if ($aPrevious !== null && max($aPrevious[0], $aPoint[0]) >= $aBounds[1]
                && min($aPrevious[0], $aPoint[0]) <= $aBounds[3] && max($aPrevious[1], $aPoint[1]) >= $aBounds[0]
                && min($aPrevious[1], $aPoint[1]) <= $aBounds[2]) {
                if (!$aSegment) {
                    $aSegment[] = $aPrevious;
                }
                $aSegment[] = $aPoint;
            } elseif ($aSegment) {
                $aSegments[] = $aSegment;
                $aSegment = [];
            }
            $aPrevious = $aPoint;
        }
        if ($aSegment) {
            $aSegments[] = $aSegment;
        }
        return $aSegments;
    }

    //** -------------------------------------------------------------------
    /** Převede běžné typy GTFS včetně rozšířených evropských kódů. */
    private static function mode(string $sType): string {
        if (!preg_match('/^[0-9]+$/D', $sType)) {
            return '';
        }
        $nType = (int)$sType;
        return match (true) {
            $nType === 0, $nType >= 900 && $nType < 1000 => 'tram',
            $nType === 1, $nType === 401, $nType === 402 => 'subway',
            $nType === 2, $nType >= 100 && $nType < 200 => 'train',
            $nType === 3, $nType >= 200 && $nType < 300, $nType >= 700 && $nType < 800 => 'bus',
            $nType === 4, $nType >= 1000 && $nType < 1100, $nType === 1200 => 'ferry',
            $nType === 11, $nType >= 800 && $nType < 900 => 'trolleybus',
            $nType >= 400 && $nType < 500 => 'light_rail',
            default => '',
        };
    }
}
