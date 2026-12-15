<?php
/* 2026-12-15 / 1.8.11: souhrn fotografií a GPS. Předpony o objekt, a pole, s text, n číslo, b příznak, h prvek, fn funkce. */
/** 2026-12-14 / 1.8.1: omezené čtení metadat médií ze streamu Nextcloudu.
 * Předpony s text nebo bajty, n číslo, a pole, o objekt, h stream, b logická hodnota. */
declare(strict_types=1);
namespace OCA\HcNavigation\Service;

use OCP\Files\File;

final class MediaMetadata {
    public const IMAGES = [
        'jpg','jpeg','jpe','jfif','png','apng','webp','avif','heic','heif','hif','tif','tiff',
        'gif','bmp','jxl','dng','nef','nrw','arw','cr2','cr3','orf','rw2','raf','pef','srw',
    ];
    private const VIDEOS = [
        'mp4','m4v','mov','qt','3gp','3g2','mkv','webm','avi','mpg','mpeg','mts','m2ts','wmv','flv','ogv',
    ];

    /** Ze jména určí povolený typ souboru, u nepodporované přípony vrátí null. */
    public static function kind(string $sName): ?string {
        $sExt=strtolower(pathinfo($sName,PATHINFO_EXTENSION));
        if (in_array($sExt,self::IMAGES,true)) return 'photo';
        return in_array($sExt,self::VIDEOS,true)?'video':null;
    }

    /** Porovná příponu a MIME z Nextcloudu, připouští neznámý binární typ pro RAW. */
    public static function accepts(string $sName,string $sMime): bool {
        $sKind=self::kind($sName);
        if (!$sKind || in_array($sMime,['image/svg+xml','image/svg'],true)) return false;
        return str_starts_with($sMime,$sKind==='photo'?'image/':'video/')
            || $sMime==='application/octet-stream'
            || ($sKind==='video' && in_array($sMime,['application/mp4','application/ogg','application/x-matroska'],true));
    }

    /** Ověří souřadnice ve stupních a vrátí bod v mikro­stupních s časem v sekundách. */
    private static function point(float $nLat,float $nLon,int $nTime): ?array {
        if (!is_finite($nLat) || !is_finite($nLon) || abs($nLat)>90 || abs($nLon)>180) return null;
        return ['lat_e6'=>(int)round($nLat*1000000),'lon_e6'=>(int)round($nLon*1000000),'taken_at'=>$nTime];
    }

    /** Z časového údaje XMP nebo QuickTime získá čas v sekundách. Neplatný čas vrací jako nulu. */
    private static function date(string $sDate): int {
        if (!preg_match('/^\d{4}[-:]\d\d[-:]\d\d[T ]\d\d:\d\d:\d\d(?:\.\d{1,9})?(?:Z|[+-]\d\d:?\d\d)?$/D',$sDate)) return 0;
        $sDate=str_replace(':','-',substr($sDate,0,10)).substr($sDate,10);
        $nTime=strtotime($sDate);
        return $nTime===false?0:$nTime;
    }

    /** Ze značky XMP vrátí krátkou hodnotu atributu nebo prvku. Nespouští XML parser. */
    private static function tag(string $sPacket,string $sKey): string {
        return preg_match('~\b'.preg_quote($sKey,'~').'(?:\s*=\s*["\']|>)([^<"\'\x00]{1,80})~i',$sPacket,$aMatch)
            ?trim($aMatch[1]):'';
    }

    /** Z hodnoty XMP a směru osy vyčte desetinné stupně nebo stupně a minuty. */
    private static function degrees(string $sValue,string $sAxis): ?float {
        if (!preg_match('/^([+-]?\d{1,3}(?:\.\d+)?)(?:,\s*(\d{1,2}(?:\.\d+)?))?\s*([NSEW]?)$/iD',$sValue,$aMatch)) return null;
        $sRef=strtoupper($aMatch[3]);
        if (($sRef!=='' && !str_contains($sAxis,$sRef)) || (float)$aMatch[2]>=60) return null;
        $nValue=(float)$aMatch[1];
        if ($nValue<0 && $sRef===$sAxis[0]) return null;
        return (abs($nValue)+(float)$aMatch[2]/60)*(($nValue<0 || $sRef===$sAxis[1])?-1:1);
    }

    /** Z omezeného paketu XMP získá GPS a datum nebo null. Bez I/O. */
    private static function xmp(string $sBytes): ?array {
        $nStart=strpos($sBytes,'<x:xmpmeta');
        if ($nStart===false) $nStart=strpos($sBytes,'<rdf:RDF');
        if ($nStart===false) return null;
        $sPacket=substr($sBytes,$nStart,524288);
        $nLat=self::degrees(self::tag($sPacket,'exif:GPSLatitude'),'NS');
        $nLon=self::degrees(self::tag($sPacket,'exif:GPSLongitude'),'EW');
        if ($nLat===null || $nLon===null) return null;
        return self::point($nLat,$nLon,self::date(self::tag($sPacket,'exif:DateTimeOriginal')?:self::tag($sPacket,'xmp:CreateDate')));
    }

