<?php
/* 2026-12-24 / 1.9.7: prostorově vyvážený výběr zastávek pro výřez mapy.
 * Předpony a pole, n číslo, s text.
 */

declare(strict_types=1);

namespace OCA\HcNavigation\Service;

final class TransitViewportStops {
    private const LIMIT = 900;
    private const GRID_SIZE = 6;

    private array $aCells = [];

    //** -------------------------------------------------------------------
    /** Připraví mřížku pro hranice skutečně dotazované oblasti. */
    public function __construct(private array $aBounds) {}

    //** -------------------------------------------------------------------
    /** Uloží kandidáta do buňky a zachová jeho případné ID pro přiřazení jízdního řádu. */
    public function add(array $aFeature, string $sStopId = ''): void {
        [$nLon, $nLat] = $aFeature['geometry']['coordinates'];
        [$nSouth, $nWest, $nNorth, $nEast] = $this->aBounds;
        $nX = (int) floor(self::GRID_SIZE * ($nLon - $nWest) / max($nEast - $nWest, 0.000001));
        $nY = (int) floor(self::GRID_SIZE * ($nLat - $nSouth) / max($nNorth - $nSouth, 0.000001));
        $nCell = min(self::GRID_SIZE - 1, max(0, $nX)) + self::GRID_SIZE * min(self::GRID_SIZE - 1, max(0, $nY));
        $this->aCells[$nCell] ??= [];
        if (count($this->aCells[$nCell]) < self::LIMIT) {
            $this->aCells[$nCell][] = [$aFeature, $sStopId];
        }
    }

    //** -------------------------------------------------------------------
    /** Při dosažení limitu bere zastávky po jedné z každé neprázdné buňky. */
    public function sample(): array {
        $aSample = [];
        $aCells = $this->aCells;
        for ($nRow = 0; $aCells; $nRow++) {
            foreach ($aCells as $nCell => $aStops) {
                if (!isset($aStops[$nRow])) {
                    unset($aCells[$nCell]);
                    continue;
                }
                $aSample[] = $aStops[$nRow];
                if (count($aSample) === self::LIMIT) {
                    return $aSample;
                }
            }
        }
        return $aSample;
    }
}
