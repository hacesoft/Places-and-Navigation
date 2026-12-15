<?php
/** 2026-12-14 / 1.8.1: rozlišení fotografií a videí v indexu.
 * Předpony o objekt, a pole, fn funkce. */
declare(strict_types=1);
namespace OCA\HcNavigation\Migration;

use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

final class Version018001Date20261214150000 extends SimpleMigrationStep {
    /** Ze schématu instalátoru vrátí doplněný sloupec, existující záznamy zůstanou fotografiemi. */
    public function changeSchema(IOutput $oOutput,\Closure $fnSchema,array $aOptions): ?ISchemaWrapper {
        $oSchema=$fnSchema();
        $oTable=$oSchema->getTable('hc_nav_photo');
        if ($oTable->hasColumn('media_kind')) return null;
        $oTable->addColumn('media_kind','string',['length'=>8,'notnull'=>true,'default'=>'photo']);
        $oTable->addIndex(['account','media_kind','file_id'],'hc_nav_photo_kind');
        return $oSchema;
    }
}
