<?php
declare(strict_types=1);
namespace OCA\HcNavigation\BackgroundJob;
use OCA\HcNavigation\Service\LocationHistoryService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\TimedJob;
/** 2026-12-08 / 1.3.0: úklid expirované soukromé historie. Předpony o objekt, m smíšený typ. */
final class PurgeLocationHistory extends TimedJob {
    /** Zaregistruje pětiminutový interval, bez zápisu uživatelských dat. */
    public function __construct(ITimeFactory $oTime,private LocationHistoryService $oService){parent::__construct($oTime);$this->setInterval(300);}
    /** Odstraní pouze body po uplynutí jejich retenční lhůty. */
    protected function run($mArgument): void {$this->oService->purgeExpired();}
}
