<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Controller;
use OCA\HcNavigation\Service\FamilyService;
use OCA\HcNavigation\Service\LocationHistoryService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
/** 2026-12-11 / 1.7.4: native invitation POST actions and explicit resend.
 * 2026-12-10 / 1.7.1: přejmenování skupiny.
 * 2026-12-08 / 1.5.3: odvolání rodinné živé relace.
 * 2026-12-08 / 1.5.2: explicitní rodinná historie READ.
 * 2026-12-08 / 1.5.1: potvrzované vztahy bez GPS ACL.
 * 2026-12-08 / 1.5.0: autentizované rodinné členství, CSRF, bez cache. Předpony o objekt, fn callback. */
final class FamilyController extends Controller {
    /** Napojí doménovou službu. */
    public function __construct(IRequest $oRequest,private FamilyService $oService,private LocationHistoryService $oHistory){parent::__construct('hc_navigation',$oRequest);}
    /** Převádí očekávané chyby na HTTP; rodinné údaje bez cache. */
    private function run(\Closure $fnAction): DataResponse {try{$oResponse=new DataResponse($fnAction());}catch(\InvalidArgumentException $oError){$oResponse=new DataResponse(['error'=>$oError->getMessage()],400);}catch(\RuntimeException $oError){if(!in_array($oError->getCode(),[403,409],true))throw $oError;$oResponse=new DataResponse(['error'=>$oError->getMessage()],$oError->getCode());}$oResponse->addHeader('Cache-Control','private, no-store');return $oResponse;}
    /** Výhradně vlastní skupiny a pozvánky. */
    #[NoAdminRequired] public function index(): DataResponse {return $this->run(fn()=> $this->oService->index());}
    /** Založí skupinu. */
    #[NoAdminRequired] public function create(string $name=''): DataResponse {return $this->run(fn()=> $this->oService->create($name));}
    /** Přejmenuje vlastní skupinu. */
    #[NoAdminRequired] public function rename(string $id='',string $name=''): DataResponse {return $this->run(fn()=> $this->oService->rename($id,$name));}
    /** Pozve konkrétní účet. */
    #[NoAdminRequired] public function invite(string $id='',string $recipient=''): DataResponse {return $this->run(fn()=> $this->oService->invite($id,$recipient));}
    /** Owner explicitly resends an invitation, including legacy pending invitations. */
    #[NoAdminRequired] public function resend(string $id='',string $recipient=''): DataResponse {return $this->run(fn()=> $this->oService->invite($id,$recipient,true));}
    /** Accept directly from the bell, using the current invitation nonce and session CSRF. */
    #[NoAdminRequired] public function acceptNotification(string $id='',string $token=''): DataResponse {return $this->run(fn()=> $this->oService->accept($id,true,$token));}
    /** Decline directly from the bell; never removes accepted membership. */
    #[NoAdminRequired] public function declineNotification(string $id='',string $token=''): DataResponse {return $this->run(fn()=> $this->oService->leave($id,$token));}
    /** Přijme vlastní pozvánku. */
    #[NoAdminRequired] public function accept(string $id='',bool $consent=false): DataResponse {return $this->run(fn()=> $this->oService->accept($id,$consent));}
    /** Opustí skupinu nebo odmítne pozvánku. */
    #[NoAdminRequired] public function leave(string $id=''): DataResponse {return $this->run(fn()=> $this->oService->leave($id));}
    /** Odebere člena nebo pozvánku jako vlastník. */
    #[NoAdminRequired] public function revoke(string $id='',string $recipient=''): DataResponse {return $this->run(fn()=> $this->oService->revoke($id,$recipient));}
    /** Zruší vlastní skupinu po potvrzení. */
    #[NoAdminRequired] public function dissolve(string $id='',bool $consent=false): DataResponse {return $this->run(fn()=> $this->oService->dissolve($id,$consent));}
    /** Navrhne rodinný vztah, bez přístupu k poloze. */
    #[NoAdminRequired] public function proposeRelation(string $id='',string $child='',bool $consent=false): DataResponse {return $this->run(fn()=> $this->oService->proposeRelation($id,$child,$consent));}
    /** Potvrzení osloveným účtem, jeho vlastní datum narození. */
    #[NoAdminRequired] public function acceptRelation(string $id='',string $adult='',string $birth='',bool $consent=false): DataResponse {return $this->run(fn()=> $this->oService->acceptRelation($id,$adult,$birth,$consent));}
    /** Odvolání vztahu kteroukoli stranou. */
    #[NoAdminRequired] public function removeRelation(string $id='',string $adult='',string $child=''): DataResponse {return $this->run(fn()=> $this->oService->removeRelation($id,$adult,$child));}
    /** Dobrovolný READ grant vlastního již zaznamenaného období. */
    #[NoAdminRequired] public function shareHistory(string $id='',string $adult='',int $days=1,bool $consent=false): DataResponse {return $this->run(fn()=> $this->oService->shareHistory($id,$adult,$days,$consent));}
    /** Odvolání vztahového grantu kteroukoli stranou. */
    #[NoAdminRequired] public function revokeHistory(string $id='',string $adult='',string $child=''): DataResponse {return $this->run(fn()=> $this->oService->revokeHistory($id,$adult,$child));}
    /** Odvolá rodinné živé sdílení jedním z účastníků. */
    #[NoAdminRequired] public function revokeLive(string $id='',string $adult='',string $child=''): DataResponse {return $this->run(fn()=> $this->oService->revokeLive($id,$adult,$child));}
    /** Čtení výlučně v platném rodinném grantu. */
    #[NoAdminRequired] public function sharedHistory(string $id='',string $child='',int $before=0,int $days=30): DataResponse {return $this->run(fn()=> $this->oService->sharedHistory($id,$child,$before,$days,$this->oHistory));}
}
