<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Migration;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
/** 2026-12-08 / 1.5.1: evidence vztahu a věková hranice; nepřidává GPS ACL. Předpony o objekt, fn callback, a pole, b bool. */
final class Version015001Date20261208140000 extends SimpleMigrationStep {
    /** Přidá nové tabulky, předchozí schéma ani data nemění. */
    public function changeSchema(IOutput $oOutput, \Closure $fnSchema, array $aOptions): ?ISchemaWrapper {
        $oSchema=$fnSchema();$bChanged=false;
        if(!$oSchema->hasTable('hc_nav_family_rel')){
            $oTable=$oSchema->createTable('hc_nav_family_rel');
            $oTable->addColumn('family_id','string',['length'=>32]);$oTable->addColumn('adult_key','string',['length'=>64]);$oTable->addColumn('child_key','string',['length'=>64]);$oTable->addColumn('adult','string',['length'=>64]);$oTable->addColumn('child','string',['length'=>64]);$oTable->addColumn('status','string',['length'=>10]);$oTable->addColumn('expires_at','bigint');$oTable->setPrimaryKey(['family_id','adult_key','child_key']);$oTable->addIndex(['family_id','child_key'],'hc_nav_rel_child');$bChanged=true;
        }
        if(!$oSchema->hasTable('hc_nav_family_age')){
            $oTable=$oSchema->createTable('hc_nav_family_age');$oTable->addColumn('uid_key','string',['length'=>64]);$oTable->addColumn('uid','string',['length'=>64]);$oTable->addColumn('adult_at','bigint');$oTable->setPrimaryKey(['uid_key']);$bChanged=true;
        }
        return $bChanged?$oSchema:null;
    }
}
