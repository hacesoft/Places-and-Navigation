<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Listener;
use OCA\HcNavigation\Service\LiveLocationService;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\User\Events\UserDeletedEvent;
/** Úklid živého sdílení. 2026-12-08 / 1.5.5: nativní událost odstranění účtu. Předpony o objekt. */
final class LiveUserDeletedListener implements IEventListener {
    /** Vstup: serverová služba; bez I/O, inicializuje závislost. */
    public function __construct(private LiveLocationService $oService) {}
    /** Vstup: nativní událost; bez návratové hodnoty; odstraní živé údaje pouze při odstranění účtu. */
    public function handle(Event $oEvent): void {if($oEvent instanceof UserDeletedEvent)$this->oService->deleteAccount($oEvent->getUser()->getUID());}
}
