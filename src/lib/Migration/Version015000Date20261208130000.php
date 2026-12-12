<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Migration;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
/** 2026-12-08 / 1.5.0: rodinné skupiny bez dědění GPS práv. Předpony o objekt, fn callback, a pole, b bool. */
final class Version015000Date20261208130000 extends SimpleMigrationStep {
    /** Přidá tabulky skupin a členství, existující tabulky nemění. */
    public function changeSchema(IOutput $oOutput, \Closure $fnSchema, array $aOptions): ?ISchemaWrapper {
        $oSchema=$fnSchema();$bChanged=false;
        if(!$oSchema->hasTable('hc_nav_family')){
            $oTable=$oSchema->createTable('hc_nav_family');
            $oTable->addColumn('id','string',['length'=>32]);$oTable->addColumn('owner','string',['length'=>64]);$oTable->addColumn('name','string',['length'=>80]);$oTable->setPrimaryKey(['id']);$bChanged=true;
        }
        if(!$oSchema->hasTable('hc_nav_family_mem')){
            $oTable=$oSchema->createTable('hc_nav_family_mem');
            $oTable->addColumn('family_id','string',['length'=>32]);$oTable->addColumn('uid_key','string',['length'=>64]);$oTable->addColumn('uid','string',['length'=>64]);$oTable->addColumn('status','string',['length'=>10]);$oTable->addColumn('expires_at','bigint');$oTable->setPrimaryKey(['family_id','uid_key']);$oTable->addIndex(['uid_key'],'hc_nav_fam_uid');$oTable->addIndex(['expires_at'],'hc_nav_fam_exp');$bChanged=true;
        }
        return $bChanged?$oSchema:null;
    }
}
