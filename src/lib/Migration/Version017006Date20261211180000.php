<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Migration;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
/** 2026-12-11 / 1.7.6: omezená evidence autorizovaných prohlížečů, bez destruktivní změny dat. */
final class Version017006Date20261211180000 extends SimpleMigrationStep {
    /** Přidá nullable sloupec, existující řádky zůstanou beze změny. */
    public function changeSchema(IOutput $oOutput,\Closure $fnSchema,array $aOptions): ?ISchemaWrapper {
        $oSchema=$fnSchema();$oTable=$oSchema->getTable('hc_nav_live');if($oTable->hasColumn('devices_json'))return null;
        $oTable->addColumn('devices_json','text',['notnull'=>false,'default'=>null]);return $oSchema;
    }
}
