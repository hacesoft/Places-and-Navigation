<?php
/** 2026-12-14 / 1.8.4: průběh indexace po složkách. Předpony o objekt, a pole, s text, fn funkce, b příznak. */
declare(strict_types=1);
namespace OCA\HcNavigation\Migration;

use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

final class Version018004Date20261214193000 extends SimpleMigrationStep {
    /** Přidá do schématu předaného instalátorem počítadla, vrátí změny bez přepisu zdrojů. */
    public function changeSchema(IOutput $oOutput,\Closure $fnSchema,array $aOptions): ?ISchemaWrapper {
        $oSchema=$fnSchema();
        $oTable=$oSchema->getTable('hc_nav_source');
        $bChanged=false;
        foreach (['scan_seen','scan_total','scan_time','scan_errors','scan_state'] as $sColumn) {
            if ($oTable->hasColumn($sColumn)) continue;
            $oTable->addColumn($sColumn,'bigint',['notnull'=>true,'default'=>0]);
            $bChanged=true;
        }
        return $bChanged?$oSchema:null;
    }
}
