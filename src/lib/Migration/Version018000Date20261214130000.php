<?php
/* 2026-12-15 / 1.8.12: názvy tabulek zapsané přímo pro kontrolu CP21. Předpony o objekt, fn funkce, a pole, b příznak. */
/* 2026-12-14 / 1.8.0: samostatná vrstva fotografií a její index. Předpony s text, n číslo, a pole, o objekt, h prvek či stream, b logická hodnota, fn funkce, m smíšený typ. */
declare(strict_types=1);
namespace OCA\HcNavigation\Migration;

use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

final class Version018000Date20261214130000 extends SimpleMigrationStep {

    //** -------------------------------------------------------------------
    /** Ze schématu a voleb instalátoru vytvoří pouze chybějící tabulky a vrátí změny bez zásahu do dat. */
    public function changeSchema(IOutput $oOutput, \Closure $fnSchema, array $aOptions): ?ISchemaWrapper {
        $oSchema = $fnSchema();
        $bChanged = false;
        if (!$oSchema->hasTable('hc_nav_source')) {
            $oTable = $oSchema->createTable('hc_nav_source');
            $oTable->addColumn('account', 'string', ['length' => 64]);
            $oTable->addColumn('uid', 'string', ['length' => 64]);
            $oTable->addColumn('folder', 'text', []);
            $oTable->addColumn('mount', 'string', ['length' => 255]);
            $oTable->addColumn('prefix', 'text', []);
            $oTable->addColumn('root_id', 'bigint', []);
            $oTable->addColumn('cursor_id', 'bigint', []);
            $oTable->addColumn('changed_at', 'bigint', []);
            $oTable->setPrimaryKey(['account']);
            $bChanged = true;
        }

        if (!$oSchema->hasTable('hc_nav_queue')) {
            $oTable = $oSchema->createTable('hc_nav_queue');
            $oTable->addColumn('file_id', 'bigint', []);
            $oTable->addColumn('stamp', 'string', ['length' => 32]);
            $oTable->setPrimaryKey(['file_id']);
            $bChanged = true;
        }

        if (!$oSchema->hasTable('hc_nav_photo')) {
            $oTable = $oSchema->createTable('hc_nav_photo');
            $oTable->addColumn('account', 'string', ['length' => 64]);
            $oTable->addColumn('file_id', 'bigint', []);
            $oTable->addColumn('relative_path', 'text', []);
            $oTable->addColumn('etag', 'string', ['length' => 255]);
            $oTable->addColumn('taken_at', 'bigint', []);
            $oTable->addColumn('lat_e6', 'integer', []);
            $oTable->addColumn('lon_e6', 'integer', []);
            $oTable->setPrimaryKey(['account', 'file_id']);
            $oTable->addIndex(['account', 'lat_e6', 'lon_e6'], 'hc_nav_photo_geo');
            $oTable->addIndex(['file_id'], 'hc_nav_photo_file');
            $bChanged = true;
        }

        return $bChanged ? $oSchema : null;
    }
}
