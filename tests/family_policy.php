<?php
declare(strict_types=1);
/* 2026-12-08 / 1.5.0: rodinné ACL s objektovými parametry OCP. Předpony o objekt, s text, a pole, n číslo. */
require __DIR__.'/location_history_policy.php';
require_once __DIR__.'/../src/lib/Service/FamilyService.php';
$oDb=new FakeDb();$oSession=new FakeSession();$oUsers=new FakeUsers();$oShares=new FakeShares();$oLocks=new FakeLocks();$oFamily=new \OCA\HcNavigation\Service\FamilyService($oDb,$oSession,$oUsers,new FakeGroups(),$oShares,$oLocks);
echo "FAMILY TESTS\n";
check($oFamily->index()['items']===[],'family default private');
check(denied(fn()=> $oFamily->create(' '),400),'empty family name denied');
$sA=$oFamily->create('Family A')['id'];check(strlen($sA)===32&&count($oFamily->index()['items'])===1,'group created');
check($oFamily->rename($sA,'Friends trip')['name']==='Friends trip'&&$oFamily->index()['items'][0]['name']==='Friends trip','owner renames existing group');
check(denied(fn()=> $oFamily->rename($sA,' '),400),'empty new group name denied');
check(denied(fn()=> $oFamily->invite($sA,'missing'),400),'unknown account denied');
check(denied(fn()=> $oFamily->invite($sA,'owner'),400),'self invite denied');
$oFamily->invite($sA,'reader');$oFamily->invite($sA,'reader2');check(denied(fn()=> $oFamily->invite($sA,'reader'),409),'duplicate invite denied');
$oSession->sUid='reader';$aGroup=$oFamily->index()['items'][0];check($aGroup['status']==='pending'&&$aGroup['members']===[]&&!$aGroup['manage'],'invite hides family roster');
check(denied(fn()=> $oFamily->accept($sA,false),403),'explicit consent required');
check(denied(fn()=> $oFamily->invite($sA,'other'),403),'pending account cannot invite');
$oFamily->accept($sA,true);$aGroup=$oFamily->index()['items'][0];check($aGroup['status']==='accepted'&&count($aGroup['members'])===2,'accepted member sees accepted roster only');
check(denied(fn()=> $oFamily->rename($sA,'Unauthorized'),403),'accepted member cannot rename');
check(denied(fn()=> $oFamily->revoke($sA,'owner'),403),'member cannot revoke owner');
check(denied(fn()=> $oFamily->dissolve($sA,true),403),'member cannot dissolve group');
$oSession->sUid='reader2';$oFamily->accept($sA,true);check(count($oFamily->index()['items'][0]['members'])===3,'multiple confirmed members');
$oSession->sUid='other';$sB=$oFamily->create('Family B')['id'];check(count($oFamily->index()['items'])===1&&$oFamily->index()['items'][0]['id']===$sB,'isolated second family');check(denied(fn()=> $oFamily->accept($sA,true),403),'uninvited cannot join');
$oSession->sUid='admin';check(denied(fn()=> $oFamily->rename($sA,'Unauthorized'),403),'administrator cannot rename foreign group');
$oSession->sUid='admin';check($oFamily->index()['items']===[]&&denied(fn()=> $oFamily->invite($sA,'admin'),403),'no admin override');
$oSession->sUid='';check(denied(fn()=> $oFamily->index(),403),'anonymous denied');
$oSession->sUid='owner';$oHistory=new \OCA\HcNavigation\Service\LocationHistoryService($oDb,$oSession,$oLocks,$oUsers,new FakeGroups(),$oShares);$oLive=new \OCA\HcNavigation\Service\LiveLocationService($oDb,$oSession,$oUsers,new FakeGroups(),$oLocks,$oShares,new \OCA\HcNavigation\Service\FamilyService($oDb,$oSession,$oUsers,new FakeGroups(),$oShares,$oLocks));$aPoint=['lat'=>49.2,'lon'=>16.6,'accuracy'=>10,'captured'=>time()-5];$sToken=$oHistory->start(true,'dynamic',30,7)['token'];$oHistory->publish($sToken,$aPoint);$oLive->configure(['other'],'dynamic',30);$aStart=$oLive->start(true,['other']);$oLive->publish($aStart['token'],$aPoint);
$oSession->sUid='reader';check(denied(fn()=> $oHistory->sharedHistory('owner'),403)&&$oLive->incoming()===[],'family membership grants no live or history access');
$oFamily->leave($sA);check($oFamily->index()['items']===[],'member may leave');
$oSession->sUid='owner';$oFamily->invite($sA,'reader');foreach($oDb->aTables['hc_nav_family_mem'] as &$aRow)if($aRow['uid']==='reader')$aRow['expires_at']=time()-1;unset($aRow);
$oSession->sUid='reader';check($oFamily->index()['items']===[]&&denied(fn()=> $oFamily->accept($sA,true),403),'expired invite denied');
$oSession->sUid='owner';$oShares->bRestricted=true;check(denied(fn()=> $oFamily->invite($sA,'other'),400),'Nextcloud sharing restrictions enforced');$oShares->bRestricted=false;$oFamily->invite($sA,'reader');$oFamily->revoke($sA,'reader');
$oSession->sUid='reader';check(denied(fn()=> $oFamily->accept($sA,true),403),'revoked invite cannot be accepted');
$oSession->sUid='owner';check(denied(fn()=> $oFamily->dissolve($sA,false),403),'dissolution requires consent');$oFamily->dissolve($sA,true);check(count($oHistory->history()['items'])===1&&$oLive->settings()['active'],'dissolution preserves independent location data');
$oSession->sUid='reader2';check($oFamily->index()['items']===[],'dissolution removes accepted membership');
$oSession->sUid='other';check(count($oFamily->index()['items'])===1,'unrelated family survives dissolution');$oFamily->deleteAccount('other');check($oFamily->index()['items']===[],'deleted owner group removed');
check($oLocks->aHeld===[],'all family locks released');

