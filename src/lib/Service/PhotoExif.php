<?php
/* 2026-12-14 / 1.8.0: samostatná vrstva fotografií a její index. Předpony s text, n číslo, a pole, o objekt, h prvek či stream, b logická hodnota, fn funkce, m smíšený typ. */
declare(strict_types=1);
namespace OCA\HcNavigation\Service;

use OCP\Files\File;

final class PhotoExif {
    /** Z trojice zlomků a směru vrátí mikro­stupně nebo null pro neplatnou souřadnici, bez zápisu. */
    private static function coordinate(mixed $mParts, string $sRef, string $sDirections): ?int {
        if (!is_array($mParts) || count($mParts)!==3 || strlen($sRef)!==1 || !str_contains($sDirections,$sRef)) return null;
        $nDegrees = 0.0;
        foreach (array_values($mParts) as $nIndex=>$sRatio) {
            if (!preg_match('~^(\d{1,10})/(\d{1,10})$~D',(string)$sRatio,$aMatch) || !(int)$aMatch[2]) return null;
            $nValue = (int)$aMatch[1]/(int)$aMatch[2];
            if ($nIndex && $nValue>=60) return null;
            $nDegrees += $nValue/(60**$nIndex);
        }
        if ($nDegrees>($sDirections==='NS'?90:180)) return null;
        return (int)round($nDegrees*($sRef===$sDirections[0]?1000000:-1000000));
    }

    /** Ze sekcí EXIF vrátí GPS a čas snímku. Bez zóny použije čas serveru, bez data nulu. */
    public static function decode(array $aData): ?array {
        $aGps = $aData['GPS'] ?? [];
        $nLat = self::coordinate($aGps['GPSLatitude']??null,$aGps['GPSLatitudeRef']??'','NS');
        $nLon = self::coordinate($aGps['GPSLongitude']??null,$aGps['GPSLongitudeRef']??'','EW');
        if ($nLat===null || $nLon===null) return null;
        $sDate = $aData['EXIF']['DateTimeOriginal']??$aData['IFD0']['DateTime']??'';
        $sOffset = $aData['EXIF']['OffsetTimeOriginal']??'';
        if (!preg_match('/^[+-]\d\d:\d\d$/D',$sOffset)) $sOffset='';
        $oTime = \DateTimeImmutable::createFromFormat('!Y:m:d H:i:s'.($sOffset?'P':''),$sDate.$sOffset);
        return ['lat_e6'=>$nLat,'lon_e6'=>$nLon,'taken_at'=>$oTime && $oTime->format('Y:m:d H:i:s')===$sDate?$oTime->getTimestamp():0];
    }

    /** Přečte nejvýše 1 MiB hlavičky JPEG přes Nextcloud a vrátí metadata. Streamy vždy uzavře. */
    public static function read(File $oFile): ?array {
        $hInput = $oFile->fopen('r');
        if (!is_resource($hInput)) throw new \RuntimeException('photo_read');
        $hBuffer = fopen('php://memory','w+b');
        try {
            stream_copy_to_stream($hInput,$hBuffer,1048576);
            rewind($hBuffer);
            return self::decode(@exif_read_data($hBuffer,'GPS,EXIF,IFD0',true,false) ?: []);
        } finally {
            fclose($hBuffer);
            fclose($hInput);
        }
    }
}
