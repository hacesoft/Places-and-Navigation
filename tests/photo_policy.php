<?php
// 2026-12-14 / 1.8.4: kontrola záložek nebo stavu více zdrojů. Předpony o objekt, h prvek, a pole, s text.
/* 2026-12-14 / 1.8.1: filtrace a zobrazení fotografií a videí. Předpony s text, n číslo, a pole, o objekt, h prvek, b logická hodnota, fn funkce. */
declare(strict_types=1);
/** 2026-12-14 / 1.8.0: test JPEG, hranic zdroje a odmítnutí správy mimo Nextcloud.
 * Předpony o objekt, h stream, a pole, s text, n číslo, b logická hodnota. */
namespace OCA\HcNavigation\AppInfo { class Application {public const APP_ID='hc_navigation';} }
namespace OCP { interface IDBConnection {} interface IUserSession {} interface IGroupManager {} interface IAppConfig {} }
namespace OCP\Files { interface IRootFolder {} interface File {} }
namespace OCP\Lock { interface ILockingProvider {} }
namespace Psr\Log { interface LoggerInterface {} }
namespace {
use OCA\HcNavigation\Service\{PhotoIndex,PhotoExif};
require __DIR__.'/../src/lib/Service/MediaMetadata.php';
require __DIR__.'/../src/lib/Service/PhotoIndex.php';
require __DIR__.'/../src/lib/Service/PhotoExif.php';

/** Vyhodnotí podmínku s názvem, vypíše úspěch nebo přeruší test. */
function verify(bool $bOk,string $sName): void {
    if (!$bOk) throw new RuntimeException($sName);
    echo "PASS: $sName\n";
}

verify(PhotoIndex::paths(['/Media/Fotky','Videa','Videa'])===['Media/Fotky','Videa'],'multiple roots');
foreach ([['A','A/B'],['../A'],['A/@eaDir'],['/'],['A/B','A']] as $aInvalid) {
    try { PhotoIndex::paths($aInvalid);verify(false,'invalid folder accepted'); }
    catch (\InvalidArgumentException $oError) { verify(true,'invalid roots refused'); }
}
$aSource=['prefix'=>'files/Photos'];
verify(PhotoIndex::relative($aSource,'files/Photos/2026/test.JPG')==='2026/test.JPG','nested JPEG');
foreach (['files/Photos2/a.jpg','files/Photos/../a.jpg','files/Photos/@eaDir/a.jpg','files/Photos/a.svg','files/Photos/sub//a.jpg'] as $sPath) {
    verify(PhotoIndex::relative($aSource,$sPath)===null,'excluded '.$sPath);
}
foreach (['png','avif','tiff','heic','dng','webp','mp4','3gp','mkv','mov','webm'] as $sExt) {
    verify(PhotoIndex::relative($aSource,'files/Photos/a.'.$sExt)==='a.'.$sExt,'allowed '.$sExt);
}
$aGps=['GPSLatitude'=>['49/1','12/1','0/1'],'GPSLatitudeRef'=>'S','GPSLongitude'=>['16/1','36/1','0/1'],'GPSLongitudeRef'=>'W'];
$aMeta=PhotoExif::decode(['GPS'=>$aGps,'EXIF'=>['DateTimeOriginal'=>'2026:12:14 10:00:00','OffsetTimeOriginal'=>'+01:00']]);
verify($aMeta===['lat_e6'=>-49200000,'lon_e6'=>-16600000,'taken_at'=>strtotime('2026-12-14 09:00:00 UTC')],'signed GPS and offset');
foreach (['0/0','100/1','1/0','1.2'] as $sInvalid) {
    $aGps['GPSLatitude'][0]=$sInvalid;
    verify(PhotoExif::decode(['GPS'=>$aGps])===null,'invalid coordinate '.$sInvalid);
}
$oMock=new class implements \OCP\IDBConnection,\OCP\IUserSession,\OCP\IGroupManager,\OCP\IAppConfig,\OCP\Files\IRootFolder,\OCP\Lock\ILockingProvider,\Psr\Log\LoggerInterface {
    /** Vrátí aktuální testovací účet bez změny stavu. */
    public function getUser(): self {return $this;}
    /** Vrátí identifikátor simulované relace bez zápisu. */
    public function getUID(): string {return 'bob';}
    /** Pro jméno účtu vrací vždy běžná práva. */
    public function isAdmin(string $sUid): bool {return false;}
};
$oIndex=new PhotoIndex($oMock,$oMock,$oMock,$oMock,$oMock,$oMock,$oMock);
foreach (['run','pause','off','clear','rebuild'] as $sAction) {
    $nCode=0;
    try {$oIndex->manage($sAction);} catch (RuntimeException $oError) {$nCode=$oError->getCode();}
    verify($nCode===403,'deny '.$sAction);
}
if (isset($argv[1]) && is_file($argv[1])) {
    $oFile=new class implements \OCP\Files\File {
        /** Pro čtení otevře testovací JPEG ze vstupního argumentu a vrátí stream. */
        public function fopen(string $sMode) {return fopen($GLOBALS['argv'][1],$sMode);}
    };
    $aData=PhotoExif::read($oFile);
    verify($aData['lat_e6']===49200000 && $aData['lon_e6']===16600000,'EXIF stream fixture');
}
}
