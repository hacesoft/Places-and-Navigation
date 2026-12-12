<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Service;
use OCP\Notification\IManager;
use Psr\Log\LoggerInterface;
/** 2026-12-11 / 1.7.4: native invitation notifications. Prefixes: o object, s string, b bool, a array. */
final class GroupNotifications {
    /** Inject public Nextcloud notification manager; no database or location access. */
    public function __construct(private IManager $oManager,private LoggerInterface $oLogger){}
    /** Send a committed invitation or response. Failure never reverses the membership transaction. */
    public function send(string $sUser,string $sType,string $sToken,array $aParameters): bool {
        try {
            $oNotice=$this->oManager->createNotification();
            $oNotice->setApp('hc_navigation')->setUser($sUser)->setDateTime(new \DateTime())->setObject($sType,$sToken)->setSubject($sType,$aParameters);
            $this->oManager->notify($oNotice);return true;
        }catch(\Throwable $oError){$this->oLogger->warning('hc_navigation: group notification delivery failed',['exception'=>$oError]);return false;}
    }
    /** Remove exactly one invitation from the invitee's notification list. */
    public function clear(string $sUser,string $sToken): void {
        if($sToken==='')return;
        try{$oNotice=$this->oManager->createNotification();$oNotice->setApp('hc_navigation')->setUser($sUser)->setObject('group_invite',$sToken);$this->oManager->markProcessed($oNotice);}
        catch(\Throwable $oError){$this->oLogger->warning('hc_navigation: group notification cleanup failed',['exception'=>$oError]);}
    }
}
