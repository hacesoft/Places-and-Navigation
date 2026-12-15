#!/usr/bin/env python3
"""2026-12-09 / 1.6.1: fresh page mount and per-account expansion persistence.
Uses a persisted storage double, real Core and Navigation UI, simulated server data.
Prefixes: p path, o object, h element, s string, a array, b bool.
"""
from pathlib import Path
from playwright.sync_api import sync_playwright
import sys
pCore=Path(sys.argv[1]).resolve();pNav=Path(__file__).resolve().parents[1]
sFixture='<html><meta name="viewport" content="width=device-width, initial-scale=1"><style>body{margin:0;--color-main-background:white;--color-main-text:black;--color-border:#ccc;--color-primary-element:#0082c9;--color-background-hover:#ddd;--color-text-maxcontrast:#555;--color-primary-element-text:white}button{cursor:pointer;min-height:32px}</style><div id="hc-navigation-app" data-app-version="1.6.1" data-user-id="tester" data-required-core-version="0.31.6" data-required-core-api-version="1"></div></html>'
with sync_playwright() as oPw:
    oBrowser=oPw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
    oContext=oBrowser.new_context(viewport={'width':1400,'height':900})
    aErrors=[]
    oSaved={}
    def mount(oPage,sUid='tester',bReload=False,bBlocked=False):
        """Mount in a fresh document with browser storage simulated across reloads."""
        if bReload:
            if not bBlocked:oSaved.update(oPage.evaluate("Object.fromEntries(window.savedExpansion||[] )"))
            oOld=oPage;oPage=oOld.context.new_page();oOld.close();oPage.on('pageerror',lambda oError:aErrors.append(str(oError)))
        oPage.set_content(sFixture.replace('data-user-id="tester"','data-user-id="'+sUid+'"'))
        if bBlocked:oPage.evaluate("Object.defineProperty(window,'localStorage',{configurable:true,get(){throw new Error('blocked')}})")
        else:oPage.evaluate("data=>{window.savedExpansion=new Map(Object.entries(data));Object.defineProperty(window,'localStorage',{configurable:true,value:{getItem:k=>savedExpansion.get(k)??null,setItem:(k,v)=>savedExpansion.set(k,String(v)),removeItem:k=>savedExpansion.delete(k)}})}",oSaved)
        oPage.add_style_tag(path=str(pCore/'src/css/workspace.css'));oPage.add_style_tag(path=str(pNav/'src/css/style.css'));oPage.add_script_tag(path=str(pCore/'src/js/hc_shared_app_core.js'))
        oPage.evaluate('''()=>{const c=window.HcSharedAppCore;window.OC={generateUrl:x=>x,requestToken:'test'};window.t=(a,b)=>b;window.calls=[];window.lists=[{id:'a',title:'A very long name for a list '.repeat(5),icon:'📁',owner:'tester',permission:'owner'},{id:'b',title:'Target',owner:'tester',permission:'owner'},{id:'c',title:'Child',parent_id:'a',owner:'tester',permission:'owner'},{id:'r',title:'Read only',owner:'other',permission:'read'}];window.places=[{id:'p',list_id:'a',name:'A very long place name '.repeat(5),lat:49,lon:16,permission:'owner'}];window.HcSharedAppCore={...c,about:{...c.about,register:()=>{}},settings:{create:()=>({load:async()=>({}),save:async()=>{}})},maps:{...c.maps,providers:{list:async()=>[]}},lists:{...c.lists,list:async()=>window.lists,places:async(ns,id)=>window.places.filter(p=>p.list_id===id),sharedPlaces:async()=>[],update:async(ns,id,v)=>{window.calls.push(['list',id,v]);Object.assign(window.lists.find(l=>l.id===id),v)},movePlace:async(ns,id,p,t)=>{window.calls.push(['move',p,t]);window.places.find(x=>x.id===p).list_id=t},updatePlace:async(ns,id,p,v)=>{window.calls.push(['place',p,v]);Object.assign(window.places.find(x=>x.id===p),v)}},logger:{...c.logger,error:(...x)=>console.error(...x)}};}''')
        oPage.evaluate('''()=>{const aRows=[];const oFiles=new Map();let nId=0;const fnFetch=window.fetch;window.fetch=async(sUrl,oOptions={})=>{if(!String(sUrl).includes('/api/tracks'))return fnFetch(sUrl,oOptions);const sMethod=oOptions.method||'GET',sPath=String(sUrl).split('/api/tracks')[1],aParts=sPath.split('/').filter(Boolean),oBody=oOptions.body?JSON.parse(oOptions.body):{};if(!sPath&&sMethod==='GET')return Response.json({items:aRows});if(!sPath&&sMethod==='POST'){const sId=String(++nId),aData=Uint8Array.from(atob(oBody.data),s=>s.charCodeAt(0)),oRow={id:sId,name:oBody.name,filename:oBody.filename,track_index:oBody.trackIndex,byte_count:aData.length,permission:'owner'};aRows.push(oRow);oFiles.set(sId,aData);return Response.json(oRow);}if(aParts[1]==='file')return new Response(oFiles.get(aParts[0]));if(sMethod==='PUT'){const oRow=aRows.find(oRow=>oRow.id===aParts[0]);oRow.name=oBody.name;return Response.json(oRow);}return Response.json({error:'Not found'},{status:404});}}''')
        for sName in ('core-lists-adapter.js','tracks.js','app.js'):oPage.add_script_tag(path=str(pNav/'src/js'/sName))
        oPage.locator('#hc-navigation-tracks input[type=file]').wait_for(state='attached')
        oPage.locator('[data-list-toggle=a]').wait_for(state='attached')
        return oPage
    def states(oPage):
        """Return the open IDs of the actual native details elements."""
        return oPage.locator('details.hc-navigation-module[open]').evaluate_all('(a)=>a.map(h=>h.id.replace("hc-navigation-module-",""))')
    def click(oPage,sId):
        """Toggle an actual details summary."""
        oPage.locator('#hc-navigation-module-'+sId+'>summary').click()
    oPage=oContext.new_page();oPage.set_default_timeout(6000);oPage.on('pageerror',lambda oError:aErrors.append(str(oError)))
    mount(oPage)
    assert states(oPage)==['places']
    oPage.locator('[data-list-toggle=a]').click();oPage.locator('[data-list-toggle=c]').click()
    oPage.locator('[data-list-toggle=a]').click()
    assert oPage.locator('[data-list-toggle=a]').get_attribute('aria-expanded')=='false'
    assert oPage.locator('[data-list-toggle=c]').get_attribute('aria-expanded')=='true'
    click(oPage,'people');click(oPage,'history');click(oPage,'family');click(oPage,'people')
    assert states(oPage)==['history','family']
    oPage=mount(oPage,bReload=True)
    assert states(oPage)==['history','family'],states(oPage)
    click(oPage,'people');assert states(oPage)==['people','history','family']
    click(oPage,'history');click(oPage,'places')
    assert oPage.locator('[data-list-toggle=a]').get_attribute('aria-expanded')=='false'
    assert oPage.locator('[data-list-toggle=c]').get_attribute('aria-expanded')=='true'
    oPage.locator('[data-list-toggle=a]').click()
    assert oPage.locator('[data-list-toggle=c]').is_visible()
    oPage=mount(oPage,bReload=True)
    assert states(oPage)==['places','family']
    assert oPage.locator('[data-list-toggle=a]').get_attribute('aria-expanded')=='true'
    assert oPage.locator('[data-list-toggle=c]').get_attribute('aria-expanded')=='true'
    print('PASS: fresh mount preserves accordion, hidden submodules and nested list state',flush=True)
    click(oPage,'tracks');click(oPage,'tracks')
    assert states(oPage)==['family']
    oPage=mount(oPage,bReload=True)
    assert states(oPage)==['family']
    click(oPage,'people');click(oPage,'family');click(oPage,'people')
    oPage=mount(oPage,bReload=True);assert states(oPage)==[]
    print('PASS: reopening app and fully collapsed state',flush=True)
    oPage=mount(oPage,sUid='other',bReload=True);assert states(oPage)==['places']
    assert oPage.locator('[data-list-toggle=a]').get_attribute('aria-expanded')=='false'
    click(oPage,'tracks');oPage=mount(oPage,sUid='tester',bReload=True);assert states(oPage)==[]
    print('PASS: distinct user accounts retain independent preferences',flush=True)
    oPage.evaluate("localStorage.setItem('hc_navigation:sidebar-sections:tester','broken');localStorage.setItem('hc_navigation:sidebar-lists:tester','{}')")
    oPage=mount(oPage,bReload=True);assert states(oPage)==['places']
    oPage=mount(oPage,bReload=True,bBlocked=True);assert states(oPage)==['places'];click(oPage,'people');assert states(oPage)==['people']
    print('PASS: corrupt or blocked storage does not prevent navigation',flush=True)
    oSaved.clear()
    oMobile=oBrowser.new_context(viewport={'width':390,'height':840},has_touch=True,is_mobile=True)
    oPage=oMobile.new_page();mount(oPage)
    hEar=oPage.locator('#hc-navigation-map-menu');hEar.click();click(oPage,'people');click(oPage,'live');hEar.click();oPage=mount(oPage,bReload=True)
    hEar=oPage.locator('#hc-navigation-map-menu');assert hEar.get_attribute('aria-expanded')=='false';hEar.click();assert states(oPage)==['people','live']
    print('PASS: mobile drawer stays closed on reload and retains inner sections',flush=True)
    assert not aErrors,aErrors
    oBrowser.close()
