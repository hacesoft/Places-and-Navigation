#!/usr/bin/env python3
# 2026-12-15 / 1.8.9: kontrola uložení volby přiblížení. Předpony h prvek, o objekt.
# 2026-12-14 / 1.8.4: kontrola záložek nebo stavu více zdrojů. Předpony o objekt, h prvek, a pole, s text.
"""2026-12-14 / 1.8.3: kontrola přepínání karet nastavení.
2026-12-07 / 1.2.0: samostatné rozbalování sekcí a import při sbalených trasách.
2026-12-06 / 1.1.12: mapový kurzor a zviditelnění skutečného vzorku mimo kartu.
2026-12-06 / 1.1.9: přejmenování dvojklikem, polohování nabídky a čistá záložka About.
2026-12-06 / 1.1.8: UI regresní test s reálným Core a simulovanými serverovými seznamy.
Předpony: p cesta, o objekt, h prvek, n číslo, a pole, s text.
"""
from pathlib import Path
from playwright.sync_api import sync_playwright
import sys, tempfile
pCore=Path(sys.argv[1]).resolve(); pNav=Path(__file__).resolve().parents[1]
with sync_playwright() as oPw:
    oBrowser=oPw.chromium.launch(executable_path=__import__('os').environ.get('CHROMIUM','/usr/bin/chromium'),args=['--no-sandbox']);oPage=oBrowser.new_page(viewport={'width':1400,'height':900});oPage.set_default_timeout(5000)
    aErrors=[];oPage.on('pageerror',lambda oError:(aErrors.append(str(oError)),print('PAGE ERROR:',oError,flush=True)))
    oFixture=tempfile.NamedTemporaryFile(suffix='.html');Path(oFixture.name).write_text('<html><style>body{margin:0;--color-main-background:white;--color-main-text:black;--color-border:#ccc;--color-primary-element:#0082c9;--color-background-hover:#ddd;--color-text-maxcontrast:#555;--color-primary-element-text:white}button{cursor:pointer;min-height:32px}</style><div id="hc-navigation-app" data-app-version="1.2.0" data-user-id="tester" data-required-core-version="0.31.4" data-required-core-api-version="1"></div></html>')
    oPage.set_content(Path(oFixture.name).read_text());oPage.evaluate('()=>{let n=0;if(!crypto.randomUUID)crypto.randomUUID=()=>"00000000-0000-4000-8000-"+String(++n).padStart(12,"0");const m=new Map();Object.defineProperty(window,"localStorage",{value:{getItem:k=>m.get(k)||null,setItem:(k,v)=>m.set(k,v),removeItem:k=>m.delete(k)}})}');oPage.add_style_tag(path=str(pCore/'src/css/workspace.css'));oPage.add_style_tag(path=str(pNav/'src/css/style.css'));oPage.add_script_tag(path=str(pCore/'src/js/hc_shared_app_core.js'))
    oPage.evaluate('''()=>{const c=window.HcSharedAppCore;window.OC={generateUrl:x=>x,requestToken:'test'};window.t=(a,b)=>b;window.calls=[];window.lists=[{id:'a',title:'A very long name for a list '.repeat(5),icon:'📁',owner:'tester',permission:'owner'},{id:'b',title:'Target',owner:'tester',permission:'owner'},{id:'c',title:'Child',parent_id:'a',owner:'tester',permission:'owner'},{id:'r',title:'Read only',owner:'other',permission:'read'}];window.places=[{id:'p',list_id:'a',name:'A very long place name '.repeat(5),lat:49,lon:16,permission:'owner'}];window.HcSharedAppCore={...c,about:{...c.about,register:()=>{}},settings:{create:()=>({load:async()=>({}),save:async oValues=>{window.oSaved=oValues}})},maps:{...c.maps,providers:{list:async()=>[]}},lists:{...c.lists,list:async()=>window.lists,places:async(ns,id)=>window.places.filter(p=>p.list_id===id),sharedPlaces:async()=>[],update:async(ns,id,v)=>{window.calls.push(['list',id,v]);Object.assign(window.lists.find(l=>l.id===id),v)},movePlace:async(ns,id,p,t)=>{window.calls.push(['move',p,t]);window.places.find(x=>x.id===p).list_id=t},updatePlace:async(ns,id,p,v)=>{window.calls.push(['place',p,v]);Object.assign(window.places.find(x=>x.id===p),v)}},logger:{...c.logger,error:(...x)=>console.error(...x)}};}''')
    oPage.evaluate('''()=>{const aRows=[];const oFiles=new Map();let nId=0;const fnFetch=window.fetch;window.fetch=async(sUrl,oOptions={})=>{if(!String(sUrl).includes('/api/tracks'))return fnFetch(sUrl,oOptions);const sMethod=oOptions.method||'GET',sPath=String(sUrl).split('/api/tracks')[1],aParts=sPath.split('/').filter(Boolean),oBody=oOptions.body?JSON.parse(oOptions.body):{};if(!sPath&&sMethod==='GET')return Response.json({items:aRows});if(!sPath&&sMethod==='POST'){const sId=String(++nId),aData=Uint8Array.from(atob(oBody.data),s=>s.charCodeAt(0)),oRow={id:sId,name:oBody.name,filename:oBody.filename,track_index:oBody.trackIndex,byte_count:aData.length,permission:'owner'};aRows.push(oRow);oFiles.set(sId,aData);return Response.json(oRow);}if(aParts[1]==='file')return new Response(oFiles.get(aParts[0]));if(sMethod==='PUT'){const oRow=aRows.find(oRow=>oRow.id===aParts[0]);oRow.name=oBody.name;return Response.json(oRow);}return Response.json({error:'Not found'},{status:404});}}''')
    for sName in ('core-lists-adapter.js','tracks.js','app.js'):oPage.add_script_tag(path=str(pNav/'src/js'/sName))
    oPage.locator('#hc-navigation-tracks input[type=file]').wait_for(state='attached')
    assert oPage.locator('.hc-navigation-header-title small').inner_text()=='1.2.0'
    assert oPage.locator('[data-toolbar-action=settings]').count()==0
    # 1.1.8: vyhledávání, název a menu sdílejí jeden desktopový řádek.
    hSearch=oPage.locator('#hc-navigation-search');hTitle=oPage.locator('.hc-navigation-header-title');hBar=oPage.locator('#hc-navigation-search-bar');hPop=oPage.locator('#hc-navigation-layer-popover')
    assert oPage.locator('.hc-navigation-app-header #hc-navigation-search').count()==1
    assert hSearch.bounding_box()['x']>hTitle.bounding_box()['x']+hTitle.bounding_box()['width']
    assert abs(hSearch.bounding_box()['y']+hSearch.bounding_box()['height']/2-hTitle.bounding_box()['y']-hTitle.bounding_box()['height']/2)<5
    assert oPage.locator('[data-toolbar-action=route],[data-toolbar-action=layers]').count()==0
    # Samostatná změna zobrazení modulů bez změny mapy nebo výběru dat.
    hPlacesModule=oPage.locator('#hc-navigation-module-places');hTracksModule=oPage.locator('#hc-navigation-module-tracks');hMap=oPage.locator('#hc-navigation-map');nMapWidth=hMap.bounding_box()['width']
    assert hPlacesModule.get_attribute('open') is not None and hTracksModule.get_attribute('open') is None
    hTracksModule.locator('summary').click();assert not oPage.locator('#hc-navigation-lists').is_visible() and hTracksModule.locator('section').is_visible()
    hTracksModule.locator('summary').click();assert not hTracksModule.locator('section').is_visible() and hMap.bounding_box()['width']==nMapWidth
    hPlacesModule.locator('summary').click();assert oPage.locator('#hc-navigation-lists').is_visible()
    print('PASS: single expanded main section; map width preserved',flush=True)
    oPage.locator('#hc-navigation-app-menu').click();assert oPage.get_by_role('menuitem',name='Settings').is_visible()
    with oPage.expect_file_chooser() as oChooser:
        oPage.get_by_role('menuitem',name='Import GPX, FIT or ZIP').click()
    assert oChooser.value.is_multiple();oChooser.value.set_files([]);assert hTracksModule.get_attribute('open') is not None
    oPage.locator('#hc-navigation-app-menu').click()
    assert oPage.get_by_role('menuitem',name='Plan route').is_visible();oPage.get_by_role('menuitem',name='Map layer').click();assert hPop.is_visible()
    oPage.keyboard.press('Escape');assert not hPop.is_visible()
    oPage.locator('#hc-navigation-app-menu').click();oPage.get_by_role('menuitem',name='Plan route').click();oPage.locator('#route-start').wait_for();oPage.keyboard.press('Escape')
    hSearch.fill('A very long place');oPage.locator('#hc-navigation-search-results [data-saved-place=p]').wait_for();assert oPage.locator('#hc-navigation-search-results').evaluate('(h)=>{const r=h.getBoundingClientRect();return h.contains(document.elementFromPoint(r.left+15,r.top+15));}')
    hSearch.press('Escape');hSearch.fill('')
    hResize=oPage.locator('#hc-navigation-sidebar-resizer');hResize.focus();oPage.keyboard.press('Home');assert hResize.get_attribute('aria-valuenow')=='220'
    assert round(oPage.locator('#hc-navigation-sidebar').bounding_box()['width'])==220
    oRect=hResize.bounding_box();oPage.mouse.move(oRect['x']+3,oRect['y']+100);oPage.mouse.down();oPage.mouse.move(oRect['x']+103,oRect['y']+100,steps=5);oPage.mouse.up();assert int(hResize.get_attribute('aria-valuenow'))>=315
    hResize.focus();oPage.keyboard.press('Home')
    hPlacesModule.locator('summary').click();oPage.locator('[data-list-toggle=a]').click();assert oPage.locator('[data-place-id=p]').first.is_visible()
    assert oPage.locator('[data-list-toggle=a] .hc-navigation-tree-name').evaluate('(h)=>h.scrollWidth>h.clientWidth && getComputedStyle(h).textOverflow==="ellipsis"')
    assert oPage.locator('[data-order-place=p] strong').evaluate('(h)=>h.scrollWidth>h.clientWidth && getComputedStyle(h).textOverflow==="ellipsis"')
    oPage.locator('[data-place-menu=p]').click();oPage.locator('[data-place-action=move]').click();oPage.locator('#hc-navigation-move-target').select_option('b');oPage.locator('#hc-navigation-move-save').click();oPage.wait_for_function("calls.some(x=>x[0]==='move'&&x[2]==='b')")
    oPage.locator('[data-list-more=a]').click();oPage.locator('[data-list-action=move]').click();assert oPage.locator('#hc-navigation-move-target option[value=c]').count()==0;oPage.locator('#hc-navigation-move-target').select_option('b');oPage.locator('#hc-navigation-move-save').click();oPage.wait_for_function("calls.some(x=>x[0]==='list'&&x[2].parent_id==='b')")
    assert oPage.evaluate("localStorage.getItem('hc_navigation:sidebar-width:tester')")=='220'
    # 1.1.8: kategorie nastavení jsou sbalené; diagnostika je tabulkový výčet.
    oPage.evaluate("""()=>{const c=window.HcSharedAppCore;c.about.getPolicy=async()=>({canManage:true,canViewAbout:true,visibility:{about:'all'}});c.about.mount=()=>({destroy:()=>{}});c.maps.diagnostics={get:async()=>({canManage:true,cacheEntryCount:7960,cacheBytes:132749000,cacheUsagePercent:24.72,providers:[{name:'Mapy.com',enabled:true,configured:true}]})}}""")
    oPage.locator('#hc-navigation-app-menu').click();oPage.get_by_role('menuitem',name='Settings').click()
    hSettings=oPage.locator('.hc-navigation-settings');assert hSettings.locator('#s-tab-about').inner_text()=='About application';hCategories=hSettings.locator('details.hc-navigation-settings-category');oPage.wait_for_function("document.querySelectorAll('.hc-navigation-settings-category').length===4")
    assert hCategories.count()==4 and hCategories.locator('[open]').count()==0
    assert hSettings.locator('details[open]').count()==2
    assert hSettings.locator('[name=defaultZoom]').is_visible()
    hDigital=hSettings.locator('[name=digitalZoom]')
    assert hDigital.is_checked()
    hSettings.locator('[name=defaultZoom]').fill('22')
    hDigital.uncheck()
    assert hSettings.locator('[name=defaultZoom]').input_value()=='19'
    hSettings.locator('#s-save').click()
    oPage.wait_for_function('window.oSaved?.digitalZoom===false && window.oSaved.defaultZoom===19')
    oPage.keyboard.press('Escape')
    oPage.locator('#hc-navigation-app-menu').click()
    oPage.get_by_role('menuitem',name='Settings').click()
    assert not hDigital.is_checked()
    hSettings.locator('.hc-nav-card').filter(has_text='GPS tracks').click()
    with oPage.expect_file_chooser() as oChooser:
        hSettings.get_by_role('button',name='Import GPX, FIT or ZIP').click()
    assert oChooser.value.is_multiple();oChooser.value.set_files([])
    hSettings.locator('.hc-nav-card').filter(has_text='GPS tracks').click()
    hSettings.locator('.hc-nav-card').nth(0).click();assert hSettings.locator('[name=defaultZoom]').is_visible()
    hSettings.locator('.hc-nav-card').nth(1).click();assert hSettings.get_by_label('Card width (%)').is_visible()
    hSettings.locator('.hc-nav-card').nth(2).click();hSettings.locator('#s-mapy-key').wait_for();assert hSettings.locator('#s-map-diagnostics>div').first.evaluate("h=>getComputedStyle(h).display==='grid'")
    assert hSettings.locator('#s-mapy-key').evaluate("h=>h.getBoundingClientRect().width>200")
    oPage.screenshot(path='/tmp/nav118-settings.png')
    hSettings.locator('.hc-nav-card').first.click();oPage.screenshot(path='/tmp/nav118-settings-collapsed.png');oPage.keyboard.press('Escape')
    # Skutečné kliknutí na čáru canvas; první dvě trasy jsou blízko, třetí je mimo výřez.
    oPage.locator('#hc-navigation-tracks input[type=file]').set_input_files([{'name':'near-blue.gpx','mimeType':'application/gpx+xml','buffer':b'<gpx><rte><rtept lat="49" lon="16"><ele>100</ele></rtept><rtept lat="49" lon="16.005"><ele>120</ele></rtept></rte></gpx>'},{'name':'near-red.gpx','mimeType':'application/gpx+xml','buffer':b'<gpx><rte><rtept lat="49.001" lon="16"/><rtept lat="49.001" lon="16.005"/></rte></gpx>'},{'name':'far-green.gpx','mimeType':'application/gpx+xml','buffer':b'<gpx><rte><rtept lat="50" lon="17"/><rtept lat="50" lon="17.005"/></rte></gpx>'}])
    hBlue=oPage.get_by_role('button',name='near-blue.gpx',exact=True);hRed=oPage.get_by_role('button',name='near-red.gpx',exact=True);hGreen=oPage.get_by_role('button',name='far-green.gpx',exact=True)
    hGreen.wait_for();hBlue.click();assert hBlue.get_attribute('aria-current')=='true';assert not oPage.locator('.hc-navigation-track-details').is_visible()
    # Najde neprůhledný pixel skutečné červené trasy a klikne na něj v mapě.
    oPixel=oPage.locator('.hc-navigation-track-canvas').evaluate("""h=>{const c=h.getContext('2d'),a=c.getImageData(0,0,h.width,h.height).data,r=h.getBoundingClientRect();for(let y=50;y<h.height-50;y++){for(let x=50;x<h.width-50;x++){const i=(y*h.width+x)*4;if(a[i]===198&&a[i+1]===40&&a[i+2]===40&&a[i+3]===255)return {x:r.left+x*r.width/h.width,y:r.top+y*r.height/h.height};}}return null;}""")
    assert oPixel is not None, 'near route should be visible after fit';oPage.mouse.click(oPixel['x'],oPixel['y']);assert hRed.get_attribute('aria-current')=='true' and hBlue.get_attribute('aria-current') is None
    assert '3 / 3' in oPage.locator('.hc-navigation-track-summary').inner_text();assert not oPage.locator('.hc-navigation-track-details').is_visible()
    hGreen.click();assert hGreen.get_attribute('aria-current')=='true'
    assert oPage.locator('.hc-navigation-track-canvas').evaluate("h=>{const a=h.getContext('2d').getImageData(0,0,h.width,h.height).data;for(let i=0;i<a.length;i+=4)if(a[i]===8&&a[i+1]===127&&a[i+2]===91&&a[i+3]===255)return true;return false}")
    assert '3 / 3' in oPage.locator('.hc-navigation-track-summary').inner_text()
    # Otevření detailu vzdálené modré trasy nemění výběr; pohyb po grafu ji přesune do viditelné mapy.
    oPage.locator('.hc-navigation-track-more').first.click();oPage.get_by_role('button',name='Ride detail').click()
    hDetail=oPage.locator('.hc-navigation-track-details');hGraph=hDetail.locator('.hc-navigation-track-profile').first
    hGraph.scroll_into_view_if_needed();oBox=hGraph.bounding_box();oPage.mouse.move(oBox['x']+oBox['width']-10,oBox['y']+oBox['height']/2)
    hCursor=oPage.locator('.hc-navigation-track-map-cursor');assert hCursor.is_visible()
    assert hCursor.evaluate('h=>{const r=h.getBoundingClientRect(),c=document.querySelector(".hc-navigation-track-details").getBoundingClientRect();const x=r.left+r.width/2,y=r.top+r.height/2;return x<c.left||x>c.right||y<c.top||y>c.bottom;}')
    assert '3 / 3' in oPage.locator('.hc-navigation-track-summary').inner_text()
    hDetail.get_by_role('button',name='Close',exact=True).click();assert not hCursor.is_visible()
    # 1.1.9: skutečný scroll panel; test obou směrů s dostatečným prostorem.
    hMoreFirst=oPage.locator('.hc-navigation-track-more').first
    hMoreFirst.evaluate('h=>h.scrollIntoView({block:"start"})');hMoreFirst.click()
    assert oPage.locator('.hc-navigation-track-floating').get_attribute('data-placement')=='below'
    oPage.keyboard.press('Escape')
    # New accordion has fewer rows above the tracks. Create a constrained real viewport for the upper-placement scenario.
    oPage.set_viewport_size({'width':1400,'height':430});oPage.wait_for_function("document.querySelector('.hc-navigation-sidebar-scroll').getBoundingClientRect().bottom<=431")
    hMore=oPage.locator('.hc-navigation-track-more').last
    hMore.evaluate('h=>{const sc=h.closest(".hc-navigation-sidebar-scroll");const r=h.getBoundingClientRect(),b=sc.getBoundingClientRect();sc.scrollTop+=r.bottom-b.bottom+12;}');hMore.click()
    hMenu=oPage.locator('.hc-navigation-track-floating')
    assert hMenu.is_visible()
    assert hMenu.get_attribute('data-placement')=='above'
    assert hMenu.evaluate('h=>{const r=h.getBoundingClientRect(),a=document.querySelector(".hc-navigation-track-more[aria-expanded=true]").getBoundingClientRect();return r.top>=0&&r.bottom<=innerHeight&&((h.dataset.placement==="above"&&r.bottom<=a.top)||(h.dataset.placement==="below"&&r.top>=a.bottom)||(h.dataset.placement==="overlay"));}')
    oPage.keyboard.press('Escape');assert hMenu.count()==0
    oPage.set_viewport_size({'width':1400,'height':900});hGreen.dblclick();hEdit=oPage.locator('.hc-navigation-track-rename');assert hEdit.input_value()=='far-green.gpx';hEdit.fill('Cancelled name');hEdit.press('Escape');assert hGreen.is_visible()
    hGreen.dblclick();hEdit.fill('Far renamed');hEdit.press('Enter');oPage.get_by_role('button',name='Far renamed',exact=True).wait_for()
    # Mobilní regresní test pokračuje se stejnými třemi syntetickými trasami.
    oPage.set_viewport_size({'width':390,'height':840});oPage.wait_for_function("document.querySelector('#hc-navigation-app').dataset.coreLayout==='mobile'");assert not hResize.is_visible();assert oPage.locator('#hc-navigation-map-settings').is_visible();oPage.locator('#hc-navigation-map-settings').click();assert oPage.get_by_role('menuitem',name='Settings').is_visible();assert hSearch.is_visible();assert hBar.evaluate('(h)=>h.parentElement.id==="hc-navigation-app"');oPage.get_by_role('menuitem',name='Map layer').click();assert hPop.is_visible();oPage.keyboard.press('Escape');oPage.locator('#hc-navigation-map-menu').click();assert oPage.locator('#hc-navigation-app').evaluate("h=>h.classList.contains('hc-navigation-sidebar-open')")
    oPage.wait_for_function("!document.querySelector('#hc-navigation-tracks input[type=file]').disabled");oPage.locator('#hc-navigation-tracks input[type=file]').set_input_files([{'name':'one.gpx','mimeType':'application/gpx+xml','buffer':b'<gpx><rte><rtept lat="49" lon="16"/><rtept lat="49.01" lon="16"/></rte></gpx>'},{'name':'two.gpx','mimeType':'application/gpx+xml','buffer':b'<gpx><rte><rtept lat="49" lon="16"/><rtept lat="49.02" lon="16"/></rte></gpx>'}])
    oPage.get_by_role('button',name='two.gpx',exact=True).wait_for();oPage.locator('.hc-navigation-track-more').last.click();oPage.get_by_role('button',name='Rename',exact=True).click();oPage.locator('.hc-navigation-track-rename').fill('Cycling trip');oPage.locator('.hc-navigation-track-rename').press('Enter');oPage.get_by_role('button',name='Cycling trip',exact=True).wait_for();oPage.locator('.hc-navigation-track-more').last.click();oPage.get_by_role('button',name='Move up',exact=True).click();assert oPage.locator('.hc-navigation-track-row').nth(3).get_by_role('button',name='Cycling trip',exact=True).is_visible()
    assert not aErrors,aErrors
    print('PASS: desktop/mobile title, menu, keyboard width, stored preference, ellipsis, move place/list, cycle exclusion, collapsible settings, map diagnostics, bidirectional GPS focus and offscreen fit, drawer, plain About label, menu above/below and inline double-click rename (mock server).')
    oBrowser.close()
