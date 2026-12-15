<?php
/* 2026-12-14 / 1.8.3: karty, volba složky a Dashboard. Předpony s text, n číslo, a pole, o objekt, h prvek, b logická hodnota, fn funkce. */
/* 2026-12-14 / 1.8.0: samostatná vrstva fotografií a její index. Předpony s text, n číslo, a pole, o objekt, h prvek či stream, b logická hodnota, fn funkce, m smíšený typ. */
/* 2026-12-11 / 1.7.6: interní historie vybraného zdroje účtu. */
/* 2026-12-11 / 1.7.4: native notifier registration and explicit service wiring. */
/* 2026-12-08 / 1.5.5: registrace úklidu živé polohy odstraněného účtu. */
/* 2026-12-08 / 1.5.0: úklid rodinného členství odstraněného účtu. */
/* 2026-12-08 / 1.3.0: registrace úklidu historie odstraněného účtu. */
/* 2026-12-06 / 1.1.7: odstraněna duplicitní verze; autoritativní info.xml. */
/* 2026-12-03 / 1.0.1: Stálé názvy zdrojů a aktuální závislost Core. Maďarská notace: h = DOM prvek, o = objekt, s = řetězec, b = bool, a = pole, fn = funkce. */


declare(strict_types=1);
namespace OCA\HcNavigation\AppInfo;

use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

class Application extends App implements IBootstrap {
    public const APP_ID = 'hc_navigation';
    public function __construct() { parent::__construct(self::APP_ID); }
    /** Vstup: registrační kontext Nextcloudu; bez návratové hodnoty; registruje posluchače odstranění účtu. */
    public function register(IRegistrationContext $context): void {
        $context->registerDashboardWidget(\OCA\HcNavigation\Dashboard\NavigationWidget::class);
        $context->registerEventListener(\OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent::class,\OCA\HcNavigation\Listener\NavigationStyleListener::class);
        foreach ([
            \OCP\Files\Events\Node\NodeCreatedEvent::class,
            \OCP\Files\Events\Node\NodeWrittenEvent::class,
            \OCP\Files\Events\Node\NodeRenamedEvent::class,
            \OCP\Files\Events\Node\NodeDeletedEvent::class,
            \OCP\User\Events\UserDeletedEvent::class
        ] as $sEvent) {
            $context->registerEventListener($sEvent,\OCA\HcNavigation\Listener\PhotoListener::class);
        }
        $context->registerService(\OCA\HcNavigation\Service\LiveLocationService::class,static function($oContainer){return new \OCA\HcNavigation\Service\LiveLocationService($oContainer->get(\OCP\IDBConnection::class),$oContainer->get(\OCP\IUserSession::class),$oContainer->get(\OCP\IUserManager::class),$oContainer->get(\OCP\IGroupManager::class),$oContainer->get(\OCP\Lock\ILockingProvider::class),$oContainer->get(\OCP\Share\IManager::class),$oContainer->get(\OCA\HcNavigation\Service\FamilyService::class),$oContainer->get(\OCA\HcNavigation\Service\LocationHistoryService::class),$oContainer->get(\OCP\IConfig::class));});$context->registerNotifierService(\OCA\HcNavigation\Notification\Notifier::class);$context->registerService(\OCA\HcNavigation\Service\FamilyService::class,static function($oContainer){return new \OCA\HcNavigation\Service\FamilyService($oContainer->get(\OCP\IDBConnection::class),$oContainer->get(\OCP\IUserSession::class),$oContainer->get(\OCP\IUserManager::class),$oContainer->get(\OCP\IGroupManager::class),$oContainer->get(\OCP\Share\IManager::class),$oContainer->get(\OCP\Lock\ILockingProvider::class),$oContainer->get(\OCA\HcNavigation\Service\GroupNotifications::class));});$context->registerEventListener(\OCP\User\Events\UserDeletedEvent::class,\OCA\HcNavigation\Listener\HistoryUserDeletedListener::class);$context->registerEventListener(\OCP\User\Events\UserDeletedEvent::class,\OCA\HcNavigation\Listener\FamilyUserDeletedListener::class);$context->registerEventListener(\OCP\User\Events\UserDeletedEvent::class,\OCA\HcNavigation\Listener\LiveUserDeletedListener::class);}
    public function boot(IBootContext $context): void {}
}
