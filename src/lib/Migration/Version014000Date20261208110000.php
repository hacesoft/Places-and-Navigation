<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Migration;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
/** 2026-12-08 / 1.4.0: samostatné READ ACL historie. Předpony o objekt, fn callback, a pole, s text. */
final class Version014000Date20261208110000 extends SimpleMigrationStep {
    /** Přidá jedinou tabulku, žádná změna existujících schémat či dat. */
    public function changeSchema(IOutput $oOutput,\Closure $fnSchema,array $aOptions): ?ISchemaWrapper {
        $oSchema=$fnSchema();if($oSchema->hasTable('hc_nav_hist_acl'))return null;
        $oTable=$oSchema->createTable('hc_nav_hist_acl');foreach(['owner','recipient'] as $sColumn)$oTable->addColumn($sColumn,'string',['length'=>64]);foreach(['from_at','until_at','expires_at'] as $sColumn)$oTable->addColumn($sColumn,'bigint');$oTable->setPrimaryKey(['owner','recipient']);$oTable->addIndex(['recipient','expires_at'],'hc_nav_hist_rec');$oTable->addIndex(['expires_at'],'hc_nav_hist_acl_exp');return $oSchema;
    }
}