/* 2026-12-08 / 1.5.1: vztahy a věková hranice; syntetické účty, bez GPS ACL. */
echo "RELATION TESTS\n";
$oDb=new FakeDb();$oSession=new FakeSession();$oUsers=new FakeUsers();$oShares=new FakeShares();$oLocks=new FakeLocks();$oFamily=new \OCA\HcNavigation\Service\FamilyService($oDb,$oSession,$oUsers,new FakeGroups(),$oShares,$oLocks);
$sId=$oFamily->create('Family A')['id'];foreach(['reader','reader2'] as $sTarget)$oFamily->invite($sId,$sTarget);
check(denied(fn()=> $oFamily->proposeRelation($sId,'reader',true),403),'pending member cannot be designated');
foreach(['reader','reader2'] as $sTarget){$oSession->sUid=$sTarget;$oFamily->accept($sId,true);}
$oSession->sUid='owner';$sBirth=gmdate('Y-m-d',time()-12*365*86400);$sOtherBirth=gmdate('Y-m-d',time()-11*365*86400);
check(denied(fn()=> $oFamily->proposeRelation($sId,'owner',true),403),'self relationship denied');
check(denied(fn()=> $oFamily->proposeRelation($sId,'reader',false),403),'adult self declaration required');
$oFamily->proposeRelation($sId,'reader',true);check($oFamily->index()['items'][0]['relations'][0]['status']==='pending','proposal pending');
check(denied(fn()=> $oFamily->proposeRelation($sId,'reader',true),409),'duplicate proposal denied');
check(denied(fn()=> $oFamily->acceptRelation($sId,'owner',$sBirth,true),403),'adult cannot accept on behalf of child');
$oSession->sUid='reader2';check($oFamily->index()['items'][0]['relations']===[],'other family member cannot read private relation');
check(denied(fn()=> $oFamily->acceptRelation($sId,'owner',$sBirth,true),403),'other member cannot confirm');
check(denied(fn()=> $oFamily->removeRelation($sId,'owner','reader'),403),'other member cannot revoke');
$oSession->sUid='admin';check(denied(fn()=> $oFamily->proposeRelation($sId,'reader',true),403),'administrator outside family denied');
$oSession->sUid='reader';check(denied(fn()=> $oFamily->acceptRelation($sId,'owner',$sBirth,false),403),'child consent required');
check(denied(fn()=> $oFamily->acceptRelation($sId,'owner','2012-02-30',true),400),'impossible birth date denied');
check(denied(fn()=> $oFamily->acceptRelation($sId,'owner','2100-01-01',true),400),'future birth date denied');
check(denied(fn()=> $oFamily->acceptRelation($sId,'owner','1990-01-01',true),403),'adult cannot accept as minor');
$oFamily->acceptRelation($sId,'owner',$sBirth,true);$aMine=$oFamily->index()['items'][0];$nAdultAt=$aMine['adultAt'];check($aMine['relations'][0]['status']==='accepted'&&$nAdultAt>time(),'minor confirmed, maturity derived');
check(count($oDb->aTables['hc_nav_family_age'])===1&&!array_key_exists('birth',$oDb->aTables['hc_nav_family_age'][0]),'only adulthood timestamp stored');
check(denied(fn()=> $oFamily->proposeRelation($sId,'owner',true),403),'known minor cannot act as adult');
$oSession->sUid='owner';$aAdult=$oFamily->index()['items'][0];check($aAdult['adultAt']===null&&!isset($aAdult['relations'][0]['adultAt']),'other member cannot read birthday threshold');
$oSession->sUid='reader2';$oFamily->proposeRelation($sId,'reader',true);
$oSession->sUid='reader';check(denied(fn()=> $oFamily->acceptRelation($sId,'reader2',$sOtherBirth,true),403),'second relation cannot change age cutoff');
$oFamily->acceptRelation($sId,'reader2',$sBirth,true);check(count($oFamily->index()['items'][0]['relations'])===2,'two independent confirmed adult relationships');
// Actual location modules remain isolated even after both relationships have been confirmed.
$oHistory=new \OCA\HcNavigation\Service\LocationHistoryService($oDb,$oSession,$oLocks,$oUsers,new FakeGroups(),$oShares);$oLive=new \OCA\HcNavigation\Service\LiveLocationService($oDb,$oSession,$oUsers,new FakeGroups(),$oLocks,$oShares,new \OCA\HcNavigation\Service\FamilyService($oDb,$oSession,$oUsers,new FakeGroups(),$oShares,$oLocks));$aPoint=['lat'=>49.2,'lon'=>16.6,'accuracy'=>10,'captured'=>time()-5];$sToken=$oHistory->start(true,'dynamic',30,7)['token'];$oHistory->publish($sToken,$aPoint);$oLive->configure(['other'],'dynamic',30);$aStart=$oLive->start(true,['other']);$oLive->publish($aStart['token'],$aPoint);
$oSession->sUid='owner';check(denied(fn()=> $oHistory->sharedHistory('reader'),403)&&$oLive->incoming()===[],'confirmed adult gains no location permission');
// Simulate instant of maturity, without waiting or relying on cron.
$oDb->aTables['hc_nav_family_age'][0]['adult_at']=time();check($oFamily->index()['items'][0]['relations'][0]['status']==='ended','age cutoff on next read without cron');
check(denied(fn()=> $oFamily->proposeRelation($sId,'reader',true),403),'new proposal cannot reactivate adult relationship');
$oSession->sUid='reader';$aMine=$oFamily->index()['items'][0];check($aMine['status']==='accepted'&&count(array_filter($aMine['relations'],fn($aRow)=>$aRow['status']==='ended'))===2,'membership survives adulthood, both relationships end');
$oFamily->removeRelation($sId,'owner','reader');check(count($oFamily->index()['items'][0]['relations'])===1,'subject may revoke relation');
$oSession->sUid='owner';$oFamily->revoke($sId,'reader');check($oDb->aTables['hc_nav_family_rel']===[],'membership removal clears relationships');
$oFamily->invite($sId,'reader');$oSession->sUid='reader';$oFamily->accept($sId,true);check($oFamily->index()['items'][0]['relations']===[],'rejoining cannot resurrect a relationship');
$oFamily->deleteAccount('reader');check($oDb->aTables['hc_nav_family_age']===[],'account deletion clears private age threshold');
check($oLocks->aHeld===[],'relation locks released');
$oSession->sUid='owner';$oFamily->invite($sId,'other');$oSession->sUid='other';$oFamily->accept($sId,true);
$oSession->sUid='owner';$oFamily->proposeRelation($sId,'other',true);$oDb->aTables['hc_nav_family_rel'][0]['expires_at']=time()-1;
$oSession->sUid='other';check(denied(fn()=> $oFamily->acceptRelation($sId,'owner','2012-02-29',true),403),'expired relationship proposal cannot be accepted');
$oSession->sUid='owner';$oFamily->proposeRelation($sId,'other',true);$oSession->sUid='other';$oFamily->acceptRelation($sId,'owner','2012-02-29',true);check($oFamily->index()['items'][0]['adultAt']===strtotime('2030-02-28T00:00:00Z'),'leap-day cutoff cannot extend authority');
$oSession->sUid='owner';$oFamily->dissolve($sId,true);check($oDb->aTables['hc_nav_family_rel']===[],'dissolution removes all group relationships');

