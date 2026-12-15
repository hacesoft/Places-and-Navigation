"""2026-12-15 / 1.8.11: kontrola souhrnu fotografií a označení průběžného výsledku.
2026-12-15 / 1.8.10: obnovení fotografie a ověření startu se skrytou vrstvou.
2026-12-15 / 1.8.9: rozsah, kalendář, stránkování a cache.
2026-12-15 / 1.8.7: fotky výřezu, otevření a skrytí panelu.
2026-12-15 / 1.8.6: kontrola rezervy, změny měřítka a počtu požadavků.
2026-12-15 / 1.8.5: náhledy, zoom a stránkování na simulovaném API.
Předpony p cesta, o objekt, h prvek, n číslo, a pole, s text, fn funkce.
"""
from pathlib import Path
from shutil import which
from playwright.sync_api import sync_playwright, expect

pSource = Path(__file__).resolve().parents[1] / 'src'
with sync_playwright() as oRuntime:
    oBrowser = oRuntime.chromium.launch(executable_path=which('chromium'))
    oPage = oBrowser.new_page(timezone_id='Europe/Prague')
    oPage.set_default_timeout(3500)
    oPage.route('https://navigation.test/',lambda oRoute:oRoute.fulfill(content_type='text/html',body='<html></html>'))
    oPage.goto('https://navigation.test/')
    oPage.set_content('<main id="hc-navigation-app"><section style="position:relative;width:650px;height:340px"></section><details><summary>Photos</summary><aside></aside></details></main>')
    oPage.add_style_tag(path=pSource / 'css/style.css')
    oPage.add_script_tag(path=pSource / 'js/photos.js')
    oPage.route('https://test.invalid/**', lambda oRoute: oRoute.abort() if 'fileId=3&' in oRoute.request.url else
                oRoute.fulfill(content_type='image/svg+xml', body='<svg xmlns="http://www.w3.org/2000/svg" width="96" height="96"><rect width="96" height="96" fill="green"/></svg>'))
    oPage.evaluate("""() => {
        window.OC={generateUrl:sUrl=>'https://test.invalid'+sUrl};
        window.nZoom=1;window.nLevel=11;window.nCalls=0;window.nPan=0;
        window.nTotal=2573;
        window.oPhotoOptions={
            sUid:"tester",
            hMap:document.querySelector('section'),hHost:document.querySelector('aside'),
            fnTr:sText=>sText,fnBounds:()=>({west:nPan,east:nPan+4,south:48,north:50}),
            fnZoom:()=>nLevel,fnFocus:(nX,nY,nStep)=>Boolean(nLevel+=nStep),
            fnProject:oItem=>({x:105+oItem.lon*nZoom,y:120}),
            fnDialog:(sTitle,hContent)=>document.body.append(hContent),
            //** -------------------------------------------------------------------
            /** Z URL vrátí meze archivu nebo stránku testovacích médií bez síťového provozu. */
            async fnApi(sUrl) {
                const nEarly=Date.parse('2026-03-29T00:01')/1000,nLate=Date.parse('2026-03-30T23:59:59')/1000;
                if(sUrl.includes('/status?summary=1')) return {
                    sources:[{path:'photo',done:false,seen:500,total:1500,gps:300,state:5}],
                    exif:true,mode:'run',scanning:true,photoSummary:{total:1200,gps:300,partial:false}
                };
                if(sUrl.includes('/period?')) return {from:nEarly,to:nLate};
                nCalls++;
                const nStart=Number(new URL(sUrl,'https://test.invalid').searchParams.get('after'));
                const nEnd=Math.min(nStart+Number(new URL(sUrl,"https://test.invalid").searchParams.get("limit")),nTotal);
                const aItems=[];
                for(let nId=nStart+1;nId<=nEnd;nId++) {
                    aItems.push({id:nId,time:nId===1?nEarly:nLate,kind:nId===1?'video':'photo',name:'file'+nId,lon:nPan===15&&nId<=100?1000:(nId===3?20:0)});
                }
                return {items:aItems,next:nEnd<nTotal?nEnd:null};
            }
        };
        window.oPanel=HcNavigationPhotos(oPhotoOptions);
    }""")
    hMode = oPage.locator('aside select').first
    oPage.locator('summary').first.click()
    hPane=oPage.locator('.hc-navigation-media-pane')
    expect(hPane).to_be_visible()
    expect(hMode).to_have_value('all')
    hButtons = oPage.locator('.hc-navigation-photo-layer button')
    expect(hButtons).to_have_count(1)
    expect(hButtons.locator('.hc-navigation-photo-count')).to_have_text('2573')
    expect(hButtons.locator('.hc-navigation-photo-play')).to_be_visible()
    expect(hButtons.locator('img')).to_have_css('width','48px')
    oPage.wait_for_function("document.querySelector('button img')?.naturalWidth===96")
    oPage.evaluate("window.hOriginal=document.querySelector('button img')")
    hButtons.click()
    assert oPage.evaluate("nLevel===12 && nCalls===11")
    expect(oPage.locator('.hc-navigation-photo-view')).to_have_count(0)
    oPage.evaluate('nPan=0.8;oPanel.render()')
    oPage.wait_for_timeout(400)
    assert oPage.evaluate("nCalls===11")
    hButtons.click()
    expect(oPage.locator('.hc-navigation-photo-view a')).to_have_text('file2')
    oPage.evaluate('nZoom=4;nPan=0.9;oPanel.render()')
    expect(hButtons).to_have_count(2)
    expect(hButtons.first.locator('.hc-navigation-photo-count')).to_have_text('2572')
    assert oPage.evaluate("hOriginal===document.querySelector('button img')")
    expect(hButtons.last.locator('img')).to_have_count(0)
    expect(hButtons.last.locator('.hc-navigation-photo-count')).to_be_hidden()
    hButtons.last.click()
    expect(oPage.locator('.hc-navigation-photo-view a').last).to_have_text('file3')
    hMode.select_option('range')
    hSliders=oPage.locator('.hc-navigation-period input[type=range]')
    hInputs=oPage.locator('input[type=datetime-local]')
    expect(hInputs.first).to_have_value('2026-03-29T00:00')
    expect(hInputs.last).to_have_value('2026-03-30T23:59')
    hSingle=oPage.locator('.hc-navigation-period input[type=checkbox]')
    hSingle.check()
    expect(hPane.locator('strong')).to_have_text('Photos and videos · 1')
    hSliders.first.press('End')
    expect(hPane.locator('strong')).to_have_text('Photos and videos · 2572')
    oPage.locator('.hc-navigation-period summary').click()
    hInputs.last.fill('2026-03-30T23:58')
    hInputs.last.dispatch_event('change')
    expect(hPane.locator('strong')).to_have_text('Photos and videos · 0')
    hMode.select_option('all')
    expect(hPane.locator('strong')).to_have_text('Photos and videos · 2573')
    assert oPage.evaluate('nCalls===11')
    oPage.evaluate('nTotal=5100;nZoom=5;nPan=7;oPanel.render()')
    expect(oPage.locator('aside output')).to_contain_text('5000 · Zoom in')
    assert oPage.evaluate("nCalls===32")
    oPage.evaluate('nPan=15;nCalls=0;nTotal=5073;oPanel.render()')
    expect(oPage.locator('aside output')).to_have_text('Photos and videos · 4973')
    assert oPage.evaluate("nCalls===22")
    expect(hPane.locator('strong')).to_contain_text('4973')
    hTiles=hPane.locator('.hc-navigation-media-tile')
    expect(hTiles.first).to_have_attribute('title','file5073')
    assert 0<hTiles.count()<4973
    hTiles.first.click()
    expect(oPage.locator('.hc-navigation-photo-view a').last).to_have_text('file5073')
    hPane.locator('.hc-navigation-media-bar button').click()
    expect(hPane).to_be_hidden()
    expect(hButtons.first).to_be_visible()
    oPage.locator('.hc-navigation-media-ear').click()
    expect(hPane).to_be_visible()
    hMode.select_option('off')
    expect(hPane).to_be_hidden()
    expect(hTiles).to_have_count(0)
    expect(hButtons).to_have_count(0)
    oPage.evaluate('oPanel.destroy();oPanel=HcNavigationPhotos(oPhotoOptions)')
    expect(hMode).to_have_value('off')
    oPage.evaluate('document.querySelector("details").open=false')
    oPage.locator('summary').first.click()
    expect(hMode).to_have_value('off')
    hMode.select_option('range')
    expect(hInputs.first).to_have_value('2026-03-30T00:00')
    expect(hInputs.last).to_have_value('2026-03-30T23:58')
    hPane.locator('.hc-navigation-media-bar button').click()
    oPage.evaluate('oPanel.destroy();oPanel=HcNavigationPhotos(oPhotoOptions)')
    expect(hMode).to_have_value('range')
    expect(hInputs.last).to_have_value('2026-03-30T23:58')
    expect(hPane).to_be_hidden()
    expect(oPage.locator('.hc-navigation-media-ear')).to_be_visible()
    oPage.evaluate('oPanel.destroy();oPanel=HcNavigationPhotos({...oPhotoOptions,sStartup:"hidden"})')
    expect(hMode).to_have_value('off')
    expect(hPane).to_be_hidden()
    oPage.evaluate('oPanel.destroy();oPanel=HcNavigationPhotos({...oPhotoOptions,sUid:"other"})')
    expect(hMode).to_have_value('off')
    oPage.evaluate('document.body.append(oPanel.settings())')
    hSummary=oPage.locator('.hc-navigation-photo-summary')
    expect(hSummary).to_contain_text('Total photos · 1,200')
    expect(hSummary).to_contain_text('Photos with GPS · 300 (25%)')
    expect(hSummary).to_contain_text('Partial results')
    oPage.evaluate('oPanel.destroy()')
    oBrowser.close()
    print('PASS: photo thumbnails, count, grouping, gallery, fallback, pagination and cleanup')
