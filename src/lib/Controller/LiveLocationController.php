<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Controller;
/* 2026-12-11 / 1.7.6: vlastní zdroje polohy, autorizace a generace relace. */
use OCA\HcNavigation\Service\LiveLocationService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
/** 2026-12-08 / 1.5.3: rodinný start.
 * 2026-12-07 / 1.2.1: autentizované API bez cache, standardní ochrana CSRF. Předpony o objekt, fn callback, n číslo. Parametry veřejného API jsou smluvní. */
final class LiveLocationController extends Controller {
    /** Napojí službu, bez I/O. */
    public function __construct(IRequest $oRequest,private LiveLocationService $oService){parent::__construct('hc_navigation',$oRequest);}
    /** Převádí očekávané chyby na HTTP, citlivé odpovědi nesmí být cacheovány. */
    private function run(\Closure $fnAction): DataResponse {
        try{$oResponse=new DataResponse($fnAction());}catch(\InvalidArgumentException $oError){$oResponse=new DataResponse(['error'=>$oError->getMessage()],400);}catch(\RuntimeException $oError){if(!in_array($oError->getCode(),[403,409],true))throw $oError;$oResponse=new DataResponse(['error'=>$oError->getMessage()],$oError->getCode());}
        $oResponse->addHeader('Cache-Control','private, no-store');return $oResponse;
    }
    /** Vlastní nastavení a stav. */
    #[NoAdminRequired] public function settings(): DataResponse {return $this->run(fn()=> $this->oService->settings());}
    /** Změna vlastních příjemců a režimu, ukončí stávající relaci. */
    #[NoAdminRequired] public function configure(array $recipients=[],string $mode='dynamic',int $interval=30): DataResponse {return $this->run(fn()=> $this->oService->configure($recipients,$mode,$interval));}
    /** Zapnutí vlastní relace. */
    #[NoAdminRequired] public function start(bool $consent=false,array $recipients=[],string $device=''): DataResponse {return $this->run(fn()=> $this->oService->start($consent,$recipients,$device));}
    /** Výslovný start vlastní rodinné relace, pouze pro zvolené potvrzené vztahy. */
    #[NoAdminRequired] public function startFamily(bool $consent=false,array $relations=[],string $device=''): DataResponse {return $this->run(fn()=> $this->oService->startFamily($consent,$relations,$device));}
    /** Vypnutí vlastní relace. */
    #[NoAdminRequired] public function stop(string $token=''): DataResponse {return $this->run(fn()=> $this->oService->stop($token));}
    /** Nový vzorek vlastní relace. */
    #[NoAdminRequired] public function publish(string $token='',array $point=[]): DataResponse {return $this->run(fn()=> $this->oService->publish($token,$point));}
    /** Výslovné povolení zdroje na vlastním účtu. */
    #[NoAdminRequired] public function registerDevice(string $secret='',string $kind='desktop',bool $consent=false,string $name=''): DataResponse {return $this->run(fn()=> $this->oService->registerDevice($secret,$kind,$consent,$name));}
    /** Odvolání vlastního zdroje. */
    #[NoAdminRequired] public function revokeDevice(string $id=''): DataResponse {return $this->run(fn()=> $this->oService->revokeDevice($id));}
    /** Odpojení jedné stránky, nikoliv účtu. */
    #[NoAdminRequired] public function detachDevice(string $secret='',string $epoch='',string $page=''): DataResponse {return $this->run(fn()=> $this->oService->detachDevice($secret,$epoch,$page));}
    /** Vzorek autorizovaného zdroje aktuální relace. */
    #[NoAdminRequired] public function publishDevice(string $secret='',string $epoch='',string $page='',array $point=[]): DataResponse {return $this->run(fn()=> $this->oService->publishDevice($secret,$epoch,$page,$point));}
    /** Příchozí sdílení pouze pro přihlášený účet. */
    #[NoAdminRequired] public function incoming(): DataResponse {return $this->run(fn()=> ['items'=>$this->oService->incoming(),'serverNow'=>time()]);}
}