/* 2026-12-08 / 1.5.2: rodinná historie READ; syntetické body a objektové OCP parametry. */
echo "FAMILY HISTORY TESTS\n";
$oDb=new FakeDb();$oSession=new FakeSession();$oUsers=new FakeUsers();$oShares=new FakeShares();$oLocks=new FakeLocks();$oFamily=new \OCA\HcNavigation\Service\FamilyService($oDb,$oSession,$oUsers,new FakeGroups(),$oShares,$oLocks);$oHistory=new \OCA\HcNavigation\Service\LocationHistoryService($oDb,$oSession,$oLocks,$oUsers,new FakeGroups(),$oShares);
$sId=$oFamily->create('Family A')['id'];foreach(['reader','reader2'] as $sTarget)$oFamily->invite($sId,$sTarget);
foreach(['reader','reader2'] as $sTarget){$oSession->sUid=$sTarget;$oFamily->accept($sId,true);}
$oSession->sUid='owner';$oFamily->proposeRelation($sId,'reader',true);$oSession->sUid='reader2';$oFamily->proposeRelation($sId,'reader',true);$oSession->sUid='reader';$oFamily->acceptRelation($sId,'owner','2015-05-15',true);$oFamily->acceptRelation($sId,'reader2','2015-05-15',true);
$nNow=time();$aPoint=['owner'=>'reader','captured_at'=>$nNow-90,'expires_at'=>$nNow+86400,'segment'=>'test','sample'=>'{"lat":49.2,"lon":16.6,"accuracy":10}'];$oDb->aTables['hc_nav_hist_point']=[$aPoint,array_replace($aPoint,['captured_at'=>$nNow-5]),array_replace($aPoint,['owner'=>'other'])];
$oSession->sUid='owner';check(denied(fn()=> $oFamily->sharedHistory($sId,'reader',0,30,$oHistory),403),'relationship alone grants no history');check(denied(fn()=> $oFamily->shareHistory($sId,'reader',1,true),403),'adult cannot grant history on behalf of child');
$oSession->sUid='reader';check(denied(fn()=> $oFamily->shareHistory($sId,'owner',1,false),403),'explicit history consent required');check(denied(fn()=> $oFamily->shareHistory($sId,'owner',2,true),400),'invalid scope denied');$sLock='hc_navigation/history/'.hash('sha256','reader');$oLocks->aHeld[$sLock]=true;check(denied(fn()=> $oFamily->shareHistory($sId,'owner',1,true),409),'snapshot denied during concurrent history write');unset($oLocks->aHeld[$sLock]);$oFamily->shareHistory($sId,'owner',1,true);
check($oFamily->index()['items'][0]['relations'][0]['historyExpires']>time(),'owner sees grant expiry');
$oSession->sUid='owner';$aRead=$oFamily->sharedHistory($sId,'reader',0,30,$oHistory);check(count($aRead['items'])===1&&$aRead['items'][0]['lat']===49.2&&!isset($aRead['items'][0]['segment']),'only existing permitted snapshot points');check(denied(fn()=> $oHistory->sharedHistory('reader'),403),'ordinary endpoint cannot bypass family scope');
$oSession->sUid='reader2';check(denied(fn()=> $oFamily->sharedHistory($sId,'reader',0,30,$oHistory),403),'second relationship needs separate grant');$oSession->sUid='admin';check(denied(fn()=> $oFamily->sharedHistory($sId,'reader',0,30,$oHistory),403),'admin cannot read');
$oSession->sUid='reader';$oFamily->shareHistory($sId,'reader2',7,true);$oSession->sUid='reader2';check(count($oFamily->sharedHistory($sId,'reader',0,30,$oHistory)['items'])===1,'second explicitly permitted recipient');$oFamily->revokeHistory($sId,'reader2','reader');check(denied(fn()=> $oFamily->sharedHistory($sId,'reader',0,30,$oHistory),403),'recipient may revoke');
$oSession->sUid='owner';check(count($oFamily->sharedHistory($sId,'reader',0,30,$oHistory)['items'])===1,'other grant not affected');$oShares->bDisabled=true;check(denied(fn()=> $oFamily->sharedHistory($sId,'reader',0,30,$oHistory),403),'global policy rechecked');$oShares->bDisabled=false;
$oSession->sUid='reader';$oFamily->revokeHistory($sId,'owner','reader');$oSession->sUid='owner';check(denied(fn()=> $oFamily->sharedHistory($sId,'reader',0,30,$oHistory),403),'owner revokes immediately');$oSession->sUid='reader';$oFamily->shareHistory($sId,'owner',1,true);$oDb->aTables['hc_nav_family_age'][0]['adult_at']=time();$oSession->sUid='owner';check(denied(fn()=> $oFamily->sharedHistory($sId,'reader',0,30,$oHistory),403),'adulthood ends history access without cron');
$oFamily->revoke($sId,'reader');check($oDb->aTables['hc_nav_fam_hist']===[],'member removal clears grants');$oSession->sUid='reader';check(count($oHistory->history(0,30)['items'])===2,'history remains owned by recording account');check($oLocks->aHeld===[],'all family and history locks released');