    /** Z vymezeného bloku vyhledá hlavičku TIFF uvnitř obrázku, vrátí metadata nebo null. */
    private static function image(string $sBytes): ?array {
        if (function_exists('exif_read_data')) {
            $nOffset=0;
            for ($nTry=0;$nTry<3 && $nOffset<strlen($sBytes);$nTry++) {
                if (!preg_match('/II\x2a\x00|MM\x00\x2a/',$sBytes,$aMatch,PREG_OFFSET_CAPTURE,$nOffset)) break;
                $nStart=$aMatch[0][1];
                $nOffset=$nStart+4;
                $hMemory=fopen('php://memory','w+b');
                try {
                    fwrite($hMemory,substr($sBytes,$nStart,1048576));
                    rewind($hMemory);
                    $aExif=@exif_read_data($hMemory,'GPS,EXIF,IFD0',true,false);
                    $aPoint=PhotoExif::decode($aExif?:[]);
                    if ($aPoint) return $aPoint;
                } finally { fclose($hMemory); }
            }
        }
        return self::xmp($sBytes);
    }

    /** Z časové hlavičky filmu nebo značky Matroska vrátí čas v sekundách, jinak nulu. */
    private static function movieTime(string $sBytes): int {
        if (str_contains($sBytes,'com.apple.quicktime.creationdate') &&
            preg_match('/data.{8}(\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(?:\.\d+)?(?:Z|[+-]\d\d:?\d\d))/s',$sBytes,$aMatch)) {
            return self::date($aMatch[1]);
        }
        if (preg_match('/mvhd([\x00\x01])\x00\x00\x00(.{8})/s',$sBytes,$aMatch)) {
            $nSeconds=unpack($aMatch[1]==="\x01"?'J':'N',$aMatch[2])[1];
            if ($nSeconds>0 && $nSeconds<253402300800) return $nSeconds-2082844800;
        }
        if (preg_match('/\x44\x61\x88(.{8})/s',$sBytes,$aMatch)) return 978307200+(int)(unpack('J',$aMatch[1])[1]/1e9);
        return 0;
    }

    /** Z QuickTime, 3GPP či Matrosky načte statickou polohu videa. Neodvozuje trasu. */
    public static function movie(string $sBytes): ?array {
        $nTime=self::movieTime($sBytes);
        $sIso='([+-]\d{2}(?:\.\d{1,12})?)([+-]\d{3}(?:\.\d{1,12})?)(?:[+-]\d+(?:\.\d+)?)?(?:/|\x00|$)';
        if (preg_match('~(?:\xa9xyz.{4}|LOCATION\x44\x87[\x80-\xfe])'.$sIso.'~is',$sBytes,$aMatch) ||
            (str_contains($sBytes,'com.apple.quicktime.location.ISO6709') &&
             preg_match('~data.{8}'.$sIso.'~s',$sBytes,$aMatch))) {
            return self::point((float)$aMatch[1],(float)$aMatch[2],$nTime);
        }
        if (preg_match('/loci\x00{4}.{2}[^\x00]{0,255}\x00[\x00-\x02](.{12})/s',$sBytes,$aMatch)) {
            $aValues=unpack('Nlon/Nlat/Nalt',$aMatch[1]);
            $nLon=$aValues['lon']; $nLat=$aValues['lat'];
            return self::point(($nLat>=2147483648?$nLat-4294967296:$nLat)/65536,
                ($nLon>=2147483648?$nLon-4294967296:$nLon)/65536,$nTime);
        }
        return self::xmp($sBytes);
    }

    /** Čte pouze začátek a u seekovatelných souborů i konec. Vrátí bod nebo null a uzavře stream. */
    public static function read(File $oFile): ?array {
        $sName=$oFile->getName();
        $bVideo=self::kind($sName)==='video';
        $bJpeg=!$bVideo && preg_match('/[.](?:jpg|jpeg|jpe|jfif)$/iD',$sName)===1;
        $hInput=$oFile->fopen('r');
        if (!is_resource($hInput)) throw new \RuntimeException('media_read');
        try {
            $nLimit=2097152;
            $sHead=stream_get_contents($hInput,$bJpeg?262144:$nLimit);
            if (!$sHead) return null;
            // U běžného JPEG končí metadata před začátkem komprimovaných dat.
            if ($bJpeg && str_starts_with($sHead,"\xff\xd8")) {
                if (!str_contains($sHead,"\xff\xda") && !feof($hInput)) {
                    $sHead.=stream_get_contents($hInput,$nLimit-strlen($sHead));
                }
                return self::image($sHead);
            }
            $aPoint=$bVideo?self::movie($sHead):self::image($sHead);
            if ($aPoint) return $aPoint;
            $nSize=$oFile->getSize();
            if ($nSize<=$nLimit || !stream_get_meta_data($hInput)['seekable']) return null;
            if (@fseek($hInput,max(0,$nSize-$nLimit),SEEK_SET)!==0) return null;
            $sTail=stream_get_contents($hInput,$nLimit);
            if (!$sTail) return null;
            return $bVideo?self::movie($sTail):self::image($sTail);
        } finally { fclose($hInput); }
    }
}
