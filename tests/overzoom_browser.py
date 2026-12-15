"""2026-12-15 / 1.8.9: kontrola vypnutého přiblížení.
2026-12-15 / 1.8.8: ověření měřítka, projekce a opakovaného použití dlaždic.
Předpony p cesta, o objekt, h prvek, n číslo, a pole, s text.
"""
from pathlib import Path
from playwright.sync_api import sync_playwright
import os, sys

pCore=Path(sys.argv[1]).resolve()
pSource=Path(__file__).resolve().parents[1]/'src'
with sync_playwright() as oRuntime:
    oBrowser=oRuntime.chromium.launch(executable_path=os.environ.get('CHROMIUM','/usr/bin/chromium'))
    oPage=oBrowser.new_page(viewport={'width':1400,'height':900})
    oPage.set_default_timeout(4000)
    aErrors=[]
    oPage.on('pageerror',lambda oError:aErrors.append(str(oError)))
    oPage.set_content('<div id="hc-navigation-app" data-user-id="test" data-app-version="1.8.8" data-required-core-version="0.31.4" data-required-core-api-version="1"></div>')
    for pStyle in (pCore/'src/css/workspace.css',pSource/'css/style.css'):
        oPage.add_style_tag(path=pStyle)
    oPage.add_script_tag(path=pCore/'src/js/hc_shared_app_core.js')
    oPage.evaluate("""()=>{
        window.OC={generateUrl:sUrl=>sUrl,requestToken:'test'};
        window.t=(sApp,sKey)=>sKey;
        window.aLoads=[];
        Object.defineProperty(window,'localStorage',{value:{getItem:()=>null,setItem:()=>{},removeItem:()=>{}}});
        const oCore=window.HcSharedAppCore;
        window.HcSharedAppCore={...oCore,about:{...oCore.about,register:()=>{}},
            lists:{...oCore.lists,list:async()=>[],sharedPlaces:async()=>[]},
            settings:{create:()=>({load:async()=>({defaultZoom:19}),save:async()=>{}})},
            maps:{...oCore.maps,providers:{list:async()=>[
                {id:'osm',enabled:true,mapsets:['basic']},
                {id:'mapy',enabled:true,configured:true,mapsets:['outdoor','aerial','names-overlay']}
            ]},tileTemplate:(sProvider,sSet)=>sProvider+'/'+sSet+'/{z}/{x}/{y}',
            createTileLoader:()=>({destroy:()=>{},load:async sUrl=>{
                aLoads.push(sUrl);
                return new Blob(['<svg xmlns="http://www.w3.org/2000/svg" width="256" height="256"/>'],{type:'image/svg+xml'});
            }})}};
    }""")
    oPage.add_script_tag(path=pSource/'js/core-lists-adapter.js')
    oPage.add_script_tag(path=pSource/'js/tracks.js')
    sApp=(pSource/'js/app.js').read_text()
    oPage.add_script_tag(content=sApp.replace('async function init(){',
        'window.oProbe={state,renderMap,projectTrackPoint};async function init(){'))
    oPage.wait_for_selector('#hc-navigation-tiles img')
    hScale=oPage.locator('.hc-navigation-scale')
    hMap=oPage.locator('#hc-navigation-map')
    oPage.evaluate('window.oTestPoint={lat:oProbe.state.lat,lon:oProbe.state.lon+0.00001}')
    for sLayer in ['osm','cyclosm','topo','satelliteLabels','satellite']:
        oPage.evaluate('sLayer=>{oProbe.state.layer=sLayer;oProbe.renderMap()}',sLayer)
        oPage.wait_for_function("Array.from(document.querySelectorAll('#hc-navigation-tiles img')).every(hImage=>hImage.style.visibility==='visible')")
        nInitial=oPage.evaluate('aLoads.length')
        oBefore=oPage.evaluate('oProbe.projectTrackPoint(oTestPoint)')
        oBox=hMap.bounding_box()
        for nZoom in [20,21,22,22,21,20,19]:
            nOld=int(hScale.get_attribute('data-zoom'))
            hMap.dispatch_event('wheel',{'deltaY':-100 if nZoom>=nOld else 100,
                'clientX':oBox['x']+oBox['width']/2+83,'clientY':oBox['y']+oBox['height']/2+41})
            assert int(hScale.get_attribute('data-zoom'))==nZoom
            nFactor=2**(nZoom-19)
            assert oPage.evaluate('aLoads.length')==nInitial
            assert oPage.evaluate("aLoads.every(sUrl=>Number(sUrl.split('/')[2])<=19)")
            assert oPage.locator('#hc-navigation-tiles img').evaluate_all(
                '(aImages,nWidth)=>aImages.length>0&&aImages.every(hImage=>hImage.width===nWidth&&hImage.height===nWidth)',256*nFactor)
            oAfter=oPage.evaluate('oProbe.projectTrackPoint(oTestPoint)')
            for sAxis,sSize,nOffset in [('x','width',83),('y','height',41)]:
                nAnchor=oBox[sSize]/2+nOffset
                assert abs(oAfter[sAxis]-nAnchor-(oBefore[sAxis]-nAnchor)*nFactor)<0.02
            if nZoom==22:
                assert hScale.inner_text()=='2 m'
                assert 80<hScale.bounding_box()['width']<84
    # Syntetické dotyky nemají skutečný systémový ukazatel pro zachycení.
    hMap.evaluate('hMap=>{hMap.setPointerCapture=()=>{}}')
    for sEvent,nPointer,nX in [('pointerdown',10,600),('pointerdown',11,640),('pointermove',11,920),
                               ('pointerup',11,920),('pointerup',10,600)]:
        hMap.dispatch_event(sEvent,dict(pointerType='touch',pointerId=nPointer,clientX=nX,clientY=360))
    assert hScale.get_attribute('data-zoom')=='22'
    oPage.evaluate('oProbe.state.settings.digitalZoom=false;oProbe.state.zoom=19;oProbe.renderMap()')
    hMap.dispatch_event('wheel',{'deltaY':-100,'clientX':600,'clientY':360})
    assert hScale.get_attribute('data-zoom')=='19'
    assert not aErrors,aErrors
    oBrowser.close()
    print('PASS: all layers, zoom 19–22 and back, scale, projected coordinates and tile reuse')
