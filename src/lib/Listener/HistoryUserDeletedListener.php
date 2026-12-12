<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Listener;
use OCA\HcNavigation\Service\LocationHistoryService;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\User\Events\UserDeletedEvent;
/** 2026-12-08 / 1.3.0: odstranění historie zrušeného účtu. Předpony o objekt. */
final class HistoryUserDeletedListener implements IEventListener {
    /** Napojí serverovou službu. */
    public function __construct(private LocationHistoryService $oService) {}
    /** Odstraňuje pouze data účtu z nativní události, nikoliv z klientského API. */
    public function handle(Event $oEvent): void {if($oEvent instanceof UserDeletedEvent)$this->oService->deleteAccount($oEvent->getUser()->getUID());}
}
