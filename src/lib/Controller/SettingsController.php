<?php
/* 2026-12-14 / 1.8.3: karty, volba složky a Dashboard. Předpony s text, n číslo, a pole, o objekt, h prvek, b logická hodnota, fn funkce. */

declare(strict_types=1);
namespace OCA\HcNavigation\Controller;

use OCA\HcNavigation\AppInfo\Application;
use OCA\HcNavigation\Service\SettingsService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

class SettingsController extends Controller {
    public function __construct(IRequest $request, private SettingsService $service) { parent::__construct(Application::APP_ID, $request); }
    /** Bez vstupu vrátí pořadí karet přihlášeného uživatele pro Dashboard. */
    #[NoAdminRequired]
    public function order(): DataResponse {
        return new DataResponse(['order'=>$this->service->order()],200,['Cache-Control'=>'private, no-store']);
    }

    /** Přijme seznam karet, uloží jej pouze aktuálnímu účtu a vrátí výsledek nebo 400. */
    #[NoAdminRequired]
    public function saveOrder(array $order): DataResponse {
        try {return new DataResponse(['order'=>$this->service->saveOrder($order)]);}
        catch (\InvalidArgumentException $oError) {return new DataResponse(['error'=>'invalid_order'],400);}
    }

    #[NoAdminRequired]
    public function get(string $namespace = SettingsService::NAMESPACE): DataResponse {
        if ($namespace !== SettingsService::NAMESPACE) return new DataResponse(['error' => 'invalid_namespace'], 400);
        return new DataResponse(['values' => $this->service->load()]);
    }
    #[NoAdminRequired]
    public function save(string $namespace = SettingsService::NAMESPACE, array $values = []): DataResponse {
        if ($namespace !== SettingsService::NAMESPACE) return new DataResponse(['error' => 'invalid_namespace'], 400);
        try { return new DataResponse(['values' => $this->service->validateAndSave($values)]); }
        catch (\InvalidArgumentException $oError) { return new DataResponse(['error' => $oError->getMessage()], 400); }
    }
}
