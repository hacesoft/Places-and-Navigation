<?php
// 2026-12-14 / 1.8.4: kontrola záložek nebo stavu více zdrojů. Předpony o objekt, h prvek, a pole, s text.
/* 2026-12-14 / 1.8.1: filtrace a zobrazení fotografií a videí. Předpony s text, n číslo, a pole, o objekt, h prvek, b logická hodnota, fn funkce. */
/* 2026-12-14 / 1.8.0: migrace fotek a zachování tabulek. Předpony o objekt, a pole, fn funkce. */
declare(strict_types=1);
/* 2026-12-11 / 1.7.5: regression for nullable invitation token on existing membership schema.
 * 2026-12-08 / 1.3.0: izolovaný test nativní migrace, žádná skutečná DB. Předpony o objekt, a pole, s text, b bool. */
namespace OCP\DB {interface ISchemaWrapper{}}
namespace OCP\Migration {interface IOutput{} class SimpleMigrationStep{}}
namespace {
require __DIR__.'/../src/lib/Migration/Version015002Date20261208150000.php';
require __DIR__.'/../src/lib/Migration/Version015003Date20261208160000.php';
require __DIR__.'/../src/lib/Migration/Version013000Date20261208090000.php';
require __DIR__.'/../src/lib/Migration/Version014000Date20261208110000.php';
require __DIR__.'/../src/lib/Migration/Version015000Date20261208130000.php';
require __DIR__.'/../src/lib/Migration/Version015001Date20261208140000.php';
/** Simulace tabulky pro kontrolu deklarovaných sloupců a indexů. */
final class Table {public array $aColumns=[],$aPrimary=[],$aIndexes=[];public function hasColumn(string $sName):bool{return isset($this->aColumns[$sName]);}public function addColumn(string $sName,string $sType,array $aOptions=[]):void{$this->aColumns[$sName]=[$sType,$aOptions];}public function setPrimaryKey(array $aColumns):void{$this->aPrimary=$aColumns;}public function addIndex(array $aColumns,string $sName):void{$this->aIndexes[$sName]=$aColumns;}}
/** Simuluje schéma obsahující již existující data. */
final class Schema implements \OCP\DB\ISchemaWrapper {public array $aTables=['hc_nav_live'=>['keep'=>true],'hc_nav_tracks'=>['keep'=>true]];public function hasTable(string $sName):bool{return isset($this->aTables[$sName]);}public function getTable(string $sName):Table{return $this->aTables[$sName];}public function createTable(string $sName):Table{return $this->aTables[$sName]=new Table();}}
/** Vynutí výsledek testu i s vypnutými PHP assertions. */
function check(bool $bOk,string $sName):void{if(!$bOk)throw new RuntimeException('FAIL '.$sName);echo "PASS: $sName\n";}
$oSchema=new Schema();$oOutput=new class implements \OCP\Migration\IOutput{};$oMigration=new \OCA\HcNavigation\Migration\Version013000Date20261208090000();$fnSchema=fn()=>$oSchema;
check($oMigration->changeSchema($oOutput,$fnSchema,[])===$oSchema,'migration adds new schema');check($oSchema->aTables['hc_nav_live']===['keep'=>true]&&$oSchema->aTables['hc_nav_tracks']===['keep'=>true],'existing tables unchanged');
$oConfig=$oSchema->aTables['hc_nav_hist_cfg'];$oPoints=$oSchema->aTables['hc_nav_hist_point'];check(count($oConfig->aColumns)===8&&$oConfig->aPrimary===['owner'],'configuration schema');check(count($oPoints->aColumns)===5&&$oPoints->aPrimary===['owner','captured_at']&&$oPoints->aIndexes['hc_nav_hist_exp']===['expires_at'],'history schema and indexes');check($oMigration->changeSchema($oOutput,$fnSchema,[])===null,'repeat migration does not replace tables');
$oAclMigration=new \OCA\HcNavigation\Migration\Version014000Date20261208110000();$aPrior=$oSchema->aTables;check($oAclMigration->changeSchema($oOutput,$fnSchema,[])===$oSchema,'ACL migration adds table');$oAcl=$oSchema->aTables['hc_nav_hist_acl'];check(count($oAcl->aColumns)===5&&$oAcl->aPrimary===['owner','recipient']&&$oAcl->aIndexes['hc_nav_hist_rec']===['recipient','expires_at'],'ACL schema and indexes');check(array_intersect_key($oSchema->aTables,$aPrior)===$aPrior,'all prior tables preserved');check($oAclMigration->changeSchema($oOutput,$fnSchema,[])===null,'repeat ACL migration no replacement');
$aPrior=$oSchema->aTables;$oFamily=new \OCA\HcNavigation\Migration\Version015000Date20261208130000();check($oFamily->changeSchema($oOutput,$fnSchema,[])===$oSchema,'family migration adds tables');check(array_intersect_key($oSchema->aTables,$aPrior)===$aPrior,'family migration preserves all prior tables');check($oSchema->aTables['hc_nav_family']->aPrimary===['id'],'family primary key');check($oSchema->aTables['hc_nav_family_mem']->aPrimary===['family_id','uid_key']&&$oSchema->aTables['hc_nav_family_mem']->aIndexes['hc_nav_fam_uid']===['uid_key'],'family membership keys');check($oFamily->changeSchema($oOutput,$fnSchema,[])===null,'family migration idempotent');
$aPrior=$oSchema->aTables;$oRelation=new \OCA\HcNavigation\Migration\Version015001Date20261208140000();check($oRelation->changeSchema($oOutput,$fnSchema,[])===$oSchema,'relation migration adds tables');check(array_intersect_key($oSchema->aTables,$aPrior)===$aPrior,'relation migration preserves prior tables');check($oSchema->aTables['hc_nav_family_rel']->aPrimary===['family_id','adult_key','child_key'],'relationship key');check($oSchema->aTables['hc_nav_family_age']->aPrimary===['uid_key']&&count($oSchema->aTables['hc_nav_family_age']->aColumns)===3,'private age schema');check($oRelation->changeSchema($oOutput,$fnSchema,[])===null,'relationship migration idempotent');
$aPrior=$oSchema->aTables;$oGrant=new \OCA\HcNavigation\Migration\Version015002Date20261208150000();check($oGrant->changeSchema($oOutput,$fnSchema,[])===$oSchema,'family history ACL adds table');check(array_intersect_key($oSchema->aTables,$aPrior)===$aPrior,'family history migration preserves prior tables');check($oSchema->aTables['hc_nav_fam_hist']->aPrimary===['family_id','adult_key','child_key']&&count($oSchema->aTables['hc_nav_fam_hist']->aColumns)===6,'family history ACL schema');check($oGrant->changeSchema($oOutput,$fnSchema,[])===null,'repeat family history migration no replacement');
// The previous fake live table held an opaque marker; model actual columns for this additive migration.
$oLiveTable=new Table();$oLiveTable->addColumn('owner','string',['length'=>64]);$oLiveTable->addColumn('sample','text');$oLiveTable->setPrimaryKey(['owner']);$oSchema->aTables['hc_nav_live']=$oLiveTable;$aPrior=$oSchema->aTables;unset($aPrior['hc_nav_live']);$aColumns=$oLiveTable->aColumns;
$oNew=new \OCA\HcNavigation\Migration\Version015003Date20261208160000();check($oNew->changeSchema($oOutput,$fnSchema,[])===$oSchema,'family live migration adds schema');check(array_intersect_key($oSchema->aTables,$aPrior)===$aPrior,'other tables preserved');check(array_intersect_key($oLiveTable->aColumns,$aColumns)===$aColumns&&$oLiveTable->aPrimary===['owner']&&$oLiveTable->aColumns['family_only'][1]['default']===0,'live migration preserves columns and defaults to ordinary');check($oSchema->aTables['hc_nav_fam_live']->aPrimary===['family_id','adult_key','child_key']&&count($oSchema->aTables['hc_nav_fam_live']->aColumns)===6,'session scope ACL schema');check($oNew->changeSchema($oOutput,$fnSchema,[])===null,'repeat family live migration no replacement');
require __DIR__.'/../src/lib/Migration/Version017004Date20261211070000.php';
$oMem=$oSchema->getTable('hc_nav_family_mem');$aBefore=$oMem->aColumns;$oInvite=new \OCA\HcNavigation\Migration\Version017004Date20261211070000();
check($oInvite->changeSchema($oOutput,$fnSchema,[])===$oSchema,'invitation migration adds nonce');check(array_intersect_key($oMem->aColumns,$aBefore)===$aBefore&&($oMem->aColumns['invite_token'][1]['notnull']??true)===false&&array_key_exists('default',$oMem->aColumns['invite_token'][1])&&$oMem->aColumns['invite_token'][1]['default']===null,'previous membership schema retained; existing rows can have NULL invitation token');check($oInvite->changeSchema($oOutput,$fnSchema,[])===null,'invitation migration idempotent');
require __DIR__.'/../src/lib/Migration/Version017006Date20261211180000.php';
$oDeviceMigration=new \OCA\HcNavigation\Migration\Version017006Date20261211180000();$aPrevious=$oLiveTable->aColumns;
check($oDeviceMigration->changeSchema($oOutput,$fnSchema,[])===$oSchema,'device registry migration adds column');check(array_intersect_key($oLiveTable->aColumns,$aPrevious)===$aPrevious&&$oLiveTable->aColumns['devices_json'][1]===['notnull'=>false,'default'=>null],'device registry nullable; existing live data preserved');check($oDeviceMigration->changeSchema($oOutput,$fnSchema,[])===null,'device registry migration idempotent');
require __DIR__.'/../src/lib/Migration/Version018000Date20261214130000.php';
$oPhotos=new \OCA\HcNavigation\Migration\Version018000Date20261214130000();
$aBefore=$oSchema->aTables;
check($oPhotos->changeSchema($oOutput,$fnSchema,[])===$oSchema,'photo migration');
check(count($oSchema->aTables)===count($aBefore)+3 && array_intersect_key($oSchema->aTables,$aBefore)===$aBefore,'existing tables preserved');
check($oPhotos->changeSchema($oOutput,$fnSchema,[])===null,'photo migration idempotent');
require __DIR__.'/../src/lib/Migration/Version018001Date20261214150000.php';
$oMedia=new \OCA\HcNavigation\Migration\Version018001Date20261214150000();
check($oMedia->changeSchema($oOutput,$fnSchema,[])===$oSchema,'media type added');
check($oMedia->changeSchema($oOutput,$fnSchema,[])===null,'media migration idempotent');

require __DIR__.'/../src/lib/Migration/Version018004Date20261214193000.php';
$oProgress=new \OCA\HcNavigation\Migration\Version018004Date20261214193000();
check($oProgress->changeSchema($oOutput,$fnSchema,[])===$oSchema,'progress columns added');
check($oProgress->changeSchema($oOutput,$fnSchema,[])===null,'progress migration idempotent');
}
