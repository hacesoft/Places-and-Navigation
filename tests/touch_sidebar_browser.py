#!/usr/bin/env python3
"""2026-12-06 / 1.1.20: dotykové ouško a nezmenšená mapa na širokém tabletu.
2026-12-06 / 1.1.9: přejmenování dvojklikem, polohování nabídky a čistá záložka About.
2026-12-06 / 1.1.8: UI regresní test s reálným Core a simulovanými serverovými seznamy.
Předpony: p cesta, o objekt, h prvek, n číslo, a pole, s text.
"""
from pathlib import Path
from playwright.sync_api import sync_playwright
import sys, tempfile
pCore=Path(sys.argv[1]).resolve(); pNav=Path(__file__).resolve().parents[1]
with sync_playwright() as oPw:
    oBrowser=oPw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox']);oPage=oBrowser.new_page(viewport={'width':1366,'height':900},has_touch=True,is_mobile=True);oPage.set_default_timeout(5000)
    aErrors=[];oPage.on('pageerror',lambda oError:(aErrors.append(str(oError)),print('PAGE ERROR:',oError,flush=True)))
    oFixture=tempfile.NamedTemporaryFile(suffix='.html');Path(oFixture.name).write_text('<html><meta name="viewport" content="width=device-width, initial-scale=1"><style>body{margin:0;--color-main-background:white;--color-main-text:black;--color-border:#ccc;--color-primary-element:#0082c9;--color-background-hover:#ddd;--color-text-maxcontrast:#555;--color-primary-element-text:white}button{cursor:pointer;min-height:32px}</style><div id="hc-navigation-app" data-app-version="1.1.20" data-user-id="tester" data-required-core-version="0.31.4" data-required-core-api-version="1"></div></html>')
    oPage.set_content(Path(oFixture.name).read_text());oPage.evaluate('()=>{let n=0;if(!crypto.randomUUID)crypto.randomUUID=()=>"00000000-0000-4000-8000-"+String(++n).padStart(12,"0");const m=new Map();Object.defineProperty(window,"localStorage",{value:{getItem:k=>m.get(k)||null,setItem:(k,v)=>m.set(k,v),removeItem:k=>m.delete(k)}})}');oPage.add_style_tag(path=str(pCore/'src/css/workspace.css'));oPage.add_style_tag(path=str(pNav/'src/css/style.css'));oPage.add_script_tag(path=str(pCore/'src/js/hc_shared_app_core.js'))
    oPage.evaluate('''()=>{const c=window.HcSharedAppCore;window.OC={generateUrl:x=>x,requestToken:'test'};window.t=(a,b)=>b;window.calls=[];window.lists=[{id:'a',title:'A very long name for a list '.repeat(5),icon:'📁',owner:'tester',permission:'owner'},{id:'b',title:'Target',owner:'tester',permission:'owner'},{id:'c',title:'Child',parent_id:'a',owner:'tester',permission:'owner'},{id:'r',title:'Read only',owner:'other',permission:'read'}];window.places=[{id:'p',list_id:'a',name:'A very long place name '.repeat(5),lat:49,lon:16,permission:'owner'}];window.HcSharedAppCore={...c,about:{...c.about,register:()=>{}},settings:{create:()=>({load:async()=>({}),save:async()=>{}})},maps:{...c.maps,providers:{list:async()=>[]}},lists:{...c.lists,list:async()=>window.lists,places:async(ns,id)=>window.places.filter(p=>p.list_id===id),sharedPlaces:async()=>[],update:async(ns,id,v)=>{window.calls.push(['list',id,v]);Object.assign(window.lists.find(l=>l.id===id),v)},movePlace:async(ns,id,p,t)=>{window.calls.push(['move',p,t]);window.places.find(x=>x.id===p).list_id=t},updatePlace:async(ns,id,p,v)=>{window.calls.push(['place',p,v]);Object.assign(window.places.find(x=>x.id===p),v)}},logger:{...c.logger,error:(...x)=>console.error(...x)}};}''')
    oPage.evaluate('''()=>{const aRows=[];const oFiles=new Map();let nId=0;const fnFetch=window.fetch;window.fetch=async(sUrl,oOptions={})=>{if(!String(sUrl).includes('/api/tracks'))return fnFetch(sUrl,oOptions);const sMethod=oOptions.method||'GET',sPath=String(sUrl).split('/api/tracks')[1],aParts=sPath.split('/').filter(Boolean),oBody=oOptions.body?JSON.parse(oOptions.body):{};if(!sPath&&sMethod==='GET')return Response.json({items:aRows});if(!sPath&&sMethod==='POST'){const sId=String(++nId),aData=Uint8Array.from(atob(oBody.data),s=>s.charCodeAt(0)),oRow={id:sId,name:oBody.name,filename:oBody.filename,track_index:oBody.trackIndex,byte_count:aData.length,permission:'owner'};aRows.push(oRow);oFiles.set(sId,aData);return Response.json(oRow);}if(aParts[1]==='file')return new Response(oFiles.get(aParts[0]));if(sMethod==='PUT'){const oRow=aRows.find(oRow=>oRow.id===aParts[0]);oRow.name=oBody.name;return Response.json(oRow);}return Response.json({error:'Not found'},{status:404});}}''')
    for sName in ('core-lists-adapter.js','tracks.js','app.js'):oPage.add_script_tag(path=str(pNav/'src/js'/sName))
    oPage.locator('#hc-navigation-tracks input[type=file]').wait_for(state='attached')
    hApp=oPage.locator('#hc-navigation-app');hEar=oPage.locator('#hc-navigation-map-menu');hSide=oPage.locator('#hc-navigation-sidebar');hMap=oPage.locator('#hc-navigation-map');hBackdrop=oPage.locator('#hc-navigation-sidebar-backdrop')
    assert oPage.evaluate('matchMedia("(pointer: coarse)").matches')
    for nWidth,nHeight in [(1366,900),(1024,768),(768,1024),(840,390),(390,840),(320,568)]:
        oPage.set_viewport_size({'width':nWidth,'height':nHeight})
        oPage.wait_for_function("document.querySelector('#hc-navigation-app').classList.contains('hc-navigation-drawer-layout')")
        assert hEar.is_visible() and hEar.get_attribute('aria-expanded')=='false'
        assert hSide.evaluate('h=>h.inert') and not hBackdrop.is_visible()
        assert not oPage.locator('#hc-navigation-sidebar-resizer').is_visible()
        oPage.wait_for_function("Math.abs(document.querySelector('#hc-navigation-map').getBoundingClientRect().width-document.querySelector('.hc-navigation-layout-content').getBoundingClientRect().width)<2")
        oRect=hMap.bounding_box();oEar=hEar.bounding_box();assert oEar['width']<=36 and oEar['x']>=0
        hEar.tap();assert hEar.get_attribute('aria-expanded')=='true';assert hSide.is_visible() and hBackdrop.is_visible() and not hSide.evaluate('h=>h.inert')
        assert abs(hMap.bounding_box()['width']-oRect['width'])<2
        assert hEar.bounding_box()==oEar
        oPage.wait_for_function("document.querySelector('#hc-navigation-sidebar').getBoundingClientRect().left>=-1")
        assert hSide.evaluate('h=>{const r=h.getBoundingClientRect();return r.left>=-1&&r.right<=innerWidth+1&&r.bottom<=innerHeight+1}')
        assert hSide.locator('.hc-navigation-sidebar-scroll').evaluate('h=>h.clientHeight>0')
        if nWidth==320:
            hSide.locator('#hc-navigation-sidebar-close').tap()
        else:
            hEar.tap()
        assert hEar.get_attribute('aria-expanded')=='false' and hSide.evaluate('h=>h.inert')
        assert not hBackdrop.is_visible()
        print(f'PASS: touch {nWidth}x{nHeight}, Core={hApp.get_attribute("data-core-layout")}, overlay does not change map width',flush=True)
    hEar.tap();oPage.wait_for_function("document.querySelector('#hc-navigation-sidebar').getBoundingClientRect().left>=-1");oPage.locator('#hc-navigation-sidebar-backdrop').tap(position={'x':300,'y':200});assert hEar.get_attribute('aria-expanded')=='false'
    assert not aErrors,aErrors
    oBrowser.close()
