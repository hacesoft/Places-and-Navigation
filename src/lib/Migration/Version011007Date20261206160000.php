<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Migration;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
/** 1.1.7 / 2026-12-06: evidence tras a ACL. Předpony o objekt, a pole, b bool. */
final class Version011007Date20261206160000 extends SimpleMigrationStep {
    /** Založí nové tabulky bez zásahu do existujících dat. Vrací změněné schéma nebo null. */
    public function changeSchema(IOutput $oOutput, \Closure $fnSchema, array $aOptions): ?ISchemaWrapper {
        $oSchema=$fnSchema(); $bChanged=false;
        if (!$oSchema->hasTable('hc_nav_tracks')) {
            $oTable=$oSchema->createTable('hc_nav_tracks');
            $oTable->addColumn('id','string',['length'=>40]);
            $oTable->addColumn('owner','string',['length'=>64]);
            $oTable->addColumn('name','string',['length'=>160]);
            $oTable->addColumn('filename','string',['length'=>200]);
            $oTable->addColumn('track_index','integer');
            $oTable->addColumn('byte_count','integer');
            $oTable->addColumn('sha256','string',['length'=>64]);
            $oTable->addColumn('deleted','boolean',['default'=>false]);
            $oTable->setPrimaryKey(['id']); $oTable->addIndex(['owner','deleted'],'hc_nav_tracks_owner');
            $bChanged=true;
        }
        if (!$oSchema->hasTable('hc_nav_track_acl')) {
            $oTable=$oSchema->createTable('hc_nav_track_acl');
            $oTable->addColumn('track_id','string',['length'=>40]);
            $oTable->addColumn('target_type','string',['length'=>8]);
            $oTable->addColumn('target_id','string',['length'=>64]);
            $oTable->addColumn('permission','string',['length'=>4]);
            $oTable->setPrimaryKey(['track_id','target_type','target_id']); $oTable->addIndex(['target_type','target_id'],'hc_nav_acl_target');
            $bChanged=true;
        }
        return $bChanged?$oSchema:null;
    }
}
