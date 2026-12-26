<?php
/* 2026-12-14 / 1.8.0: samostatná vrstva fotografií a její index. Předpony s text, n číslo, a pole, o objekt, h prvek či stream, b logická hodnota, fn funkce, m smíšený typ. */
/* 2026-12-03 / 1.0.1: Stálé názvy zdrojů a aktuální závislost Core. Maďarská notace: h = DOM prvek, o = objekt, s = řetězec, b = bool, a = pole, fn = funkce. */


declare(strict_types=1);

use OCP\Util;

// Nextcloud zajistí deterministické pořadí bez dynamického Guardu.
Util::addStyle('hc_shared_app_core', 'workspace');
Util::addStyle('hc_navigation', 'style');
Util::addScript('hc_shared_app_core', 'hc_shared_app_core');
Util::addScript('hc_navigation', 'core-lists-adapter');
// 2026-12-06 / 1.1.0: panel GPX před hlavním skriptem.
Util::addScript('hc_navigation', 'tracks');
// 2026-12-07 / 1.2.1: živá poloha před hlavním skriptem.
Util::addScript('hc_navigation', 'live-sampling');
Util::addScript('hc_navigation', 'live-location');
// 2026-12-08 / 1.3.0: samostatný modul soukromé historie.
Util::addScript('hc_navigation', 'location-history');
// 2026-12-08 / 1.5.0: rodinné členství před hlavním skriptem.
Util::addScript('hc_navigation', 'family');
Util::addScript('hc_navigation', 'photos');
Util::addScript('hc_navigation', 'route-follow');
Util::addScript('hc_navigation', 'transit');
Util::addScript('hc_navigation', 'czech-regions');
Util::addScript('hc_navigation', 'app');
?>
<div
    id="hc-navigation-app"
    data-app-name="<?php p($_['appName']); ?>"
    data-app-version="<?php p($_['appVersion']); ?>"
    data-user-id="<?php p($_['uid']); ?>"
    data-required-core-version="<?php p($_['requiredCoreVersion']); ?>"
    data-required-core-api-version="<?php p($_['requiredCoreApiVersion']); ?>"
    data-core-download-url="<?php p($_['coreDownloadUrl']); ?>"
>
    <p class="hc-navigation-bootstrap-status" role="status"><?php p($l->t('Starting application…')); ?></p>
</div>
