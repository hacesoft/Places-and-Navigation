#!/usr/bin/env python3
"""2026-12-06 / 1.1.19: test startu navigace, odmítnuté GPS a rozložení dialogu.
Předpony: p cesta, o objekt, h prvek, n číslo, a pole, s text.
"""
from pathlib import Path
from playwright.sync_api import sync_playwright
import sys, tempfile
pCore=Path(sys.argv[1]).resolve(); pNav=Path(__file__).resolve().parents[1]
with sync_playwright() as oPw:
    oBrowser=oPw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox']);oPage=oBrowser.new_page(viewport={'width':1400,'height':900});oPage.set_default_timeout(5000)
    aErrors=[];oPage.on('pageerror',lambda oError:(aErrors.append(str(oError)),print('PAGE ERROR:',oError,flush=True)))
    oFixture=tempfile.NamedTemporaryFile(suffix='.html');Path(oFixture.name).write_text('<html><style>body{margin:0;--color-main-background:white;--color-main-text:black;--color-border:#ccc;--color-primary-element:#0082c9;--color-background-hover:#ddd;--color-text-maxcontrast:#555;--color-primary-element-text:white}button{cursor:pointer;min-height:32px}</style><div id="hc-navigation-app" data-app-version="1.1.9" data-user-id="tester" data-required-core-version="0.31.4" data-required-core-api-version="1"></div></html>')
    oPage.set_content(Path(oFixture.name).read_text());oPage.evaluate('()=>{let n=0;if(!crypto.randomUUID)crypto.randomUUID=()=>"00000000-0000-4000-8000-"+String(++n).padStart(12,"0");const m=new Map();Object.defineProperty(window,"localStorage",{value:{getItem:k=>m.get(k)||null,setItem:(k,v)=>m.set(k,v),removeItem:k=>m.delete(k)}})}');oPage.add_style_tag(path=str(pCore/'src/css/workspace.css'));oPage.add_style_tag(path=str(pNav/'src/css/style.css'));oPage.add_script_tag(path=str(pCore/'src/js/hc_shared_app_core.js'))
    oPage.evaluate('''()=>{const c=window.HcSharedAppCore;window.OC={generateUrl:x=>x.includes("/api/picker")?"https://nav.test"+x:x,requestToken:'test'};window.t=(a,b)=>b;window.calls=[];window.lists=[{id:'a',title:'A very long name for a list '.repeat(5),icon:'📁',owner:'tester',permission:'owner'},{id:'b',title:'Target',owner:'tester',permission:'owner'},{id:'c',title:'Child',parent_id:'a',owner:'tester',permission:'owner'},{id:'r',title:'Read only',owner:'other',permission:'read'}];window.places=[{id:'p',list_id:'a',name:'A very long place name '.repeat(5),lat:49,lon:16,permission:'owner'}];window.HcSharedAppCore={...c,about:{...c.about,register:()=>{}},settings:{create:()=>({load:async()=>({}),save:async()=>{}})},maps:{...c.maps,providers:{list:async()=>[]}},lists:{...c.lists,list:async()=>window.lists,places:async(ns,id)=>window.places.filter(p=>p.list_id===id),sharedPlaces:async()=>[],update:async(ns,id,v)=>{window.calls.push(['list',id,v]);Object.assign(window.lists.find(l=>l.id===id),v)},movePlace:async(ns,id,p,t)=>{window.calls.push(['move',p,t]);window.places.find(x=>x.id===p).list_id=t},updatePlace:async(ns,id,p,v)=>{window.calls.push(['place',p,v]);Object.assign(window.places.find(x=>x.id===p),v)}},logger:{...c.logger,error:(...x)=>console.error(...x)}};}''')
    oPage.evaluate('''()=>{const aRows=[];const oFiles=new Map();let nId=0;const fnFetch=window.fetch;window.fetch=async(sUrl,oOptions={})=>{if(!String(sUrl).includes('/api/tracks'))return fnFetch(sUrl,oOptions);const sMethod=oOptions.method||'GET',sPath=String(sUrl).split('/api/tracks')[1],aParts=sPath.split('/').filter(Boolean),oBody=oOptions.body?JSON.parse(oOptions.body):{};if(!sPath&&sMethod==='GET')return Response.json({items:aRows});if(!sPath&&sMethod==='POST'){const sId=String(++nId),aData=Uint8Array.from(atob(oBody.data),s=>s.charCodeAt(0)),oRow={id:sId,name:oBody.name,filename:oBody.filename,track_index:oBody.trackIndex,byte_count:aData.length,permission:'owner'};aRows.push(oRow);oFiles.set(sId,aData);return Response.json(oRow);}if(aParts[1]==='file')return new Response(oFiles.get(aParts[0]));if(sMethod==='PUT'){const oRow=aRows.find(oRow=>oRow.id===aParts[0]);oRow.name=oBody.name;return Response.json(oRow);}return Response.json({error:'Not found'},{status:404});}}''')
    oPage.evaluate("""()=>{window.navUrls=[];window.open=(u)=>{window.navUrls.push(u);return null};window.gpsMode='success';window.gpsRequests=0;Object.defineProperty(navigator,'geolocation',{configurable:true,value:{watchPosition:()=>1,clearWatch:()=>{},getCurrentPosition:(ok,fail)=>{window.gpsRequests++;setTimeout(()=>window.gpsMode==='success'?ok({coords:{latitude:49.21,longitude:16.61,accuracy:10},timestamp:Date.now()}):fail({code:1,message:'denied'}),50)}}})}""")
    for sName in ('core-lists-adapter.js','tracks.js','app.js'):oPage.add_script_tag(path=str(pNav/'src/js'/sName))
    oPage.locator('#hc-navigation-tracks input[type=file]').wait_for(state='attached')
    # Otevře plánovač přes aplikační menu; vybere aktuální či uložený start.
    def open_plan(sStart='current'):
        oPage.wait_for_timeout(250)
        oPage.locator('#hc-navigation-app-menu:visible, #hc-navigation-map-settings:visible').first.click()
        oPage.get_by_role('menuitem',name='Plan route').click()
        oPage.locator('#route-start').select_option(sStart)
        oPage.locator('#route-open').click()
    # Ověří, že dialog nepřetéká a texty poskytovatelů jsou oddělené.
    def check_layout():
        hDialog=oPage.locator('.hc-shared-app-core-dialog');hDialog.wait_for()
        assert hDialog.evaluate('(h)=>{const r=h.getBoundingClientRect();return r.left>=-1&&r.top>=-1&&r.right<=innerWidth+1&&r.bottom<=innerHeight+1}')
        assert oPage.locator('[data-provider=mapy]').evaluate('(h)=>{const a=h.querySelector("b").getBoundingClientRect(),b=h.querySelector("small").getBoundingClientRect();return b.top>=a.bottom+2}')
    from urllib.parse import urlparse,parse_qs
    for nW,nH in [(1400,900),(840,390),(390,840),(320,568)]:
        oPage.set_viewport_size({'width':nW,'height':nH});open_plan();oPage.locator('[data-provider=mapy]').wait_for();oPage.wait_for_function("!document.querySelector('[data-provider=mapy]').disabled")
        check_layout();oPage.locator('input[value=bicycling]+span').click();assert oPage.get_by_text('Google Maps cycling routes may be unavailable in some regions.').is_visible()
        oPage.locator('[data-provider=mapy]').click();oParams=parse_qs(urlparse(oPage.evaluate('navUrls.at(-1)')).query);assert oParams['start']==['16.61,49.21'] and oParams['end']==['16,49'] and oParams['routeType']==['bike_road'] and 'navigate' not in oParams,oParams
        oPage.locator('[data-provider=google]').click();oParams=parse_qs(urlparse(oPage.evaluate('navUrls.at(-1)')).query);assert oParams['origin']==['49.21,16.61'] and oParams['travelmode']==['bicycling'],oParams
        oPage.keyboard.press('Escape')
    oPage.set_viewport_size({'width':1400,'height':900});oPage.evaluate("gpsMode='denied'");open_plan();oPage.get_by_text('Current location unavailable. Enter the start in the external route planner.').wait_for();oPage.locator('[data-provider=mapy]').click();oParams=parse_qs(urlparse(oPage.evaluate('navUrls.at(-1)')).query);assert 'start' not in oParams and 'navigate' not in oParams,oParams;oPage.keyboard.press('Escape')
    # Explicitní start nesmí vyžadovat GPS.
    nRequests=oPage.evaluate('gpsRequests');open_plan('p');oPage.locator('[data-provider=mapy]').click();oParams=parse_qs(urlparse(oPage.evaluate('navUrls.at(-1)')).query);assert oParams['start']==['16,49'] and oPage.evaluate('gpsRequests')==nRequests;oPage.keyboard.press('Escape')
    # Přímé navigování z uloženého místa, nikoli jen plánovač.
    oPage.evaluate("gpsMode='success'");oPage.locator('[data-list-toggle=a]').click();oPage.locator('[data-place-menu=p]').click();oPage.locator('[data-place-action=navigate]').click();oPage.wait_for_function("!document.querySelector('[data-provider=mapy]').disabled");oPage.locator('[data-provider=mapy]').click();oParams=parse_qs(urlparse(oPage.evaluate('navUrls.at(-1)')).query);assert oParams['start']==['16.61,49.21'] and oParams['navigate']==['true'],oParams
    assert not aErrors,aErrors
    print('PASS navigation origin: desktop/tablet/mobile, GPS unavailable, explicit start, navigate here, dialog layout')
    oBrowser.close()
