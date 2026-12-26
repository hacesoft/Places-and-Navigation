<?php
/* 2026-12-26 / 1.9.13: měří počet zapsaných dlaždic při publikaci nové generace. */
/* 2026-12-25 / 1.9.11: společný dlaždicový index pro GTFS a bodová či liniová GeoJSON data. */
/* 2026-12-25 / 1.9.8: podpora zdrojů určených pouze pro zastávky. */
/* 2026-12-24 / 1.9.7: rovnoměrný výběr zastávek z existujících dlaždic. */
/* 2026-12-24 / 1.9.6: obnova starších výřezů z místní kopie GTFS. */
/* 2026-12-24 / 1.9.5: příprava veřejného GTFS do malých místních výřezů.
 * Předpony a pole, b příznak, fn funkce, n číslo, o objekt, p cesta, s text, x proud.
 */

declare(strict_types=1);

namespace OCA\HcNavigation\Service;

use OCP\Files\IAppData;
use OCP\Files\NotFoundException;
use OCP\Files\SimpleFS\ISimpleFolder;

final class TransitFeedIndex {
    public const FORMAT_VERSION = 2;
    private const SCALE = 10;
    private const MAX_TILE_BYTES = 25165824;

    //** -------------------------------------------------------------------
    /** Připojí úložiště aplikace; nic nestahuje. */
    public function __construct(private IAppData $oAppData) {}

    //** -------------------------------------------------------------------
    /** Přečte ukazatel poslední kompletní generace, pokud odpovídá zdroji. */
    public function manifest(string $sId, string $sUrl): ?array {
        try {
            $oFile = $this->oAppData->getFolder('transit-feeds')->getFile('index-v1-'.$sId.'.json');
            $aData = json_decode($oFile->getContent(), true);
            return is_array($aData) && ($aData['url'] ?? null) === $sUrl ? $aData : null;
        } catch (NotFoundException) {
            return null;
        }
    }

    //** -------------------------------------------------------------------
    /** Načte jen připravené soubory protínající výřez. Chybějící index vrátí jako null. */
    public function features(string $sId, string $sUrl, array $aBounds, \Closure $fnTouch, ?bool &$bCurrent = null): ?array {
        $aManifest = $this->manifest($sId, $sUrl);
        $bCurrent = ($aManifest['version'] ?? 0) === self::FORMAT_VERSION;
        if ($aManifest === null) {
            return null;
        }
        $aLimit = self::cells($aBounds);
        $oFolder = $this->oAppData->getFolder($aManifest['folder']);
        $oStops = new TransitViewportStops($aBounds);
        $aLines = [];
        $aSeen = [];
        for ($nY=$aLimit[0]; $nY<=$aLimit[2]; $nY++) {
            for ($nX=$aLimit[1]; $nX<=$aLimit[3]; $nX++) {
                $sTile = "$nY-$nX.jsonl";
                if (!isset($aManifest['tiles'][$sTile])) {
                    continue;
                }
                $xFile = $oFolder->getFile($sTile)->read();
                try {
                    while (($sLine = fgets($xFile)) !== false) {
                        $aFeature = json_decode($sLine, true, 12, JSON_THROW_ON_ERROR);
                        if (!$fnTouch($aFeature, $aBounds)) {
                            continue;
                        }
                        if ($aFeature['geometry']['type'] === 'Point') {
                            $oStops->add($aFeature);
                        } elseif (count($aLines) < 1400) {
                            $sKey = hash('xxh128', $sLine);
                            if (!isset($aSeen[$sKey])) {
                                $aSeen[$sKey] = true;
                                $aLines[] = $aFeature;
                            }
                        }
                    }
                } finally {
                    fclose($xFile);
                }
            }
        }
        return array_merge(array_column($oStops->sample(), 0), $aLines);
    }

