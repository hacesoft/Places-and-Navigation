<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Migration;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
/** 2026-12-07 / 1.2.1: oddělená živá poloha a explicitní ACL. Předpony o objekt, a pole, b bool, fn callback. */
final class Version012001Date20261207203000 extends SimpleMigrationStep {
    /** Přidá tabulky bez změny existujících dat; vrací změněné schéma nebo null. */
    public function changeSchema(IOutput $oOutput, \Closure $fnSchema, array $aOptions): ?ISchemaWrapper {
        $oSchema=$fnSchema();$bChanged=false;
        if (!$oSchema->hasTable('hc_nav_live')) {
            $oTable=$oSchema->createTable('hc_nav_live');
            $oTable->addColumn('owner','string',['length'=>64]);
            $oTable->addColumn('mode','string',['length'=>8]);
            $oTable->addColumn('interval_sec','integer');
            $oTable->addColumn('token_hash','string',['length'=>64]);
            $oTable->addColumn('expires_at','bigint');
            $oTable->addColumn('sample','text');
            $oTable->addColumn('received_at','bigint');
            $oTable->setPrimaryKey(['owner']);$oTable->addIndex(['expires_at'],'hc_nav_live_exp');$bChanged=true;
        }
        if (!$oSchema->hasTable('hc_nav_live_acl')) {
            $oTable=$oSchema->createTable('hc_nav_live_acl');
            $oTable->addColumn('owner','string',['length'=>64]);
            $oTable->addColumn('recipient','string',['length'=>64]);
            $oTable->setPrimaryKey(['owner','recipient']);$oTable->addIndex(['recipient'],'hc_nav_live_target');$bChanged=true;
        }
        return $bChanged?$oSchema:null;
    }
}
