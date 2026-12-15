<?php
declare(strict_types=1);
/* 2026-12-11 / 1.7.6: izolovaná regrese více zdrojů, skutečné PHP služby a dvojníci OCP. */
namespace OCP { interface IConfig {} }
namespace {
require __DIR__.'/location_history_policy.php';
final class DeviceConfig implements \OCP\IConfig {public bool $bRecord=true;public function getUserValue(string $sUid,string $sApp,string $sKey,string $sDefault):string{return $this->bRecord?'1':'0';}}
$oDb=new FakeDb();$oSession=new FakeSession();$oUsers=new FakeUsers();$oShares=new FakeShares();$oLocks=new FakeLocks();$oGroups=new FakeGroups();$oConfig=new DeviceConfig();
$oFamily=new \OCA\HcNavigation\Service\FamilyService($oDb,$oSession,$oUsers,$oGroups,$oShares,$oLocks);$oHistory=new \OCA\HcNavigation\Service\LocationHistoryService($oDb,$oSession,$oLocks,$oUsers,$oGroups,$oShares);$oLive=new \OCA\HcNavigation\Service\LiveLocationService($oDb,$oSession,$oUsers,$oGroups,$oLocks,$oShares,$oFamily,$oHistory,$oConfig);
$sPc=str_repeat('a',64);$sPhone=str_repeat('b',64);$sUnknown=str_repeat('c',64);$sPcPage=str_repeat('d',32);$sPhonePage=str_repeat('e',32);$sNewPage=str_repeat('f',32);$aPc=['lat'=>49.1,'lon'=>16.6,'accuracy'=>450,'captured'=>time()-2];$aPhone=['lat'=>49.2,'lon'=>16.7,'accuracy'=>5,'captured'=>time()-1];
check(denied(fn()=> $oLive->registerDevice($sPc,'desktop',false,'PC'),403),'device explicit opt-in');
$oLive->configure(['reader'],'dynamic',30);$aRegistered=$oLive->registerDevice($sPc,'desktop',true,'PC');$sPcId=$aRegistered['deviceId'];check(!$aRegistered['active']&&count($aRegistered['devices'])===1,'registration alone leaves sharing off');
check(denied(fn()=> $oLive->start(true,['reader'],$sUnknown),403),'unregistered start denied');
$sPhoneId=$oLive->registerDevice($sPhone,'mobile',true,'Phone')['deviceId'];$aStart=$oLive->start(true,['reader'],$sPc);$sEpoch=$aStart['deviceEpoch'];check($aStart['active']&&strlen($sEpoch)===64&&$sEpoch!==$aStart['token'],'account session epoch is not legacy token');
check(denied(fn()=> $oLive->publishDevice($sUnknown,$sEpoch,$sPcPage,$aPc),403),'unregistered source denied');
check(denied(fn()=> $oLive->publish($aStart['token'],$aPhone),403),'legacy publication cannot bypass multi-source selection');
$aReply=$oLive->publishDevice($sPc,$sEpoch,$sPcPage,$aPc);check($aReply['position']['accuracy']===450&&$aReply['source']['id']===$sPcId,'coarse desktop fallback accepted');
check(empty($oDb->aTables['hc_nav_hist_point']),'coarse fallback never recorded as accurate history');
$aReply=$oLive->publishDevice($sPhone,$sEpoch,$sPhonePage,$aPhone);check($aReply['source']['id']===$sPhoneId&&$aReply['position']['accuracy']===5,'phone wins by accuracy');
check(count($oHistory->history()['items'])===1&&$oHistory->settings()['active'],'single selected history stream');
// Older desktop source may publish again but cannot overwrite phone; adjust timing only in fixture.
$aState=json_decode($oDb->aTables['hc_nav_live'][0]['devices_json'],true);$aState['devices'][$sPcId]['received']=time()-12;$oDb->aTables['hc_nav_live'][0]['devices_json']=json_encode($aState);$aPc['captured']=time();
$aReply=$oLive->publishDevice($sPc,$sEpoch,$sPcPage,$aPc);check($aReply['source']['id']===$sPhoneId&&count($oHistory->history()['items'])===1,'less accurate source cannot overwrite or duplicate history');
$oSession->sUid='reader';check(count($oLive->incoming())===1&&$oLive->incoming()[0]['position']['accuracy']===5,'recipient receives one best account position');check($oLive->settings()['devices']===[]&&$oLive->settings()['position']===null,'other account cannot enumerate owner devices');check(denied(fn()=> $oLive->publishDevice($sPhone,$sEpoch,$sPhonePage,$aPhone),403),'cross-account secret denied');
$oSession->sUid='other';check($oLive->incoming()===[],'unrelated account denied');$oSession->sUid='owner';
$oLive->detachDevice($sPc,$sEpoch,$sPcPage);check($oLive->settings()['active']&&$oLive->settings()['source']['id']===$sPhoneId,'desktop closes without stopping phone');check(denied(fn()=> $oLive->publishDevice($sPc,$sEpoch,$sPcPage,$aPc),403),'late detached page denied');
$oLive->publishDevice($sPc,$sEpoch,$sNewPage,$aPc);$oLive->detachDevice($sPc,$sEpoch,$sPcPage);$oLive->detachDevice($sPhone,$sEpoch,$sPhonePage);check($oLive->settings()['source']['id']===$sPcId,'phone closes, desktop fallback; stale detach cannot remove new page');
$oLive->revokeDevice($sPcId);check($oLive->settings()['position']===null&&count($oLive->settings()['devices'])===1,'revoke removes source and sample');check(denied(fn()=> $oLive->publishDevice($sPc,$sEpoch,$sNewPage,$aPc),403),'revoked secret denied');
$oLive->stop();check(!$oLive->settings()['active']&&!$oHistory->settings()['active']&&count($oHistory->history()['items'])===1,'account stop clears live and linked history session only');
check(denied(fn()=> $oLive->publishDevice($sPhone,$sEpoch,$sNewPage,$aPhone),403),'old epoch denied after stop');
$aNew=$oLive->start(true,['reader'],$sPhone);check($aNew['deviceEpoch']!==$sEpoch,'restart rotates epoch');check(denied(fn()=> $oLive->publishDevice($sPhone,$sEpoch,$sNewPage,$aPhone),403),'old epoch cannot write new session');
$oLive->detachDevice($sPhone,$sEpoch,$sNewPage);check($oLive->settings()['active'],'old detach cannot end new session');
$oConfig->bRecord=false;$oLive->publishDevice($sPhone,$aNew['deviceEpoch'],$sNewPage,$aPhone);check(count($oHistory->history()['items'])===1,'recording off never adds history');
$oDb->aTables['hc_nav_live'][0]['expires_at']=time()-1;$oLive->purgeExpired();check(!$oLive->settings()['active']&&$oLive->settings()['position']===null&&count($oLive->settings()['devices'])===1,'expiry removes samples but keeps authorization');
$oLive->deleteAccount('owner');check($oLive->settings()['devices']===[]&&$oLocks->aHeld===[],'account deletion removes registered devices and releases locks');
// Confirmed family scope is preserved when a second authorized device provides the sample.
$oSession->sUid='owner';$sGroup=$oFamily->create('Family')['id'];$oFamily->invite($sGroup,'reader');$oSession->sUid='reader';$oFamily->accept($sGroup,true);$oSession->sUid='owner';$oFamily->proposeRelation($sGroup,'reader',true);$oSession->sUid='reader';$oFamily->acceptRelation($sGroup,'owner','2015-05-15',true);
$oLive->configure(['other'],'dynamic',30);$oLive->registerDevice($sPc,'desktop',true,'PC');$oLive->registerDevice($sPhone,'mobile',true,'Phone');$aFamily=$oLive->startFamily(true,[['id'=>$sGroup,'adult'=>'owner']],$sPc);$sFamilyEpoch=$aFamily['deviceEpoch'];$oLive->publishDevice($sPc,$sFamilyEpoch,$sPcPage,$aPc);$oLive->publishDevice($sPhone,$sFamilyEpoch,$sPhonePage,$aPhone);
$oSession->sUid='owner';check(count($oLive->incoming())===1&&$oLive->incoming()[0]['position']['accuracy']===5,'family recipient gets winning device under original confirmed grant');$oSession->sUid='other';check($oLive->incoming()===[],'ordinary ACL cannot read family device session');$oSession->sUid='owner';$oFamily->revokeLive($sGroup,'owner','reader');check($oLive->incoming()===[],'family grant revocation immediate for every device');
$oSession->sUid='reader';$aRowIdx=array_search('reader',array_column($oDb->aTables['hc_nav_live'],'owner'),true);$aState=json_decode($oDb->aTables['hc_nav_live'][$aRowIdx]['devices_json'],true);$aState['devices'][hash('sha256',$sPhone)]['received']=time()-12;$oDb->aTables['hc_nav_live'][$aRowIdx]['devices_json']=json_encode($aState);$aPhone['captured']=time();check(denied(fn()=> $oLive->publishDevice($sPhone,$sFamilyEpoch,$sNewPage,$aPhone),403),'revoked family scope cannot be renewed by another device');check(!$oLive->settings()['active'],'all revoked grants stop account');
}
