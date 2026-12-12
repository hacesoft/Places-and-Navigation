<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Migration;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
/** 2026-12-08 / 1.3.0: samostatná soukromá historie. Předpony o objekt, fn callback, a pole, b bool. */
final class Version013000Date20261208090000 extends SimpleMigrationStep {
    /** Přidá dvě tabulky bez změny existujících dat. */
    public function changeSchema(IOutput $oOutput,\Closure $fnSchema,array $aOptions): ?ISchemaWrapper {
        $oSchema=$fnSchema();$bChanged=false;
        if(!$oSchema->hasTable('hc_nav_hist_cfg')){$oTable=$oSchema->createTable('hc_nav_hist_cfg');$oTable->addColumn('owner','string',['length'=>64]);$oTable->addColumn('mode','string',['length'=>8]);$oTable->addColumn('interval_sec','integer');$oTable->addColumn('retention_days','integer');$oTable->addColumn('token_hash','string',['length'=>64]);foreach(['expires_at','received_at','captured_at'] as $sColumn)$oTable->addColumn($sColumn,'bigint');$oTable->setPrimaryKey(['owner']);$bChanged=true;}
        if(!$oSchema->hasTable('hc_nav_hist_point')){$oTable=$oSchema->createTable('hc_nav_hist_point');$oTable->addColumn('owner','string',['length'=>64]);$oTable->addColumn('captured_at','bigint');$oTable->addColumn('expires_at','bigint');$oTable->addColumn('segment','string',['length'=>64]);$oTable->addColumn('sample','text');$oTable->setPrimaryKey(['owner','captured_at']);$oTable->addIndex(['expires_at'],'hc_nav_hist_exp');$bChanged=true;}
        return $bChanged?$oSchema:null;
    }
}
