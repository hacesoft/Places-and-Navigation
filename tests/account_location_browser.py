#!/usr/bin/env python3
"""2026-12-14 / 1.8.4: záložky, výběr více cest a průběh.
2026-12-14 / 1.8.3: kontrola přepínání karet nastavení.
2026-12-14 / 1.8.1: smíšená galerie a uvolnění přehrávače.
2026-12-14 / 1.8.0: vrstva fotografií, skupiny, vypnutí a oprávnění.
2026-12-11 / 1.7.6: skutečné tlačítko Moje poloha a synchronizovaný zdroj účtu.
Předpony: p cesta, o objekt, h prvek, n číslo, a pole, s text.
"""
from pathlib import Path
from playwright.sync_api import sync_playwright
import sys, tempfile
pCore=Path(sys.argv[1]).resolve(); pNav=Path(__file__).resolve().parents[1]
with sync_playwright() as oPw:
    oBrowser=oPw.chromium.launch(executable_path=sys.argv[2] if len(sys.argv)>2 else '/usr/bin/chromium',args=['--no-sandbox']);oPage=oBrowser.new_page(viewport={'width':1400,'height':900});oPage.set_default_timeout(5000)
    aErrors=[];oPage.on('pageerror',lambda oError:(aErrors.append(str(oError)),print('PAGE ERROR:',oError,flush=True)))
    oFixture=tempfile.NamedTemporaryFile(suffix='.html');Path(oFixture.name).write_text('<html><style>body{margin:0;--color-main-background:white;--color-main-text:black;--color-border:#ccc;--color-primary-element:#0082c9;--color-background-hover:#ddd;--color-text-maxcontrast:#555;--color-primary-element-text:white}button{cursor:pointer;min-height:32px}</style><div id="hc-navigation-app" data-app-version="1.1.9" data-user-id="tester" data-required-core-version="0.31.4" data-required-core-api-version="1"></div></html>')
    oPage.set_content(Path(oFixture.name).read_text());oPage.evaluate('()=>{let n=0;if(!crypto.randomUUID)crypto.randomUUID=()=>"00000000-0000-4000-8000-"+String(++n).padStart(12,"0");const m=new Map();Object.defineProperty(window,"localStorage",{value:{getItem:k=>m.get(k)||null,setItem:(k,v)=>m.set(k,v),removeItem:k=>m.delete(k)}})}');oPage.add_style_tag(path=str(pCore/'src/css/workspace.css'));oPage.add_style_tag(path=str(pNav/'src/css/style.css'));oPage.add_script_tag(path=str(pCore/'src/js/hc_shared_app_core.js'))
    oPage.evaluate('''()=>{const c=window.HcSharedAppCore;window.OC={generateUrl:x=>x.includes("/api/picker")?"https://nav.test"+x:x,requestToken:'test'};window.t=(a,b)=>b;window.calls=[];window.lists=[{id:'a',title:'A very long name for a list '.repeat(5),icon:'📁',owner:'tester',permission:'owner'},{id:'b',title:'Target',owner:'tester',permission:'owner'},{id:'c',title:'Child',parent_id:'a',owner:'tester',permission:'owner'},{id:'r',title:'Read only',owner:'other',permission:'read'}];window.places=[{id:'p',list_id:'a',name:'A very long place name '.repeat(5),lat:49,lon:16,permission:'owner'}];window.HcSharedAppCore={...c,about:{...c.about,register:()=>{}},settings:{create:()=>({load:async()=>({}),save:async()=>{}})},maps:{...c.maps,providers:{list:async()=>[]}},lists:{...c.lists,list:async()=>window.lists,places:async(ns,id)=>window.places.filter(p=>p.list_id===id),sharedPlaces:async()=>[],update:async(ns,id,v)=>{window.calls.push(['list',id,v]);Object.assign(window.lists.find(l=>l.id===id),v)},movePlace:async(ns,id,p,t)=>{window.calls.push(['move',p,t]);window.places.find(x=>x.id===p).list_id=t},updatePlace:async(ns,id,p,v)=>{window.calls.push(['place',p,v]);Object.assign(window.places.find(x=>x.id===p),v)}},logger:{...c.logger,error:(...x)=>console.error(...x)}};}''')
    oPage.evaluate('''()=>{const aRows=[];const oFiles=new Map();let nId=0;const fnFetch=window.fetch;window.fetch=async(sUrl,oOptions={})=>{if(!String(sUrl).includes('/api/tracks'))return fnFetch(sUrl,oOptions);const sMethod=oOptions.method||'GET',sPath=String(sUrl).split('/api/tracks')[1],aParts=sPath.split('/').filter(Boolean),oBody=oOptions.body?JSON.parse(oOptions.body):{};if(!sPath&&sMethod==='GET')return Response.json({items:aRows});if(!sPath&&sMethod==='POST'){const sId=String(++nId),aData=Uint8Array.from(atob(oBody.data),s=>s.charCodeAt(0)),oRow={id:sId,name:oBody.name,filename:oBody.filename,track_index:oBody.trackIndex,byte_count:aData.length,permission:'owner'};aRows.push(oRow);oFiles.set(sId,aData);return Response.json(oRow);}if(aParts[1]==='file')return new Response(oFiles.get(aParts[0]));if(sMethod==='PUT'){const oRow=aRows.find(oRow=>oRow.id===aParts[0]);oRow.name=oBody.name;return Response.json(oRow);}return Response.json({error:'Not found'},{status:404});}}''')
    oPage.evaluate("""()=>{window.navUrls=[];window.open=(u)=>{window.navUrls.push(u);return null};window.gpsMode='success';window.gpsRequests=0;Object.defineProperty(navigator,'geolocation',{configurable:true,value:{watchPosition:()=>1,clearWatch:()=>{},getCurrentPosition:(ok,fail)=>{window.gpsRequests++;setTimeout(()=>window.gpsMode==='success'?ok({coords:{latitude:49.21,longitude:16.61,accuracy:10},timestamp:Date.now()}):fail({code:1,message:'denied'}),50)}}})}""")
    # Real app and live module; account state comes from a simulated server, not a local geolocation stub.
    oPage.evaluate('''()=>{const f=window.fetch;window.accountPoint={lat:49.22,lon:16.62,accuracy:5};window.localCallback=null;Object.defineProperty(navigator,'geolocation',{configurable:true,value:{watchPosition:ok=>{localCallback=ok;return 1},clearWatch:()=>{},getCurrentPosition:ok=>ok({coords:{latitude:48,longitude:15,accuracy:500},timestamp:Date.now()})}});window.fetch=async(url,o={})=>{if(!String(url).includes('/api/live/'))return f(url,o);const p=String(url).split('/api/live/')[1],n=Math.floor(Date.now()/1000);if(p==='incoming')return Response.json({items:[],serverNow:n});if(p==='settings')return Response.json({serverNow:n,recipients:['reader'],active:!!accountPoint,expires:accountPoint?n+90:0,received:accountPoint?n:0,mode:'dynamic',interval:30,devices:[{id:'a'.repeat(64),name:'Mobile phone',kind:'mobile',online:!!accountPoint,accuracy:5}],deviceEpoch:accountPoint?'b'.repeat(64):'',position:accountPoint?{...accountPoint,captured:n}:null,positionReceived:accountPoint?n:0,source:accountPoint?{id:'a'.repeat(64),name:'Mobile phone',kind:'mobile'}:null});return Response.json({error:'Unexpected write'},{status:403})}}''')
    for sName in ('core-lists-adapter.js','tracks.js','live-sampling.js','live-location.js','photos.js','app.js'):oPage.add_script_tag(path=str(pNav/'src/js'/sName))
    oPage.wait_for_function("document.querySelector('#hc-navigation-location-status').textContent.includes('Mobile phone')")
    oPage.locator('#hc-navigation-locate').click();oPage.wait_for_function("document.querySelector('#hc-navigation-location-status').textContent.includes('Mobile phone')")
    oPage.evaluate("localCallback({coords:{latitude:48,longitude:15,accuracy:500},timestamp:Date.now()})")
    assert 'Mobile phone' in oPage.locator('#hc-navigation-location-status').inner_text()
    assert oPage.locator('.hc-navigation-user-marker').count()==1
    oPage.evaluate('accountPoint=null');oPage.locator('#hc-navigation-locate').click();oPage.wait_for_function("!document.querySelector('#hc-navigation-location-status').textContent.includes('Mobile phone')")
    assert '500 m' in oPage.locator('#hc-navigation-location-status').inner_text()
    print('PASS: real My location button, account mobile sample, local watch does not overwrite; local fallback',flush=True)
    oPage.evaluate("""()=>{const fnFetch=window.fetch;window.fetch=async(sUrl,oArgs)=>{
      if(sUrl.includes('/api/settings/order')){window.savedCards=JSON.parse(oArgs.body).order;return Response.json({order:savedCards});}
      if(sUrl.includes('/photos/folders'))return Response.json({folders:sUrl.includes('path=Media')?['Trip','Family']:['Photos','Media']});
      if(sUrl.includes('/photos/configure'))window.savedPaths=JSON.parse(oArgs.body).folders;
      if(!sUrl.includes('/api/photos/'))return fnFetch(sUrl,oArgs);
      if(sUrl.includes('/points')) {
        const oQuery=new URLSearchParams(sUrl.split('?')[1]);
        const nLat=(Number(oQuery.get('north'))+Number(oQuery.get('south')))/2;
        const nLon=(Number(oQuery.get('east'))+Number(oQuery.get('west')))/2;
        const sKind=oQuery.get('kind');
        const aIds=sKind==='photo'?[1]:sKind==='video'?[2]:[1,2];
        return Response.json({items:aIds.map(nId=>({id:nId,lat:nLat,lon:nLon,name:nId===1?'test1.jpg':'test2.mp4',kind:nId===1?'photo':'video',path:nId===1?null:'Cesta A/test2.mp4',time:0}))});
      }
      window.photoTick=(window.photoTick||0)+1;return Response.json({sources:(window.savedPaths||['Photos']).map(path=>({path,seen:window.photoTick>1?40:20,total:100,gps:11,errors:0,state:5,last:1770000000})),admin:false,mode:'run',exif:true});
    }}""")
    oPage.locator('#hc-navigation-module-photos summary').click()
    hMode=oPage.locator('#hc-navigation-photos select:first-of-type')
    assert hMode.input_value()=='off'
    hMode.select_option('all')
    hMarker=oPage.locator('.hc-navigation-photo-layer button')
    hMarker.wait_for()
    assert hMarker.count()==1 and '2' in hMarker.inner_text()
    if len(sys.argv)>3:
        oPage.evaluate("OC.linkToRemote=()=> 'https://nav.test/remote.php/dav'")
        oPage.route('**/remote.php/dav/**',lambda oRoute:oRoute.fulfill(path=sys.argv[3],content_type='video/webm'))
    hMarker.click()
    assert oPage.locator('.hc-navigation-photo-view a').inner_text()=='test1.jpg'
    oPage.locator('.hc-navigation-photo-view button').last.click()
    assert oPage.locator('.hc-navigation-photo-view a').inner_text()=='test2.mp4'
    hVideo=oPage.locator('.hc-navigation-photo-view video')
    assert hVideo.is_visible() and hVideo.get_attribute('src').endswith('/dav/files/tester/Cesta%20A/test2.mp4')
    assert hVideo.get_attribute('autoplay') is None
    if len(sys.argv)>3:
        oPage.evaluate("async()=>{const hVideo=document.querySelector('.hc-navigation-photo-view video'); hVideo.muted=true; await hVideo.play();}")
        oPage.wait_for_function("document.querySelector('.hc-navigation-photo-view video').currentTime>0")
    oPage.locator('.hc-navigation-photo-view button').first.click()
    assert hVideo.get_attribute('src') is None
    oPage.keyboard.press('Escape')
    hKind=oPage.locator('#hc-navigation-photos select').last
    hKind.select_option('video')
    hMarker.wait_for()
    assert hMarker.inner_text()=='🎬'
    hKind.select_option('photo')
    hMarker.wait_for()
    assert hMarker.inner_text()=='📷'
    hMode.select_option('off')
    assert hMarker.count()==0
    assert oPage.locator('#hc-navigation-photos input[placeholder]').count()==0
    oPage.locator('#hc-navigation-module-photos .hc-card-handle').click()
    oPage.locator('#hc-navigation-module-photos .hc-card-up').click()
    oPage.wait_for_function("window.savedCards?.[1]==='photos'")
    assert oPage.locator('[name=hc-navigation-main-section]').nth(1).get_attribute('id')=='hc-navigation-module-photos'
    oPage.evaluate("document.getElementById('hc-navigation-app-menu').click()")
    oPage.locator('[data-application-menu] button',has_text='Settings').last.click()
    oPage.locator('.hc-nav-card[data-media]').click()
    assert oPage.locator('.hc-navigation-photo-config progress').first.get_attribute('value')=='20'
    assert not oPage.get_by_role('button',name='Reindex',exact=True).count()
    oPage.locator('.hc-navigation-photo-config>section').first.get_by_role('button',name='Select folders').click()
    hBrowser=oPage.locator('.hc-media-browser')
    oPage.set_viewport_size({'width':390,'height':840})
    assert hBrowser.evaluate('h=>h.scrollWidth<=h.clientWidth+1')
    hBrowser.locator('section>div button',has_text='Media').click()
    hBrowser.locator('input[type=search]').fill('Tri')
    hBrowser.get_by_role('checkbox',name='Trip').check()
    hBrowser.locator('input[type=search]').fill('')
    hBrowser.get_by_role('checkbox',name='Family').check()
    oPage.wait_for_function("document.querySelector('.hc-navigation-photo-config progress').value===40",timeout=11000)
    assert hBrowser.get_by_role('checkbox',name='Trip').is_checked()
    hBrowser.locator('footer button.primary').click()
    oPage.locator('#s-save').click()
    oPage.wait_for_function("window.savedPaths?.join(',')==='Photos,Media/Trip,Media/Family'")
    oPage.locator('.hc-navigation-photo-config progress').nth(2).wait_for()
    assert oPage.locator('.hc-navigation-photo-config progress').count()==3
    oPage.locator('#s-tab-about').click()
    assert not oPage.locator('#s-panel-general').is_visible()
    oPage.locator('.hc-nav-card[data-media]').click()
    assert oPage.locator('.hc-navigation-photo-config').is_visible()
    print('PASS: card order and folder picker')
    print('PASS: photo cluster, gallery, type filters, hidden layer and regular user settings')
    oPage.set_content('<section id="widget"></section>')
    oPage.evaluate('''()=>{window.OCA={Dashboard:{register:(sId,fnRender)=>{window.renderWidget=fnRender;}}};
      window.OC={generateUrl:sUrl=>sUrl,requestToken:"test"};window.t=(sApp,sKey)=>sKey;
      window.fetch=async()=>Response.json({order:["photos","places","tracks","people"]});}''')
    oPage.add_script_tag(path=str(pNav/'src/js/dashboard.js'))
    oPage.evaluate("()=>renderWidget(document.querySelector('#widget'))")
    assert oPage.locator('#widget a').count()==4
    assert oPage.locator('#widget a').first.get_attribute('href')=='/apps/hc_navigation?section=photos'
    print('PASS: dashboard links and personal order')
    assert not aErrors,aErrors;oBrowser.close()
