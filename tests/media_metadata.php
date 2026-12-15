<?php
/** 2026-12-14 / 1.8.1: regresní zkoušky metadat obrázků a videí.
 * Předpony o objekt, a pole, s text, n číslo, b logická hodnota, h stream. */
declare(strict_types=1);
namespace OCP\Files { interface File {} }
namespace {
use OCA\HcNavigation\Service\MediaMetadata;
require __DIR__.'/../src/lib/Service/MediaMetadata.php';
require __DIR__.'/../src/lib/Service/PhotoExif.php';

/** Vyhodnotí podmínku s názvem a vypíše úspěch nebo přeruší test. */
function verifyMedia(bool $bOk,string $sName): void {
    if (!$bOk) throw new RuntimeException('FAIL '.$sName);
    echo "PASS: $sName\n";
}

final class MediaFixture implements \OCP\Files\File {
    /** Přijme jméno a obsah souboru v paměti, bez zápisu na disk. */
    public function __construct(private string $sName,private string $sData) {}
    /** Vrací jméno testovaného média bez čtení disku. */
    public function getName(): string {return $this->sName;}
    /** Vrací počet bajtů dat v paměti. */
    public function getSize(): int {return strlen($this->sData);}
    /** Pro požadovaný režim vrátí nový testovací stream s obsahem. */
    public function fopen(string $sMode) {
        $hFile=fopen('php://memory','w+b');
        fwrite($hFile,$this->sData);
        rewind($hFile);
        return $hFile;
    }
}
$sXmp='<x:xmpmeta><rdf:Description exif:GPSLatitude="49,12N" exif:GPSLongitude="16,36E" xmp:CreateDate="2026-12-14T10:00:00+01:00"/></x:xmpmeta>';
$aPoint=MediaMetadata::read(new MediaFixture('test.webp',$sXmp));
verifyMedia($aPoint===['lat_e6'=>49200000,'lon_e6'=>16600000,'taken_at'=>strtotime('2026-12-14 09:00:00 UTC')],'XMP coordinates and time');
verifyMedia(MediaMetadata::read(new MediaFixture('a.png',str_replace('49,12N','90,61N',$sXmp)))===null,'bad XMP');
verifyMedia(!MediaMetadata::accepts('abc.mp4','text/html'),'invalid MIME');
verifyMedia(MediaMetadata::movie('no location')===null,'missing GPS');
verifyMedia(MediaMetadata::movie("\xa9xyz\0\0\0\0+98.21-016.34/")===null,'out of range');
$sIso='com.apple.quicktime.location.ISO6709'."data".str_repeat("\0",8).'-49.2000-016.6000+5.0/';
$aPoint=MediaMetadata::read(new MediaFixture('video.mov',str_repeat('x',4194304).$sIso));
verifyMedia($aPoint['lat_e6']===-49200000 && $aPoint['lon_e6']===-16600000,'QuickTime at end of stream');
foreach (array_slice($argv,1) as $sFile) {
    $aPoint=MediaMetadata::read(new MediaFixture(basename($sFile),file_get_contents($sFile)));
    verifyMedia($aPoint!==null && abs($aPoint['lat_e6']-49200000)<16 && abs($aPoint['lon_e6']-16600000)<16,'GPS '.basename($sFile));
    if (MediaMetadata::kind($sFile)==='video') verifyMedia($aPoint['taken_at']===strtotime('2026-12-14 09:00:00 UTC'),'time '.basename($sFile));
}
}
