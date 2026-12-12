<?php
declare(strict_types=1);
namespace OCA\HcNavigation\BackgroundJob;
use OCA\HcNavigation\Service\LiveLocationService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\TimedJob;
/** 2026-12-07 / 1.2.1: úklid vypršelých posledních poloh. Předpony o objekt, m smíšený typ. */
final class PurgeLiveLocation extends TimedJob {
    /** Zaregistruje pětiminutový interval, bez zápisu uživatelských dat. */
    public function __construct(ITimeFactory $oTime,private LiveLocationService $oService){parent::__construct($oTime);$this->setInterval(300);}
    /** Odstraní jen expirované dočasné vzorky; ACL a historická data nemění. */
    protected function run($mArgument): void {$this->oService->purgeExpired();}
}
