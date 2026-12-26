<?php
/* 2026-12-26 / 1.9.14: vrstvy hranic a stav přípravy mimo výřez mapy. */
/* 2026-12-15 / 1.8.9: volitelný zoom, časové meze médií a práce s cache. Předpony h prvek, s text, a pole, n číslo, o objekt, b příznak, fn funkce. */
/* 2026-12-14 / 1.8.3: karty, volba složky a Dashboard. Předpony s text, n číslo, a pole, o objekt, h prvek, b logická hodnota, fn funkce. */
/* 2026-12-14 / 1.8.0: samostatná vrstva fotografií a její index. Předpony s text, n číslo, a pole, o objekt, h prvek či stream, b logická hodnota, fn funkce, m smíšený typ. */
/* 2026-12-03 / 1.0.1: Vlastní admin endpoint About. Maďarská notace: h = DOM prvek, o = objekt, s = řetězec, b = bool, a = pole, fn = funkce. */

return [
    'routes' => [
        ['name'=>'transit#settings','url'=>'/api/transit/settings','verb'=>'GET'],
        ['name'=>'transit#save','url'=>'/api/transit/settings','verb'=>'PUT'],
        ['name'=>'transit#importFeed','url'=>'/api/transit/import','verb'=>'POST'],
        ['name'=>'transit#viewport','url'=>'/api/transit/viewport','verb'=>'GET'],
        ['name'=>'transit#preparation','url'=>'/api/transit/preparation','verb'=>'GET'],
        ['name'=>'page#czechRegions','url'=>'/api/map/czech-regions','verb'=>'GET'],
        ['name'=>'settings#saveCzechRegions','url'=>'/api/map/czech-regions','verb'=>'PUT'],
        ['name'=>'page#regions','url'=>'/api/map/regions/{country}','verb'=>'GET','requirements'=>['country'=>'[a-z]{2}']],
        ['name'=>'settings#saveRegions','url'=>'/api/map/regions/{country}','verb'=>'PUT','requirements'=>['country'=>'[a-z]{2}']],
        ['name'=>'settings#order','url'=>'/api/settings/order','verb'=>'GET'],
        ['name'=>'settings#saveOrder','url'=>'/api/settings/order','verb'=>'PUT'],
        ['name'=>'photo#folders','url'=>'/api/photos/folders','verb'=>'GET'],
        ['name'=>'photo#status','url'=>'/api/photos/status','verb'=>'GET'],
        ['name'=>'photo#configure','url'=>'/api/photos/configure','verb'=>'POST'],
        ['name'=>'photo#manage','url'=>'/api/photos/manage','verb'=>'POST'],
        ['name'=>'photo#period','url'=>'/api/photos/period','verb'=>'GET'],
        ['name'=>'photo#points','url'=>'/api/photos/points','verb'=>'GET'],
        // 2026-12-08 / 1.5.2: rodinná historie, samostatné READ ACL.
        // 2026-12-08 / 1.5.3: odvolání rodinné živé relace.
        ['name'=>'family#revokeLive','url'=>'/api/family/live/revoke','verb'=>'POST'],
        ['name'=>'family#shareHistory','url'=>'/api/family/history/share','verb'=>'POST'],
        ['name'=>'family#revokeHistory','url'=>'/api/family/history/revoke','verb'=>'POST'],
        ['name'=>'family#sharedHistory','url'=>'/api/family/history/points','verb'=>'GET'],
        // 2026-12-08 / 1.5.1: dobrovolné potvrzení vztahu, bez GPS ACL.
        ['name'=>'family#proposeRelation','url'=>'/api/family/relation/propose','verb'=>'POST'],
        ['name'=>'family#acceptRelation','url'=>'/api/family/relation/accept','verb'=>'POST'],
        ['name'=>'family#removeRelation','url'=>'/api/family/relation/remove','verb'=>'POST'],
        // 2026-12-08 / 1.5.0: potvrzené členství bez GPS oprávnění.
        ['name'=>'family#index','url'=>'/api/family','verb'=>'GET'],
        ['name'=>'family#create','url'=>'/api/family/create','verb'=>'POST'],
        ['name'=>'family#rename','url'=>'/api/family/rename','verb'=>'POST'],
        ['name'=>'family#invite','url'=>'/api/family/invite','verb'=>'POST'],
        // 2026-12-11 / 1.7.4: authenticated notification actions.
        ['name'=>'family#resend','url'=>'/api/family/resend','verb'=>'POST'],
        ['name'=>'family#acceptNotification','url'=>'/api/family/invitation/{id}/{token}/accept','verb'=>'POST'],
        ['name'=>'family#declineNotification','url'=>'/api/family/invitation/{id}/{token}/decline','verb'=>'POST'],
        ['name'=>'family#accept','url'=>'/api/family/accept','verb'=>'POST'],
        ['name'=>'family#leave','url'=>'/api/family/leave','verb'=>'POST'],
        ['name'=>'family#revoke','url'=>'/api/family/revoke','verb'=>'POST'],
        ['name'=>'family#dissolve','url'=>'/api/family/dissolve','verb'=>'POST'],

        // 2026-12-07 / 1.2.1: explicitní sdílení živé polohy.
        ['name'=>'liveLocation#settings','url'=>'/api/live/settings','verb'=>'GET'],
        ['name'=>'liveLocation#configure','url'=>'/api/live/settings','verb'=>'PUT'],
        ['name'=>'liveLocation#startFamily','url'=>'/api/live/start-family','verb'=>'POST'],
        ['name'=>'liveLocation#start','url'=>'/api/live/start','verb'=>'POST'],
        ['name'=>'liveLocation#stop','url'=>'/api/live/stop','verb'=>'POST'],
        ['name'=>'liveLocation#publish','url'=>'/api/live/position','verb'=>'PUT'],
        // 2026-12-11 / 1.7.6: zdroje polohy jednoho účtu.
        ['name'=>'liveLocation#registerDevice','url'=>'/api/live/devices/register','verb'=>'POST'],
        ['name'=>'liveLocation#revokeDevice','url'=>'/api/live/devices/revoke','verb'=>'POST'],
        ['name'=>'liveLocation#detachDevice','url'=>'/api/live/devices/detach','verb'=>'POST'],
        ['name'=>'liveLocation#publishDevice','url'=>'/api/live/devices/position','verb'=>'PUT'],
        ['name'=>'liveLocation#incoming','url'=>'/api/live/incoming','verb'=>'GET'],

        // 2026-12-08 / 1.3.0: soukromý záznam a historie bez cizích owner ID.
        ['name'=>'locationHistory#settings','url'=>'/api/history/settings','verb'=>'GET'],
        ['name'=>'locationHistory#configure','url'=>'/api/history/settings','verb'=>'PUT'],
        ['name'=>'locationHistory#start','url'=>'/api/history/start','verb'=>'POST'],
        ['name'=>'locationHistory#stop','url'=>'/api/history/stop','verb'=>'POST'],
        ['name'=>'locationHistory#publish','url'=>'/api/history/position','verb'=>'PUT'],
        ['name'=>'locationHistory#history','url'=>'/api/history/points','verb'=>'GET'],
        // 2026-12-08 / 1.4.0: explicitní časově omezené READ sdílení historie.
        ['name'=>'locationHistory#sharing','url'=>'/api/history/sharing','verb'=>'GET'],
        ['name'=>'locationHistory#share','url'=>'/api/history/sharing','verb'=>'POST'],
        ['name'=>'locationHistory#revoke','url'=>'/api/history/revoke','verb'=>'POST'],
        ['name'=>'locationHistory#incoming','url'=>'/api/history/incoming','verb'=>'GET'],
        ['name'=>'locationHistory#sharedHistory','url'=>'/api/history/shared','verb'=>'GET'],
        ['name'=>'locationHistory#clear','url'=>'/api/history/clear','verb'=>'POST'],

        ['name'=>'track#index','url'=>'/api/tracks','verb'=>'GET'],
        ['name'=>'track#create','url'=>'/api/tracks','verb'=>'POST'],
        ['name'=>'track#visibility','url'=>'/api/tracks/visibility','verb'=>'PUT'],
        ['name'=>'track#export','url'=>'/api/tracks/export','verb'=>'POST'],
        ['name'=>'track#file','url'=>'/api/tracks/{id}/file','verb'=>'GET'],
        ['name'=>'track#rename','url'=>'/api/tracks/{id}','verb'=>'PUT'],
        ['name'=>'track#remove','url'=>'/api/tracks/{id}','verb'=>'DELETE'],
        ['name'=>'track#shares','url'=>'/api/tracks/{id}/shares','verb'=>'GET'],
        ['name'=>'track#share','url'=>'/api/tracks/{id}/shares','verb'=>'PUT'],

        ['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],
        ['name'=>'aboutPreference#save','url'=>'/api/about/visibility','verb'=>'PUT'],
        ['name' => 'geocoding#search', 'url' => '/api/geocoding/search', 'verb' => 'GET'],
        ['name' => 'picker#search', 'url' => '/api/picker', 'verb' => 'GET'],
        ['name' => 'settings#get', 'url' => '/api/settings', 'verb' => 'GET'],
        ['name' => 'settings#save', 'url' => '/api/settings', 'verb' => 'PUT'],
    ],
];
