<?php
/* 2026-12-26 / 1.9.14: požadavek na první přípravu sdíleného veřejného zdroje. */
/* 2026-12-25 / 1.9.11: příprava nahraných i webových souborů GTFS a GeoJSON. */
/* 2026-12-24 / 1.9.5: příprava výřezů z GTFS ZIP uživatele.
 * Předpony m smíšený argument, o objekt.
 */

declare(strict_types=1);

namespace OCA\HcNavigation\BackgroundJob;

use OCA\HcNavigation\Service\TransitService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\QueuedJob;
use Psr\Log\LoggerInterface;

final class PrepareLocalTransitFeed extends QueuedJob {
    //** -------------------------------------------------------------------
    /** Připojí službu přípravy výřezů k plánovači. */
    public function __construct(ITimeFactory $oTime, private TransitService $oTransit, private LoggerInterface $oLog) {
        parent::__construct($oTime);
        $this->setAllowParallelRuns(false);
    }

    //** -------------------------------------------------------------------
    /** Připraví soubor pro přesný účet a region uložený v parametrech úlohy. */
    protected function run($mArgument): void {
        if (is_string($mArgument)) {
            try {
                $this->oTransit->refreshOfficialFeed($mArgument);
            } catch (\Throwable $oError) {
                $this->oLog->warning('Public transit feed preparation failed', ['exception' => $oError]);
            }
            return;
        }
        if (!is_array($mArgument) || !is_string($mArgument['uid'] ?? null) || !is_string($mArgument['region'] ?? null)) {
            return;
        }
        try {
            $this->oTransit->prepareAccountFeed($mArgument['uid'], $mArgument['region']);
        } catch (\Throwable $oError) {
            $this->oLog->warning('Local transit feed preparation failed', ['exception' => $oError]);
        }
    }
}