    //** -------------------------------------------------------------------
    /** Celý archiv převede jednou. Ukazatel přepne až po úspěšném zápisu všech výřezů. */
    public function build(string $sId, string $sUrl, string $sZip, array $aBounds, ?string $sStopMode = null, ?\Closure $fnFeatures = null, ?\Closure $fnProgress = null): void {
        $aPrevious = $this->manifest($sId, $sUrl);
        $sHash = hash('sha256', $sZip);
        if (($aPrevious['hash'] ?? null) === $sHash && ($aPrevious['version'] ?? 0) === self::FORMAT_VERSION
            && ($aPrevious['stopMode'] ?? null) === $sStopMode) {
            return;
        }
        $pTmp = tempnam(sys_get_temp_dir(), 'hc-transit-index-');
        if ($pTmp === false || !unlink($pTmp) || !mkdir($pTmp, 0700)) {
            throw new \RuntimeException();
        }
        $aTiles = [];
        $aLimit = self::cells($aBounds);
        try {
            $fnWrite = static function (array $aFeature) use ($pTmp, $aLimit, &$aTiles): void {
                foreach (self::split($aFeature, $aLimit) as $sTile => $aPiece) {
                    $sJson = json_encode($aPiece, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)."\n";
                    $aTiles[$sTile] = ($aTiles[$sTile] ?? 0) + strlen($sJson);
                    if (count($aTiles) > 16000 || $aTiles[$sTile] > self::MAX_TILE_BYTES
                        || file_put_contents("$pTmp/$sTile", $sJson, FILE_APPEND) !== strlen($sJson)) {
                        throw new \RuntimeException('transit_index_size');
                    }
                }
            };
            $fnProgress?->__invoke('indexing');
            if ($fnFeatures === null) {
                TransitGtfs::streamFeatures($sZip, $aBounds, $fnWrite, $sStopMode, $fnProgress);
            } else {
                foreach ($fnFeatures() as $aFeature) {
                    $fnWrite($aFeature);
                }
            }
            if (!$aTiles && $fnFeatures === null) {
                throw new \RuntimeException('transit_index_empty');
            }
            $sPointer = 'index-v1-'.$sId.'.json';
            try {
                $oActive = $this->oAppData->getFolder('transit-feeds');
            } catch (NotFoundException) {
                try {
                    $oActive = $this->oAppData->newFolder('transit-feeds');
                } catch (\Throwable) {
                    $oActive = $this->oAppData->getFolder('transit-feeds');
                }
            }
            // I po změně adresy zůstává dříve publikovaná složka mimo zápis.
            $aActive = $oActive->fileExists($sPointer) ? json_decode($oActive->getFile($sPointer)->getContent(), true) : [];
            $sBase = 'transit-index-v1-'.$sId;
            $sFolder = ($aActive['folder'] ?? '') === $sBase.'-a' ? $sBase.'-b' : $sBase.'-a';
            try {
                $oFolder = $this->oAppData->getFolder($sFolder);
            } catch (NotFoundException) {
                $oFolder = $this->oAppData->newFolder($sFolder);
            }
            $nWritten = 0;
            $nTotal = count($aTiles);
            $fnProgress?->__invoke('publishing', 0, $nTotal);
            foreach (array_keys($aTiles) as $sTile) {
                $sContent = file_get_contents("$pTmp/$sTile");
                if ($sContent === false || strlen($sContent) !== $aTiles[$sTile]) {
                    throw new \RuntimeException();
                }
                self::write($oFolder, $sTile, $sContent);
                $fnProgress?->__invoke('publishing', ++$nWritten, $nTotal);
            }
            self::write($oActive, $sPointer, json_encode([
                'url' => $sUrl, 'folder' => $sFolder, 'hash' => $sHash, 'tiles' => $aTiles, 'version' => self::FORMAT_VERSION,
                'stopMode' => $sStopMode,
            ], JSON_THROW_ON_ERROR));
        } finally {
            foreach (array_keys($aTiles) as $sTile) {
                @unlink("$pTmp/$sTile");
            }
            rmdir($pTmp);
        }
    }

    //** -------------------------------------------------------------------
    /** Zapíše připravený soubor do úložiště aplikace. */
    private static function write(ISimpleFolder $oFolder, string $sName, string $sContent): void {
        if ($oFolder->fileExists($sName)) {
            $oFolder->getFile($sName)->putContent($sContent);
        } else {
            $oFolder->newFile($sName, $sContent);
        }
    }

    //** -------------------------------------------------------------------
    /** Vrátí souřadnice mřížky v pořadí jih, západ, sever, východ. */
    private static function cells(array $aBounds): array {
        return array_map(static fn(float $nValue): int => (int)floor($nValue*self::SCALE), $aBounds);
    }

    //** -------------------------------------------------------------------
    /** Rozdělí geometrii do výřezů. Sousední úseky uvnitř buňky zůstanou spojené. */
    private static function split(array $aFeature, array $aLimit): array {
        $aGeometry = $aFeature['geometry'];
        if ($aGeometry['type'] === 'Point') {
            [$nX,$nY] = $aGeometry['coordinates'];
            $sTile = (int)floor($nY*self::SCALE).'-'.(int)floor($nX*self::SCALE).'.jsonl';
            return [$sTile => $aFeature];
        }
        $aCurrent = [];
        $aPieces = [];
        $aPrev = null;
        foreach ($aGeometry['coordinates'] as $aPoint) {
            if ($aPrev === null) {
                $aPrev = $aPoint;
                continue;
            }
            $aCells = self::cells([min($aPrev[1],$aPoint[1]), min($aPrev[0],$aPoint[0]),
                max($aPrev[1],$aPoint[1]), max($aPrev[0],$aPoint[0])]);
            $nRows = min($aCells[2], $aLimit[2]) - max($aCells[0], $aLimit[0]) + 1;
            $nCols = min($aCells[3], $aLimit[3]) - max($aCells[1], $aLimit[1]) + 1;
            if (max(0, $nRows) * max(0, $nCols) > 4096) {
                throw new \RuntimeException('transit_index_size');
            }
            $aNext = [];
            for ($nY=max($aCells[0],$aLimit[0]); $nY<=min($aCells[2],$aLimit[2]); $nY++) {
                for ($nX=max($aCells[1],$aLimit[1]); $nX<=min($aCells[3],$aLimit[3]); $nX++) {
                    $sTile = "$nY-$nX.jsonl";
                    $aNext[$sTile] = $aCurrent[$sTile] ?? [$aPrev];
                    $aNext[$sTile][] = $aPoint;
                }
            }
            foreach (array_diff_key($aCurrent, $aNext) as $sTile => $aPart) {
                $aPieces[$sTile][] = $aPart;
            }
            $aCurrent = $aNext;
            $aPrev = $aPoint;
        }
        foreach ($aCurrent as $sTile => $aPart) {
            $aPieces[$sTile][] = $aPart;
        }
        foreach ($aPieces as $sTile => $aLines) {
            $aPieces[$sTile] = ['geometry' => ['type' => 'MultiLineString', 'coordinates' => $aLines],
                'properties' => $aFeature['properties']];
        }
        return $aPieces;
    }
}
