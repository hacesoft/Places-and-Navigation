<?php
/** 2026-12-14 / 1.8.3: rychlé odkazy na karty Navigace. Předpona o označuje objekt. */
declare(strict_types=1);
namespace OCA\HcNavigation\Dashboard;

use OCA\HcNavigation\AppInfo\Application;
use OCP\Dashboard\IIconWidget;
use OCP\{IL10N,IURLGenerator,Util};

final class NavigationWidget implements IIconWidget {
    /** Přijme překladač a generátor odkazů, nemění data. */
    public function __construct(private IL10N $oL10n,private IURLGenerator $oUrls) {}
    /** Vrací stálý identifikátor bez vstupů a zápisu. */
    public function getId(): string {return Application::APP_ID;}
    /** Vrací lokalizovaný název bez vstupů a zápisu. */
    public function getTitle(): string {return $this->oL10n->t('Places & Navigation');}
    /** Vrací výchozí pořadí bez vstupů a zápisu. */
    public function getOrder(): int {return 35;}
    /** Vrací třídu ikony bez vstupů a zápisu. */
    public function getIconClass(): string {return 'icon-hc-navigation-dashboard';}
    /** Vrací absolutní adresu barevného náhledu bez vstupů a zápisu. */
    public function getIconUrl(): string {
        return $this->oUrls->getAbsoluteURL($this->oUrls->linkTo(Application::APP_ID,'img/app.png'));
    }
    /** Vrací odkaz do aplikace bez vstupů a zápisu. */
    public function getUrl(): ?string {return $this->oUrls->linkToRoute('hc_navigation.page.index');}
    /** Bez vstupů registruje skript a styl na Dashboardu, nic nevrací. */
    public function load(): void {
        Util::addScript(Application::APP_ID,'dashboard');
        Util::addStyle(Application::APP_ID,'navigation');
    }
}
