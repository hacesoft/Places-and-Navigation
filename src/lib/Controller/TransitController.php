<?php
/* 2026-12-26 / 1.9.14: stav přípravy dopravy celého účtu. */
/* 2026-12-25 / 1.9.12: osobní nastavení dopravy bez cache prohlížeče nebo proxy. */
/* 2026-12-25 / 1.9.9: ruční nový pokus pro stejný výřez dopravy. */
/* 2026-12-23 / 1.9.1: uživatelské zdroje a výřez veřejné dopravy.
 * Předpony o objekt, a pole, s text.
 */

declare(strict_types=1);

namespace OCA\HcNavigation\Controller;

use OCA\HcNavigation\AppInfo\Application;
use OCA\HcNavigation\Service\TransitService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\UserRateLimit;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

final class TransitController extends Controller {
    //** -------------------------------------------------------------------
    /** Připojí službu dopravy k přihlášené aplikaci. */
    public function __construct(IRequest $oRequest, private TransitService $oTransit) {
        parent::__construct(Application::APP_ID, $oRequest);
    }

    //** -------------------------------------------------------------------
    /** Vrátí katalog a volby aktuálního účtu. */
    #[NoAdminRequired]
    public function settings(): DataResponse {
        return new DataResponse($this->oTransit->settings(), 200, ['Cache-Control' => 'private, no-store']);
    }

    //** -------------------------------------------------------------------
    /** Uloží ověřený katalog a preference aktuálního účtu nebo vrátí chybu 400. */
    #[NoAdminRequired]
    public function save(array $preferences, array $keys = []): DataResponse {
        try {
            return new DataResponse($this->oTransit->save($preferences, $keys), 200, ['Cache-Control' => 'private, no-store']);
        } catch (\InvalidArgumentException $oError) {
            return new DataResponse(['error' => $oError->getMessage()], 400);
        }
    }

    //** -------------------------------------------------------------------
    /** Uloží vybraný datový soubor do Souborů aktuálního účtu. */
    #[NoAdminRequired]
    #[UserRateLimit(limit: 8, period: 60)]
    public function importFeed(): DataResponse {
        $aFile = $this->request->getUploadedFile('feed');
        if (($aFile['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($aFile['tmp_name'] ?? null)
            || !is_string($aFile['name'] ?? null) || !is_uploaded_file($aFile['tmp_name'])) {
            return new DataResponse(['error' => 'transit_upload_failed'], 400);
        }
        try {
            return new DataResponse($this->oTransit->importFeed($aFile['tmp_name'], (string)($aFile['name'] ?? '')), 201);
        } catch (\InvalidArgumentException $oError) {
            return new DataResponse(['error' => $oError->getMessage()], 400);
        } catch (\Throwable) {
            return new DataResponse(['error' => 'transit_upload_failed'], 503);
        }
    }

    //** -------------------------------------------------------------------
    /** Vrátí průběh zdrojů zapnutých na účtu včetně zdrojů mimo zobrazený výřez. */
    #[NoAdminRequired]
    #[UserRateLimit(limit: 30, period: 60)]
    public function preparation(): DataResponse {
        return new DataResponse(['sources' => $this->oTransit->preparation()], 200, ['Cache-Control' => 'private, no-store']);
    }

    //** -------------------------------------------------------------------
    /** Vrátí mapová data povolených regionů pro omezený výřez. */
    #[NoAdminRequired]
    #[UserRateLimit(limit: 48, period: 60)]
    public function viewport(string $bounds, string $layer = 'all', string $retry = ''): DataResponse {
        try {
            return new DataResponse($this->oTransit->viewport($bounds, $layer, $retry === '1'), 200, ['Cache-Control' => 'private, no-store']);
        } catch (\InvalidArgumentException) {
            return new DataResponse(['error' => 'invalid_transit_bounds'], 400);
        }
    }
}
