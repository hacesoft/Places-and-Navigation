<?php
/**
 * 2026-12-06 / 1.1.8: izolovaný test zdroje verze bez Nextcloud cache.
 * Předpony o objekt, s text; pouze čte manifest a volá metodu kontroleru.
 */
namespace OCP\AppFramework { class Controller {} }
namespace {
    require __DIR__ . '/../src/lib/Controller/PageController.php';
    $oReflection = new ReflectionClass(\OCA\HcNavigation\Controller\PageController::class);
    $oController = $oReflection->newInstanceWithoutConstructor();
    $sVersion = $oReflection->getMethod('getDeployedVersion')->invoke($oController);
    $sExpected = json_decode(file_get_contents(__DIR__ . '/../package.json'), true)['version'];
    if ($sVersion !== $sExpected) {
        fwrite(STDERR, "FAIL: deployed version $sVersion != $sExpected\n");
        exit(1);
    }
    echo "PASS: deployed manifest version $sVersion (no AppManager/cache dependency)\n";
}
