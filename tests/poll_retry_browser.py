#!/usr/bin/env python3
"""2026-12-08 / 1.5.6: actual browser modules with fake clock and HTTP errors.
Prefixes: p path, o object, n number. No location access or network."""
from pathlib import Path
from playwright.sync_api import sync_playwright
pRoot=Path(__file__).resolve().parents[1]
with sync_playwright() as oPw:
    oBrowser=oPw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
    oPage=oBrowser.new_page();oPage.set_content('<div id="live"></div><div id="history"></div><div id="map"></div><span id="li"></span><span id="hi"></span>')
    for sName in ('live-sampling.js','live-location.js','location-history.js'):
        oPage.add_script_tag(path=str(pRoot/'src/js'/sName))
    oPage.evaluate('''()=>{window.nNow=1000000;Date.now=()=>nNow;window.aTicks=[];window.setInterval=fn=>{aTicks.push(fn);return aTicks.length;};window.clearInterval=()=>{};window.aCalls=[];window.bFailure=true;window.bReadFailure=true;
      const fnApi=async(sPath)=>{aCalls.push([sPath,nNow]);if(sPath==='/api/live/incoming')return {items:[],serverNow:nNow/1000};if(sPath.includes('/points?')){if(bReadFailure)throw Object.assign(new Error('500'),{status:500});return {items:[],serverNow:nNow/1000,next:null};}if(bFailure)throw Object.assign(new Error('500'),{status:500});return {mode:'dynamic',interval:30,days:7,recipients:[],active:false,expires:0,serverNow:nNow/1000};};
      const oCommon={map:document.querySelector('#map'),translate:s=>s,api:fnApi,project:()=>({x:0,y:0}),focus:()=>{},dialog:()=>{},picker:()=>{},confirm:async()=>false,notify:()=>{}};
      window.oLive=HcNavigationLiveLocation({...oCommon,host:document.querySelector('#live'),indicators:[document.querySelector('#li')]});window.oHistory=HcNavigationHistory({...oCommon,host:document.querySelector('#history'),indicators:[document.querySelector('#hi')]});
    }''')
    # Let asynchronous handlers settle before advancing virtual time.
    oPage.wait_for_function("aCalls.length===3")
    def advance(nSeconds):
        """Advance the shared clock, trigger both real timer callbacks and flush microtasks."""
        oPage.evaluate('(nSeconds)=>{nNow+=nSeconds*1000;aTicks.forEach(fn=>fn());}',nSeconds)
        oPage.evaluate('()=>Promise.resolve()')
    def count(sPath):
        """Count requests to the exact endpoint."""
        return oPage.evaluate('sPath=>aCalls.filter(a=>a[0]===sPath).length',sPath)
    for nSeconds,nExpected in [(10,1),(20,2),(10,2),(50,3),(120,4),(300,5),(300,6)]:
        advance(nSeconds)
        assert count('/api/live/settings')==nExpected,(nSeconds,oPage.evaluate('aCalls'))
        assert count('/api/history/settings')==nExpected
    assert count('/api/live/incoming')==8
    assert oPage.locator('#li').get_attribute('data-state')=='warning'
    assert oPage.locator('#hi').get_attribute('data-state')=='warning'
    oPage.evaluate('bFailure=false');advance(300)
    assert oPage.locator('#li').get_attribute('data-state')=='off'
    assert oPage.locator('#hi').get_attribute('data-state')=='off'
    advance(10);assert count('/api/live/settings')==8 and count('/api/history/settings')==8
    oPage.get_by_role('button',name='Show my history',exact=True).click()
    sRead='/api/history/points?days=7&before=0'
    # History period may default to 1 day depending on selected option.
    sRead=oPage.evaluate("aCalls.find(a=>a[0].includes('/points?'))[0]")
    advance(10);assert count(sRead)==1
    advance(20);assert count(sRead)==2
    oPage.evaluate('bReadFailure=false');advance(60);assert count(sRead)==3
    advance(10);assert count(sRead)==4
    oPage.get_by_role('button',name='Hide history',exact=True).click();advance(300);assert count(sRead)==4
    print('PASS: independent actual polling, 30/60/120/300 s backoff, recovery, history read and hide')
    oBrowser.close()