/* 2026-12-08 / 1.5.4: vlastní upozornění na věkovou hranici, bez úniku do cizího účtu. */
echo "ADULTHOOD NOTICE TESTS\n";
$oDb=new FakeDb();$oSession=new FakeSession();$oUsers=new FakeUsers();$oShares=new FakeShares();$oLocks=new FakeLocks();$oFamily=new \OCA\HcNavigation\Service\FamilyService($oDb,$oSession,$oUsers,new FakeGroups(),$oShares,$oLocks);
$sId=$oFamily->create('Notice test')['id'];$oFamily->invite($sId,'reader');$oSession->sUid='reader';$oFamily->accept($sId,true);$oSession->sUid='owner';$oFamily->proposeRelation($sId,'reader',true);$oSession->sUid='reader';$oFamily->acceptRelation($sId,'owner',gmdate('Y-m-d',time()-12*365*86400),true);
foreach([[31*86400,null],[30*86400,'month'],[8*86400,'month'],[7*86400,'week'],[1,'week'],[0,'reached'],[-30*86400,'reached'],[-31*86400,null]] as [$nDelta,$sExpected]){
    $oDb->aTables['hc_nav_family_age'][0]['adult_at']=time()+$nDelta;$aReply=$oFamily->index();check($aReply['adulthoodNotice']===$sExpected&&abs($aReply['serverNow']-time())<=1,'notice at offset '.$nDelta);
}
$oSession->sUid='owner';check($oFamily->index()['adulthoodNotice']===null,'other account cannot receive child notice');
$oSession->sUid='reader';$oDb->aTables['hc_nav_family_age'][0]['adult_at']=time();$oFamily->leave($sId);$aReply=$oFamily->index();check($aReply['items']===[]&&$aReply['adulthoodNotice']==='reached','own notice survives leaving family');
