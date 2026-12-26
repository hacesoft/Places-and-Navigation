<?php
/* 2026-12-25 / 1.9.11: podmíněná kontrola vlastních souborových zdrojů účtu. */
/* 2026-12-24 / 1.9.5: pravidelná kontrola a příprava veřejného GTFS.
 * Předpony m smíšený argument, o objekt.
 */

declare(strict_types=1);

namespace OCA\HcNavigation\BackgroundJob;

use OCA\HcNavigation\Service\TransitService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\TimedJob;
use Psr\Log\LoggerInterface;

final class RefreshTransitFeed extends TimedJob {
    //** -------------------------------------------------------------------
    /** Sestaví nesouběžný časovač pro region s přednastaveným zdrojem. */
    public function __construct(ITimeFactory $oTime, private TransitService $oTransit, private LoggerInterface $oLog) {
        parent::__construct($oTime);
        $this->setInterval(6 * 3600);
        $this->setAllowParallelRuns(false);
    }

    //** -------------------------------------------------------------------
    /** Aktualizuje veřejný nebo účetní webový zdroj a při výpadku ponechá místní kopii. */
    protected function run($mArgument): void {
        try {
            if (is_string($mArgument)) {
                $this->oTransit->refreshOfficialFeed($mArgument);
            } elseif (is_array($mArgument) && is_string($mArgument['uid'] ?? null) && is_string($mArgument['region'] ?? null)) {
                $this->oTransit->prepareAccountFeed($mArgument['uid'], $mArgument['region'], true);
            }
        } catch (\Throwable $oError) {
            $this->oLog->warning('Transit feed refresh failed', ['region' => is_string($mArgument) ? $mArgument : $mArgument['region'], 'exception' => $oError]);
        }
    }
}
