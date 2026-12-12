<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Migration;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
/** 2026-12-11 / 1.7.5: allow NULL for existing memberships; retry the rejected schema step.
 * 2026-12-11 / 1.7.4: per-invitation nonce, no data deletion. Prefixes o object, fn callback, a array. */
final class Version017004Date20261211070000 extends SimpleMigrationStep {
    /** Add a token for new invitations; existing members and old invitations need no token. */
    public function changeSchema(IOutput $oOutput,\Closure $fnSchema,array $aOptions): ?ISchemaWrapper {
        $oSchema=$fnSchema();$oTable=$oSchema->getTable('hc_nav_family_mem');
        if($oTable->hasColumn('invite_token'))return null;
        $oTable->addColumn('invite_token','string',['length'=>32,'default'=>null,'notnull'=>false]);return $oSchema;
    }
}
