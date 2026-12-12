<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Listener;
use OCA\HcNavigation\Service\FamilyService;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\User\Events\UserDeletedEvent;
/** 2026-12-08 / 1.5.0: odstranění rodinného členství zrušeného účtu. Předpony o objekt. */
final class FamilyUserDeletedListener implements IEventListener {
    /** Napojí serverovou službu. */
    public function __construct(private FamilyService $oService){}
    /** Úklid pouze z nativní události odstranění účtu. */
    public function handle(Event $oEvent): void {if($oEvent instanceof UserDeletedEvent)$this->oService->deleteAccount($oEvent->getUser()->getUID());}
}
