<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Controller;
use OCA\HcNavigation\Service\LocationHistoryService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
/** 2026-12-08 / 1.4.0: samostatné READ ACL historie.
 * 2026-12-08 / 1.3.0: autentizované API bez cache, standardní ochrana CSRF. Předpony o objekt, fn callback, n číslo. Parametry veřejného API jsou smluvní. */
final class LocationHistoryController extends Controller {
    /** Napojí službu, bez I/O. */
    public function __construct(IRequest $oRequest,private LocationHistoryService $oService){parent::__construct('hc_navigation',$oRequest);}
    /** Převádí očekávané chyby na HTTP, citlivé odpovědi nesmí být cacheovány. */
    private function run(\Closure $fnAction): DataResponse {
        try{$oResponse=new DataResponse($fnAction());}catch(\InvalidArgumentException $oError){$oResponse=new DataResponse(['error'=>$oError->getMessage()],400);}catch(\RuntimeException $oError){if(!in_array($oError->getCode(),[403,409],true))throw $oError;$oResponse=new DataResponse(['error'=>$oError->getMessage()],$oError->getCode());}
        $oResponse->addHeader('Cache-Control','private, no-store');return $oResponse;
    }
    /** Vlastní předvolby a stav. */
    #[NoAdminRequired] public function settings(): DataResponse {return $this->run(fn()=> $this->oService->settings());}
    /** Změna předvoleb ukončí záznam. */
    #[NoAdminRequired] public function configure(string $mode='dynamic',int $interval=30,int $days=7): DataResponse {return $this->run(fn()=> $this->oService->configure($mode,$interval,$days));}
    /** Výslovný souhlas se soukromým záznamem. */
    #[NoAdminRequired] public function start(bool $consent=false,string $mode='dynamic',int $interval=30,int $days=7): DataResponse {return $this->run(fn()=> $this->oService->start($consent,$mode,$interval,$days));}
    /** Ukončí vlastní záznam. */
    #[NoAdminRequired] public function stop(string $token=''): DataResponse {return $this->run(fn()=> $this->oService->stop($token));}
    /** Přidá nový vlastní bod. */
    #[NoAdminRequired] public function publish(string $token='',array $point=[]): DataResponse {return $this->run(fn()=> $this->oService->publish($token,$point));}
    /** Stránkovaná vlastní historie. */
    #[NoAdminRequired] public function history(int $before=0,int $days=1): DataResponse {return $this->run(fn()=> $this->oService->history($before,$days));}
    /** Výslovně potvrzené smazání vlastní historie. */
    #[NoAdminRequired] public function clear(bool $consent=false): DataResponse {return $this->run(fn()=> $this->oService->clear($consent));}
    /** Vlastní aktivní sdílení historie. */
    #[NoAdminRequired] public function sharing(): DataResponse {return $this->run(fn()=> $this->oService->sharing());}
    /** Výslovný souhlas pro jednoho příjemce a existující období. */
    #[NoAdminRequired] public function share(string $recipient='',int $days=1,bool $consent=false): DataResponse {return $this->run(fn()=> $this->oService->share($recipient,$days,$consent));}
    /** Odvolání vlastního grantu. */
    #[NoAdminRequired] public function revoke(string $recipient=''): DataResponse {return $this->run(fn()=> $this->oService->revoke($recipient));}
    /** Seznam příchozích grantů, bez GPS bodů. */
    #[NoAdminRequired] public function incoming(): DataResponse {return $this->run(fn()=> $this->oService->incoming());}
    /** Čtení cizí historie výhradně v rozsahu platného READ grantu. */
    #[NoAdminRequired] public function sharedHistory(string $owner='',int $before=0,int $days=30): DataResponse {return $this->run(fn()=> $this->oService->sharedHistory($owner,$before,$days));}
}
