<?php
/* 2026-12-14 / 1.8.3: test uložení a odmítnutí duplicit v pořadí karet. Předpony a pole, o objekt. */
/** 2026-12-06 / 1.1.13: izolovaný test procentuálních preferencí.
 * Předpony: a pole, s řetězec, o objekt, b bool. Bez skutečného Nextcloudu. */
namespace OCP {
    interface IConfig {}
    interface IL10N {}
    interface IUserSession {}
}
// Lokální PHP nemusí mít mbstring; test používá pouze prázdnou ASCII URL.
namespace OCA\HcNavigation\Service {
    /** Testovací náhrada výhradně pro prázdnou URL, jiný vstup odmítne. */
    function mb_substr(string $sValue,int $nStart,int $nLength): string {
        if (function_exists('\\mb_substr')) return \mb_substr($sValue,$nStart,$nLength);
        if ($sValue !== '') throw new \RuntimeException('Test requires mbstring for nonempty URL');
        return '';
    }
}
namespace OCA\HcNavigation\AppInfo { class Application { const APP_ID='hc_navigation'; } }
namespace {
    require __DIR__.'/../src/lib/Service/SettingsService.php';
    $oConfig = new class implements \OCP\IConfig {
        public array $aValues = ['track_card_width'=>'1100','track_card_height'=>'900'];
        /** Vrátí hodnotu nebo výchozí hodnotu; žádné I/O. */
        public function getUserValue($sUid,$sApp,$sKey,$sDefault) { return $this->aValues[$sKey] ?? $sDefault; }
        /** Zapíše hodnotu do izolovaného pole. */
        public function setUserValue($sUid,$sApp,$sKey,$sValue): void { $this->aValues[$sKey]=$sValue; }
    };
    $oSession = new class implements \OCP\IUserSession {
        /** Vrátí syntetického uživatele. */
        public function getUser() { return new class { /** Vrátí testovací identifikátor. */ public function getUID(): string { return 'test'; } }; }
    };
    $oL10n = new class implements \OCP\IL10N {};
    $oService = new \OCA\HcNavigation\Service\SettingsService($oConfig,$oSession,$oL10n);
    /** Ukončí test s nenulovým kódem při selhání. */
    function checkResult(bool $bOk,string $sLabel): void { if (!$bOk) { fwrite(STDERR,"FAIL: $sLabel\n");exit(1); } echo "PASS: $sLabel\n"; }
    $aOrder=['photos','tracks','people','places'];
    $oService->saveOrder($aOrder);
    try { $oService->saveOrder(['photos','photos','people','places']);checkResult(false,'duplicate order'); }
    catch (\InvalidArgumentException $oError) {checkResult($oService->order()===$aOrder,'order persisted, duplicates refused');}
    $aSettings=$oService->load();
    checkResult($aSettings['trackChartAxis']==='time' && $aSettings['trackChartLayout']==='combined' && !$aSettings['trackChartShowBreaks'] && $aSettings['trackChartHistogram']==='Speed','chart defaults');
    $aSettings=$oService->validateAndSave(['trackChartAxis'=>'distance','trackChartLayout'=>'separate','trackChartShowBreaks'=>true,'trackChartHistogram'=>'Temperature']);
    checkResult($aSettings['trackChartAxis']==='distance' && $aSettings['trackChartLayout']==='separate' && $aSettings['trackChartShowBreaks'] && $aSettings['trackChartHistogram']==='Temperature','chart preferences saved');
    $aSettings=$oService->validateAndSave(['trackChartAxis'=>'invalid','trackChartShowBreaks'=>'false']);
    checkResult($aSettings['trackChartAxis']==='distance' && $aSettings['trackChartShowBreaks'],'invalid chart preferences ignored');
    checkResult($aSettings['trackCardWidthPercent']===null && $aSettings['trackCardWidth']===1100.0,'legacy settings remain readable');
    $aSettings=$oService->validateAndSave(['trackCardWidthPercent'=>100,'trackCardHeightPercent'=>73,'trackCardOpacity'=>85]);
    checkResult($aSettings['trackCardWidthPercent']===100.0 && $aSettings['trackCardHeightPercent']===73.0 && $aSettings['trackCardOpacity']===85.0,'new preferences saved and loaded');
    $aSettings=$oService->validateAndSave(['trackCardWidthPercent'=>1000,'trackCardHeightPercent'=>-1]);
    checkResult($aSettings['trackCardWidthPercent']===100.0 && $aSettings['trackCardHeightPercent']===20.0,'server clamps percentage limits');
    $aSettings=$oService->validateAndSave(['trackCardWidthPercent'=>'invalid']);
    checkResult($aSettings['trackCardWidthPercent']===100.0 && $aSettings['trackCardHeightPercent']===20.0 && $aSettings['trackCardWidth']===1100.0 && $aSettings['trackCardHeight']===900.0,'invalid or missing preferences do not overwrite saved or legacy values');
}
