#!/usr/bin/env python3
"""2026-12-11 / 1.7.6: two isolated browser contexts, actual live module, simulated account API/GPS."""
from pathlib import Path
from playwright.sync_api import sync_playwright
import time, hashlib
pRoot=Path(__file__).resolve().parents[1]
aDevices={};aPoints={};aCalls=[];sEpoch='';bActive=False

def fnApi(sPath,sMethod,oBody):
    global sEpoch,bActive
    nNow=int(time.time());sPath=sPath.split('/api/live/')[-1];aCalls.append((sPath,sMethod,oBody))
    def own():
        aBest=min(aPoints.items(),key=lambda p:p[1]['point']['accuracy']) if aPoints and bActive else None
        return {'recipients':['reader'],'mode':'dynamic','interval':30,'active':bActive,'expires':nNow+90 if bActive else 0,'received':nNow if aBest else 0,'serverNow':nNow,'deviceEpoch':sEpoch if bActive else '', 'devices':[dict(oValue,id=sId,online=sId in aPoints,accuracy=aPoints.get(sId,{}).get('point',{}).get('accuracy')) for sId,oValue in aDevices.items()], 'position':aBest[1]['point'] if aBest else None,'positionReceived':aBest[1]['received'] if aBest else 0,'source':dict(aDevices[aBest[0]],id=aBest[0]) if aBest else None}
    if sPath=='settings':return own()
    if sPath=='incoming':return {'items':[],'serverNow':nNow}
    if sPath=='devices/register':
        assert oBody['consent'];sId=hashlib.sha256(oBody['secret'].encode()).hexdigest();aDevices[sId]={'name':oBody['name'],'kind':oBody['kind']};return dict(own(),deviceId=sId)
    if sPath=='start':
        assert oBody['consent'] and hashlib.sha256(oBody['device'].encode()).hexdigest() in aDevices;bActive=True;sEpoch='a'*64;return dict(own(),token='b'*64)
    if sPath=='devices/position':
        sId=hashlib.sha256(oBody['secret'].encode()).hexdigest();assert bActive and sId in aDevices and oBody['epoch']==sEpoch;aPoints[sId]={'point':oBody['point'],'received':nNow,'page':oBody['page']};return own()
    if sPath=='devices/detach':
        sId=hashlib.sha256(oBody['secret'].encode()).hexdigest();aPoints.pop(sId,None);return own()
    if sPath=='devices/revoke':aDevices.pop(oBody['id'],None);aPoints.pop(oBody['id'],None);return own()
    if sPath=='stop':bActive=False;aPoints.clear();return own()
    raise AssertionError(sPath)

with sync_playwright() as oPw:
    oBrowser=oPw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox']);aErrors=[]
    def page(bMobile):
        oContext=oBrowser.new_context(user_agent='Android Mobile' if bMobile else 'Desktop browser',viewport={'width':390,'height':800} if bMobile else {'width':1200,'height':800});oPage=oContext.new_page();oPage.on('pageerror',lambda e:aErrors.append(str(e)));oPage.set_default_timeout(10000)
        oPage.set_content('<html><div id="quick"></div><div id="host"></div><div id="map"></div><div id="dialog"></div></html>');oPage.evaluate("()=>{const m=new Map();Object.defineProperty(window,'localStorage',{value:{getItem:k=>m.get(k)||null,setItem:(k,v)=>m.set(k,v)}})}")
        oPage.expose_function('mockAPI',fnApi);oPage.add_script_tag(path=str(pRoot/'src/js/live-sampling.js'));oPage.add_script_tag(path=str(pRoot/'src/js/live-location.js'))
        oPage.evaluate('''(bMobile)=>{window.confirmed=[];window.positions=[];window.errors=[];Object.defineProperty(navigator,'geolocation',{value:{getCurrentPosition:ok=>ok({coords:{latitude:bMobile?49.2:49.1,longitude:16.6,accuracy:bMobile?5:450},timestamp:Date.now()})}});window.panel=HcNavigationLiveLocation({accountId:'owner',host:document.querySelector('#host'),quickHost:document.querySelector('#quick'),map:document.querySelector('#map'),translate:s=>s,api:(p,o)=>mockAPI(p,o.method||'GET',o.body?JSON.parse(o.body):{}),project:()=>({x:1,y:1}),focus:()=>{},dialog:(t,h)=>document.querySelector('#dialog').replaceChildren(h),confirm:async(t,m)=>{confirmed.push([t,m]);return true},notify:m=>errors.push(m),onOwnPosition:p=>positions.push(p)});}''',bMobile)
        oPage.get_by_role('switch').wait_for();oPage.wait_for_function("!document.querySelector('[role=switch]').disabled");return oPage
    oPc=page(False);oPhone=page(True)
    oPc.get_by_role('switch').click();oPc.wait_for_function("panel.ownPosition()?.accuracy===450");assert bActive and len(aDevices)==1
    oPhone.wait_for_function("document.querySelector('[role=switch]').getAttribute('aria-checked')==='true'",timeout=18000)
    assert len(aDevices)==1 and len(aPoints)==1, 'phone has not been authorized or published'
    oPhone.get_by_role('button',name='Allow this device',exact=True).click();oPhone.wait_for_function("panel.ownPosition()?.accuracy===5");assert len(aDevices)==2
    oPc.evaluate('panel.refreshOwn()');oPc.wait_for_function("panel.ownPosition()?.accuracy===5");assert oPc.locator('#quick').inner_text().find('Mobile phone')>=0
    print('PASS: independent contexts, account state sync, explicit device authorization, mobile wins on PC',flush=True)
    oPc.evaluate('panel.destroy()');oPhone.wait_for_function("panel.ownPosition()?.accuracy===5");assert bActive and len(aPoints)==1
    oPhone.get_by_role('switch').click();oPhone.wait_for_function("document.querySelector('[role=switch]').getAttribute('aria-checked')==='false'");assert not bActive
    print('PASS: closing one source preserves account session; explicit stop disables account',flush=True)
    oPc.close();oPhone.close();assert not aErrors,aErrors;oBrowser.close()
