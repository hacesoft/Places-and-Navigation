<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Migration;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
/** 2026-12-08 / 1.5.3: izolovaná rodinná živá relace; předpony o objekt, fn callback, a pole, b bool. */
final class Version015003Date20261208160000 extends SimpleMigrationStep {
    /** Přidá granty a nedestruktivní příznak relace (výchozí běžné sdílení). */
    public function changeSchema(IOutput $oOutput,\Closure $fnSchema,array $aOptions): ?ISchemaWrapper {
        $oSchema=$fnSchema();$bChanged=false;$oLive=$oSchema->getTable('hc_nav_live');
        if(!$oLive->hasColumn('family_only')){$oLive->addColumn('family_only','integer',['default'=>0,'notnull'=>true]);$bChanged=true;}
        if(!$oSchema->hasTable('hc_nav_fam_live')){
            $oTable=$oSchema->createTable('hc_nav_fam_live');$oTable->addColumn('family_id','string',['length'=>32]);
            foreach(['adult_key','child_key','adult','child','token_hash'] as $sColumn)$oTable->addColumn($sColumn,'string',['length'=>64]);
            $oTable->setPrimaryKey(['family_id','adult_key','child_key']);$oTable->addIndex(['adult_key'],'hc_nav_fl_adult');$oTable->addIndex(['child_key','token_hash'],'hc_nav_fl_child');$bChanged=true;
        }return $bChanged?$oSchema:null;
    }
}
