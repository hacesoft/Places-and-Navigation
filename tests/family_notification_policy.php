<?php
declare(strict_types=1);
/* 2026-12-11 / 1.7.5: legacy membership and pending invitation with NULL tokens.
 * 2026-12-11 / 1.7.4: isolated notification contract and membership regression. Prefixes s string, o object, a array, b bool, n number. */
namespace OCP\Notification {interface IManager{} interface INotification{} interface INotifier{} class UnknownNotificationException extends \RuntimeException{} class AlreadyProcessedException extends \RuntimeException{}}
namespace OCP\L10N {interface IFactory{}}
namespace Psr\Log {interface LoggerInterface{}}
namespace OCP {interface IURLGenerator{}}
namespace {
require __DIR__.'/location_history_policy.php';
require_once __DIR__.'/../src/lib/Service/GroupNotifications.php';
require_once __DIR__.'/../src/lib/Notification/Notifier.php';
final class NoticeAction {public string $sLabel='',$sLink='',$sMethod='';public bool $bPrimary=false;public function setLabel($s){return $this;}public function setParsedLabel($s){$this->sLabel=$s;return $this;}public function setLink($s,$m){$this->sLink=$s;$this->sMethod=$m;return $this;}public function setPrimary($b){$this->bPrimary=$b;return $this;}}
final class Notice implements \OCP\Notification\INotification {
 public string $sApp='',$sUser='',$sType='',$sToken='',$sSubject='',$sParsed='';public array $aParams=[],$aActions=[];
 public function setApp($s){$this->sApp=$s;return $this;}public function getApp(){return $this->sApp;}public function setUser($s){$this->sUser=$s;return $this;}public function getUser(){return $this->sUser;}public function setDateTime($o){return $this;}public function setObject($s,$t){$this->sType=$s;$this->sToken=$t;return $this;}public function getObjectId(){return $this->sToken;}public function setSubject($s,$a){$this->sSubject=$s;$this->aParams=$a;return $this;}public function getSubject(){return $this->sSubject;}public function getSubjectParameters(){return $this->aParams;}public function setParsedSubject($s){$this->sParsed=$s;return $this;}public function setParsedMessage($s){return $this;}public function setLink($s){return $this;}public function createAction(){return new NoticeAction();}public function addParsedAction($o){$this->aActions[]=$o;return $this;}
}
final class NoticeManager implements \OCP\Notification\IManager {public array $aNotices=[];public bool $bFail=false;public function createNotification(){return new Notice();}public function notify($o){if($this->bFail)throw new \RuntimeException('simulated unavailable');$this->aNotices[]=$o;}public function markProcessed($o){$this->aNotices=array_values(array_filter($this->aNotices,fn($n)=>!($n->sApp===$o->sApp&&$n->sUser===$o->sUser&&$n->sType===$o->sType&&$n->sToken===$o->sToken)));}}
final class NoticeLogger implements \Psr\Log\LoggerInterface{public int $nWarnings=0;public function warning($s,$a){$this->nWarnings++;}}
final class NoticeL10n implements \OCP\L10N\IFactory{public function get($s,$l=null){return $this;}public function t($s,$a=[]){return vsprintf($s,$a);}}
final class NoticeUrls implements \OCP\IURLGenerator{public function linkToRouteAbsolute($s,$a=[]){return 'https://nextcloud.test/'.$s.'/'.implode('/',$a);}}
$oDb=new FakeDb();$oSession=new FakeSession();$oUsers=new FakeUsers();$oShares=new FakeShares();$oManager=new NoticeManager();$oLogger=new NoticeLogger();
$oFamily=new \OCA\HcNavigation\Service\FamilyService($oDb,$oSession,$oUsers,new FakeGroups(),$oShares,new FakeLocks(),new \OCA\HcNavigation\Service\GroupNotifications($oManager,$oLogger));
$oNotifier=new \OCA\HcNavigation\Notification\Notifier(new NoticeL10n(),new NoticeUrls(),$oFamily);
$sId=$oFamily->create('Friends')['id'];check($oFamily->invite($sId,'reader')['notified'],'native invitation sent');$oInvite=$oManager->aNotices[0];$sOld=$oInvite->sToken;
check($oInvite->sUser==='reader'&&$oInvite->aParams===['id'=>$sId],'only invited account receives invitation');
check($oDb->aTables['hc_nav_family_mem'][1]['expires_at']===0,'new invitation does not expire');
$oNotifier->prepare($oInvite,'en');check(count($oInvite->aActions)===2&&$oInvite->aActions[0]->sMethod==='POST'&&$oInvite->aActions[1]->sMethod==='POST'&&str_contains($oInvite->aActions[0]->sLink,$sOld),'localized POST actions bound to exact nonce');
$oSession->sUid='other';check(denied(fn()=> $oFamily->accept($sId,true,$sOld),403),'other account cannot accept');
$oSession->sUid='owner';$oFamily->invite($sId,'reader',true);$oNew=$oManager->aNotices[0];$sNew=$oNew->sToken;check($sNew!==$sOld&&count($oManager->aNotices)===1,'resend rotates nonce and removes old notice');
try{$oNotifier->prepare($oInvite,'en');$bStale=false;}catch(\OCP\Notification\AlreadyProcessedException){$bStale=true;}check($bStale,'obsolete notice rejected during preparation');
$oSession->sUid='reader';check(denied(fn()=> $oFamily->accept($sId,true,$sOld),403)&&denied(fn()=> $oFamily->leave($sId,$sOld),403),'stale accept and decline denied');
$oFamily->accept($sId,true,$sNew);check(count($oManager->aNotices)===1&&$oManager->aNotices[0]->sSubject==='group_accepted'&&$oManager->aNotices[0]->sUser==='owner','accept clears invite and notifies owner');
$oNotifier->prepare($oManager->aNotices[0],'en');check(str_contains($oManager->aNotices[0]->sParsed,'reader accepted')&&$oManager->aNotices[0]->aActions===[],'response has no mutation actions');check(denied(fn()=> $oFamily->leave($sId,$sNew),403),'old decline cannot remove accepted member');
$oSession->sUid='owner';$oFamily->invite($sId,'reader2');$oDecline=$oManager->aNotices[1];$oSession->sUid='reader2';$oFamily->leave($sId,$oDecline->sToken);check(count($oManager->aNotices)===2&&$oManager->aNotices[1]->sSubject==='group_declined'&&$oManager->aNotices[1]->sUser==='owner','decline clears invite and notifies owner');
$oSession->sUid='owner';$oFamily->invite($sId,'reader2');$oRevoked=$oManager->aNotices[2];$oFamily->revoke($sId,'reader2');check(count($oManager->aNotices)===2&&$oFamily->notificationInvitation($sId,'reader2',$oRevoked->sToken)===null,'withdrawal removes notice and access');
$oManager->bFail=true;check(!$oFamily->invite($sId,'reader2')['notified']&&$oLogger->nWarnings===1,'notification failure reported without undoing invitation');$oSession->sUid='reader2';check($oFamily->index()['items'][0]['status']==='pending','in-app fallback remains available');
$oManager->bFail=false;$oSession->sUid='owner';$oFamily->invite($sId,'reader2',true);$oDissolved=$oManager->aNotices[2];$oFamily->dissolve($sId,true);try{$oNotifier->prepare($oDissolved,'en');$bGone=false;}catch(\OCP\Notification\AlreadyProcessedException){$bGone=true;}check($bGone,'dissolution invalidates notice');
// Simulate rows retained by the additive nullable-column migration.
$oManager->aNotices=[];$oSession->sUid='owner';$sLegacy=$oFamily->create('Legacy')['id'];$oFamily->invite($sLegacy,'reader');$oManager->aNotices=[];
foreach($oDb->aTables['hc_nav_family_mem'] as &$aRow)if($aRow['family_id']===$sLegacy){$aRow['invite_token']=null;if($aRow['status']==='pending')$aRow['expires_at']=time()+86400;}
unset($aRow);
check($oFamily->index()['items'][0]['status']==='accepted','legacy owner with NULL token remains a member');
$oSession->sUid='reader';check($oFamily->index()['items'][0]['status']==='pending','legacy pending invitation with NULL token remains readable');
check(denied(fn()=> $oFamily->accept($sLegacy,true,''),403)&&$oFamily->notificationInvitation($sLegacy,'reader',str_repeat('a',32))===null,'NULL legacy token does not authorize notification actions');
$oSession->sUid='owner';check($oFamily->invite($sLegacy,'reader',true)['notified'],'legacy invitation can be resent with a new token');
$sLegacyNew=$oManager->aNotices[0]->sToken;check(strlen($sLegacyNew)===32,'resent invitation receives a new token');
$oSession->sUid='reader';$oFamily->accept($sLegacy,true,$sLegacyNew);check($oFamily->index()['items'][0]['status']==='accepted','resent legacy invitation can be accepted');

}
