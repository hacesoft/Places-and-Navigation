<?php
/* 2026-12-15 / 1.8.11: souhrn fotografií a GPS. Předpony o objekt, a pole, s text, n číslo, b příznak, h prvek, fn funkce. */
/* 2026-12-15 / 1.8.9: volitelný zoom, časové meze médií a práce s cache. Předpony h prvek, s text, a pole, n číslo, o objekt, b příznak, fn funkce. */
/* 2026-12-14 / 1.8.4: záložky, výběr více složek a živý stav. Předpony h prvek, s text, a pole, n číslo, o objekt, b příznak, fn funkce. */
/* 2026-12-14 / 1.8.3: karty, volba složky a Dashboard. Předpony s text, n číslo, a pole, o objekt, h prvek, b logická hodnota, fn funkce. */
/* 2026-12-14 / 1.8.1: filtrace a zobrazení fotografií a videí. Předpony s text, n číslo, a pole, o objekt, h prvek, b logická hodnota, fn funkce. */
/* 2026-12-14 / 1.8.0: samostatná vrstva fotografií a její index. Předpony s text, n číslo, a pole, o objekt, h prvek či stream, b logická hodnota, fn funkce, m smíšený typ. */
declare(strict_types=1);
namespace OCA\HcNavigation\Controller;

use OCA\HcNavigation\AppInfo\Application;
use OCA\HcNavigation\Service\PhotoIndex;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

final class PhotoController extends Controller {
    /** Naváže požadavek a službu indexu na aplikaci. Nemění data. */
    public function __construct(IRequest $oRequest,private PhotoIndex $oIndex) {
        parent::__construct(Application::APP_ID,$oRequest);
    }

    /** Zavolá službu a vrátí neveřejnou odpověď bez cest v chybových hláškách. */
    private function respond(\Closure $fnRequest): DataResponse {
        try { $oResponse=new DataResponse($fnRequest()); }
        catch (\Throwable $oError) {
            $nCode=in_array($oError->getCode(),[403,429],true)?$oError->getCode():400;
            $oResponse=new DataResponse(['error'=>'photo_request'],$nCode);
        }
        $oResponse->addHeader('Cache-Control','private, no-store');
        return $oResponse;
    }

    /** Pro cestu v účtu vrátí jen čitelné podsložky bez změny zdroje. */
    #[NoAdminRequired]
    public function folders(string $path=''): DataResponse {
        return $this->respond(fn()=>$this->oIndex->folders($path));
    }

    //** -------------------------------------------------------------------
    /** Podle příznaku ke stavu přidá souhrn fotografií pro aktuální účet. Nic nezapisuje. */
    #[NoAdminRequired]
    public function status(bool $summary=false): DataResponse {
        return $this->respond(fn()=>$this->oIndex->status($summary));
    }

    /** Uloží složku přihlášeného uživatele a vrátí nový stav. */
    #[NoAdminRequired]
    public function configure(string $folder='',?array $folders=null): DataResponse {
        return $this->respond(function () use ($folder,$folders) {
            $this->oIndex->configure($folders??($folder===''?[]:[$folder]));
            return $this->oIndex->status();
        });
    }

    /** Pouze správci provede požadovanou akci a vrátí aktuální stav indexu. */
    public function manage(string $action): DataResponse {
        return $this->respond(function () use ($action) {
            $this->oIndex->manage($action);
            return $this->oIndex->status();
        });
    }

    //** -------------------------------------------------------------------
    /** Podle druhu média vrátí časové meze čitelných souborů přihlášeného uživatele. Beze změn. */
    #[NoAdminRequired]
    public function period(string $kind='all'): DataResponse {
        return $this->respond(fn()=>$this->oIndex->period($kind));
    }

    //** -------------------------------------------------------------------
    /** Vrátí dostupné body ve výřezu a časovém intervalu za zadaným ID. Bez zápisu. */
    #[NoAdminRequired]
    public function points(float $south,float $north,float $west,float $east,int $from,int $to,int $after=0,string $subfolder='',string $kind='all',int $limit=100): DataResponse {
        return $this->respond(fn()=>$this->oIndex->points($south,$north,$west,$east,$from,$to,$after,$subfolder,$kind,$limit));
    }
}
