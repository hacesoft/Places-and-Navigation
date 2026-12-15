<?php
/* 2026-12-14 / 1.8.0: samostatná vrstva fotografií a její index. Předpony s text, n číslo, a pole, o objekt, h prvek či stream, b logická hodnota, fn funkce, m smíšený typ. */
declare(strict_types=1);
namespace OCA\HcNavigation\BackgroundJob;

use OCA\HcNavigation\Service\PhotoIndex;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\TimedJob;

final class IndexPhotos extends TimedJob {
    /** Z času a služby sestaví nesouběžnou úlohu pro stávající cron, nic nevrací. */
    public function __construct(ITimeFactory $oTime,private PhotoIndex $oIndex) {
        parent::__construct($oTime);
        $this->setInterval(60);
        $this->setAllowParallelRuns(false);
    }

    /** Nevyužitý argument plánovače. Zpracuje dávku a uloží postup, bez návratu. */
    protected function run($mArgument): void {
        $this->oIndex->process();
    }
}
