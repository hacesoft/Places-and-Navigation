<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Notification;
use OCA\HcNavigation\Service\FamilyService;
use OCP\Notification\INotifier;
use OCP\Notification\INotification;
use OCP\Notification\UnknownNotificationException;
use OCP\Notification\AlreadyProcessedException;
use OCP\L10N\IFactory;
use OCP\IURLGenerator;
/** 2026-12-11 / 1.7.4: native bell; localized POST actions. Prefixes: o object, s string, a array, b bool. */
final class Notifier implements INotifier {
    /** Inject public localization, URL and domain services. */
    public function __construct(private IFactory $oL10n,private IURLGenerator $oUrls,private FamilyService $oFamily){}
    /** Stable notification app identifier. */
    public function getID(): string {return 'hc_navigation';}
    /** Localized notification source name. */
    public function getName(): string {return $this->oL10n->get('hc_navigation')->t('Places & Navigation');}
    /** Prepare only our notifications; stale invitations disappear without granting access. */
    public function prepare(INotification $oNotice,string $sLanguage): INotification {
        if($oNotice->getApp()!=='hc_navigation')throw new UnknownNotificationException();
        $oL=$this->oL10n->get('hc_navigation',$sLanguage);$aParams=$oNotice->getSubjectParameters();$sToken=$oNotice->getObjectId();
        $sType=$oNotice->getSubject();
        if($sType==='group_invite'){
            $aGroup=$this->oFamily->notificationInvitation((string)($aParams['id']??''),$oNotice->getUser(),$sToken);
            if(!$aGroup)throw new AlreadyProcessedException();
            $oNotice->setParsedSubject($oL->t('%s invited you to the group %s.',[$aGroup['owner'],$aGroup['name']]))->setParsedMessage($oL->t('Group membership does not grant location access.'));
            foreach(['acceptNotification'=>'Accept group invitation','declineNotification'=>'Decline group invitation'] as $sRoute=>$sLabel){
                $oAction=$oNotice->createAction();$oAction->setLabel($sRoute)->setParsedLabel($oL->t($sLabel))->setLink($this->oUrls->linkToRouteAbsolute('hc_navigation.family.'.$sRoute,['id'=>$aGroup['id'],'token'=>$sToken]),'POST')->setPrimary($sRoute==='acceptNotification');$oNotice->addParsedAction($oAction);
            }
        }elseif(in_array($sType,['group_accepted','group_declined'],true)){
            $oNotice->setParsedSubject($oL->t($sType==='group_accepted'?'%s accepted your invitation to %s.':'%s declined your invitation to %s.',[(string)($aParams['actor']??''),(string)($aParams['name']??'')]));
        }else throw new UnknownNotificationException();
        return $oNotice->setLink($this->oUrls->linkToRouteAbsolute('hc_navigation.page.index'));
    }
}
