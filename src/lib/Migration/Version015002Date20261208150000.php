<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Migration;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
/** 2026-12-08 / 1.5.2: oddělená rodinná ACL historie. Předpony o objekt, fn callback, a pole, s text. */
final class Version015002Date20261208150000 extends SimpleMigrationStep {
    /** Přidá jen novou tabulku, bez změny existujících dat. */
    public function changeSchema(IOutput $oOutput, \Closure $fnSchema, array $aOptions): ?ISchemaWrapper {
        $oSchema=$fnSchema();if($oSchema->hasTable('hc_nav_fam_hist'))return null;
        $oTable=$oSchema->createTable('hc_nav_fam_hist');
        $oTable->addColumn('family_id','string',['length'=>32]);$oTable->addColumn('adult_key','string',['length'=>64]);$oTable->addColumn('child_key','string',['length'=>64]);
        foreach(['from_at','until_at','expires_at'] as $sColumn)$oTable->addColumn($sColumn,'bigint');
        $oTable->setPrimaryKey(['family_id','adult_key','child_key']);$oTable->addIndex(['family_id','child_key'],'hc_nav_fh_child');return $oSchema;
    }
}
