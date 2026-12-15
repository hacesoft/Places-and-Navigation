#!/usr/bin/env python3
"""2026-12-10 / 1.7.1: více jízd a výřez grafu.
2026-12-10 / 1.7.0: porovnání dvou jízd, společný kurzor a návrat do detailu.
2026-12-06 / 1.1.8: detail explicitní nabídkou.
2026-12-06 / 1.1.5: skutečné UI testy výběru, součtů, data, detailu a preferencí.
Předpony: a pole/bajty, n číslo, p cesta, s řetězec, o objekt, h DOM lokátor, b bool.
Vstup: rozbalený Core; syntetické trasy, žádná osobní data.
"""
from pathlib import Path
from playwright.sync_api import sync_playwright
import sys

pCore = Path(sys.argv[1]).resolve()
pNav = Path(__file__).resolve().parents[1]

def fixture(nLat, nElevation, nSeconds, sDate):
    """Vrátí anonymní dvoubodovou GPX trasu; volitelný čas a výška."""
    sEle1 = '<ele>100</ele>' if nElevation is not None else ''
    sEle2 = f'<ele>{100+nElevation}</ele>' if nElevation is not None else ''
    sTime1 = f'<time>{sDate}T00:00:00Z</time>' if sDate else ''
    sTime2 = f'<time>{sDate}T00:00:{nSeconds:02d}Z</time>' if sDate else ''
    return f'<gpx><trk><trkseg><trkpt lat="{nLat}" lon="0">{sEle1}{sTime1}</trkpt><trkpt lat="{nLat}" lon="0.01">{sEle2}{sTime2}</trkpt></trkseg></trk></gpx>'.encode()

with sync_playwright() as oPw:
    oBrowser = oPw.chromium.launch(executable_path='/usr/bin/chromium', args=['--no-sandbox'])
    oContext = oBrowser.new_context(locale='en-US',timezone_id='UTC',viewport={'width':1200,'height':800},device_scale_factor=2,accept_downloads=True)
    oPage = oContext.new_page()
    aErrors = []
    oPage.on('pageerror', lambda oError: aErrors.append(str(oError)))
    # Izolovaná fixture; simulace storage, navigaci na origin sandbox blokuje.
    oPage.set_content('<html><body><div id="hc-navigation-app" data-user-id="synthetic-test" style="display:flex;width:1100px;height:720px"><section id="hc-navigation-tracks" style="width:300px;overflow:auto"></section><div id="map" style="position:relative;width:800px;height:720px"></div></div></body></html>')
    oPage.evaluate('()=>{const m=new Map();Object.defineProperty(window,"localStorage",{value:{getItem:k=>m.get(k)||null,setItem:(k,v)=>m.set(k,v)}})}')
    oPage.set_default_timeout(5000)
    oPage.add_style_tag(path=str(pNav/'src/css/style.css'))
    oPage.add_script_tag(path=str(pCore/'src/js/hc_shared_app_core.js'))
    oPage.add_script_tag(path=str(pNav/'src/js/tracks.js'))
    oPage.evaluate('''()=>{window.mapEvents=0;const m=document.querySelector('#map');for(const e of ['pointerdown','pointermove','pointerup','wheel','click'])m.addEventListener(e,()=>window.mapEvents++);window.mount=()=>{window.panel?.destroy();window.panel=HcNavigationTracks({host:document.querySelector('#hc-navigation-tracks'),map:m,tracks:HcSharedAppCore.tracks,cardPreferences:window.cardPreferences,translate:x=>x,fit:()=>{},project:p=>({x:100+p.lon*100,y:100+p.lat}),refresh:()=>window.panel?.render(12)})};window.mount()}''')
    aFiles=[{'name':'one.gpx','mimeType':'application/gpx+xml','buffer':fixture(0,20,30,'2026-01-02')},{'name':'two.gpx','mimeType':'application/gpx+xml','buffer':fixture(0,-10,15,'2026-02-03')},{'name':'unknown.gpx','mimeType':'application/gpx+xml','buffer':fixture(0,None,0,None)}]
    hInput=oPage.locator('input[type=file]');hInput.set_input_files(aFiles)
    oPage.get_by_role('button',name='unknown.gpx',exact=True).wait_for()
    hSummary=oPage.locator('.hc-navigation-track-summary');hRows=oPage.locator('.hc-navigation-track-row');hDetail=oPage.locator('.hc-navigation-track-details')
    assert 'Jan 2, 2026' in oPage.locator('.hc-navigation-track-date').first.inner_text()
    assert 'Feb 3, 2026' in oPage.locator('.hc-navigation-track-date').nth(1).inner_text()
    assert '—' in oPage.locator('.hc-navigation-track-date').nth(2).inner_text()
    assert '3 / 3' in hSummary.inner_text() and '3.34 km' in hSummary.inner_text() and '00:00:45 (2/3)' in hSummary.inner_text(),hSummary.inner_text()
    assert '20 m (2/3)' in hSummary.inner_text() and '10 m (2/3)' in hSummary.inner_text()
    oPage.get_by_role('checkbox',name='Deselect all',exact=True).click();assert '0 / 3' in hSummary.inner_text() and '00:00:00' in hSummary.inner_text()
    hRows.first.locator('input[type=checkbox]').check();assert '1 / 3' in hSummary.inner_text() and '00:00:30' in hSummary.inner_text()
    oPage.get_by_role('checkbox',name='Invert selection',exact=True).click();assert not hRows.first.locator('input[type=checkbox]').is_checked() and hRows.nth(1).locator('input[type=checkbox]').is_checked() and '00:00:15 (1/2)' in hSummary.inner_text()
    assert oPage.get_by_role('checkbox',name='Select all',exact=True).evaluate('h=>h.indeterminate')
    assert not oPage.get_by_role('checkbox',name='Invert selection',exact=True).is_checked()
    assert not oPage.get_by_role('checkbox',name='Deselect all',exact=True).is_checked()
    assert oPage.locator('#hc-navigation-tracks').get_by_role('button',name='Import GPX, FIT or ZIP').count()==0
    with oPage.expect_file_chooser() as oChooser:
        oPage.evaluate('panel.openImport()')
    assert oChooser.value.is_multiple()
    oChooser.value.set_files([])
    # Explicit Detail must not change the checkbox selection.
    hRows.first.locator('.hc-navigation-track-more').click();oPage.get_by_role('button',name='Ride detail',exact=True).click();assert hDetail.is_visible() and '2 / 3' in hSummary.inner_text()
    assert hDetail.locator('.hc-navigation-track-profile').count()==1 and hDetail.locator('.hc-navigation-track-bin').count()==10
    oPage.evaluate('document.body.append(panel.settingsContent())');hPrefs=oPage.locator('.hc-navigation-track-card-settings');hPrefs.get_by_label('Chart horizontal axis').select_option('distance');hDetail.locator('.hc-navigation-track-position').fill('1');assert '120 m' in hDetail.locator('output').inner_text()
    assert hDetail.locator('.hc-navigation-track-card-settings').count()==0
    hPrefs.get_by_label('Card opacity (%)').fill('60');hPrefs.get_by_label('Card width (%)').fill('75');hPrefs.get_by_label('Card height (%)').fill('70');hPrefs.evaluate('(h)=>h.remove()')
    assert hDetail.evaluate('(h)=>h.style.width')=='588px' and hDetail.evaluate('(h)=>h.style.getPropertyValue("--hc-track-card-opacity")')=='60%'
    hHandle=hDetail.locator('.hc-navigation-track-card-handle');oBox=hHandle.bounding_box();nBefore=hDetail.evaluate('(h)=>h.offsetLeft');oPage.mouse.move(oBox['x']+20,oBox['y']+12);oPage.mouse.down();oPage.mouse.move(oBox['x']+65,oBox['y']+35,steps=5);oPage.mouse.up();assert hDetail.evaluate('(h)=>h.offsetLeft')>nBefore
    assert oPage.evaluate('mapEvents')==0
    hHandle.focus();oPage.keyboard.press('ArrowLeft');assert hDetail.evaluate('(h)=>h.offsetLeft')>0
    hDetail.get_by_role('button',name='Close',exact=True).click();assert not hDetail.is_visible()
    oPage.get_by_role('checkbox',name='Select all',exact=True).click();assert '3 / 3' in hSummary.inner_text()
    # Verify rename and removal recompute totals; original exported unchanged.
    hRows.first.locator('.hc-navigation-track-more').click();oPage.get_by_role('button',name='Rename',exact=True).click();oPage.locator('.hc-navigation-track-rename').fill('Renamed ride');oPage.locator('.hc-navigation-track-rename').press('Enter');oPage.get_by_role('button',name='Renamed ride',exact=True).click();hRows.first.locator('.hc-navigation-track-more').click();oPage.get_by_role('button',name='Ride detail',exact=True).click()
    assert 'Renamed ride' in hDetail.locator('.hc-navigation-track-card-handle').inner_text()
    with oPage.expect_download() as oDownload:hDetail.get_by_role('button',name='Export original file').click()
    assert Path(oDownload.value.path()).read_bytes()==aFiles[0]['buffer']
    hRows.first.locator('.hc-navigation-track-more').click();oPage.get_by_role('button',name='Remove track',exact=True).click();assert '2 / 2' in hSummary.inner_text() and not hDetail.is_visible()
    oPage.evaluate('mount()');hInput.set_input_files(aFiles[:1]);hDetail.wait_for();assert hDetail.evaluate('(h)=>h.style.width')=='588px' and hDetail.evaluate('(h)=>h.style.getPropertyValue("--hc-track-card-opacity")')=='60%'
    oPage.evaluate("document.querySelector('#map').style.width='300px';document.querySelector('#map').style.height='240px'")
    oPage.wait_for_function("document.querySelector('.hc-navigation-track-details').offsetWidth <= 284 && document.querySelector('.hc-navigation-track-details').offsetHeight <= 224")
    # Ověří přesný podíl, návrat původní velikosti a maximální režim s okraji.
    oPage.wait_for_function("document.querySelector('.hc-navigation-track-details').offsetWidth === 213 && document.querySelector('.hc-navigation-track-details').offsetHeight === 180")
    oPage.evaluate("document.querySelector('#map').style.width='800px';document.querySelector('#map').style.height='720px'")
    oPage.wait_for_function("document.querySelector('.hc-navigation-track-details').offsetWidth === 588 && document.querySelector('.hc-navigation-track-details').offsetHeight === 493")
    oPage.evaluate('document.body.append(panel.settingsContent())');hPrefs=oPage.locator('.hc-navigation-track-card-settings');hPrefs.get_by_label('Card width (%)').fill('100');hPrefs.get_by_label('Card height (%)').fill('100');hPrefs.evaluate('(h)=>h.remove()')
    oPage.wait_for_function("document.querySelector('.hc-navigation-track-details').offsetWidth === 784 && document.querySelector('.hc-navigation-track-details').offsetHeight === 704")
    assert oPage.evaluate('panel.preferences().trackCardWidthPercent')==100
    oPage.evaluate("document.querySelector('#map').style.width='300px';document.querySelector('#map').style.height='240px'")
    oPage.wait_for_function("document.querySelector('.hc-navigation-track-details').offsetWidth === 284 && document.querySelector('.hc-navigation-track-details').offsetHeight === 224")
    assert hDetail.evaluate('(h)=>h.offsetLeft===8 && h.offsetTop===8')
    # Velký desktop, skutečné zvětšení nad bývalý pixelový strop a proporce grafu.
    oPage.set_viewport_size({'width':2100,'height':1400})
    oPage.evaluate("document.querySelector('#hc-navigation-app').style.width='2100px';document.querySelector('#map').style.width='1800px';document.querySelector('#map').style.height='1200px'")
    oPage.wait_for_function("document.querySelector('.hc-navigation-track-details').offsetWidth === 1784 && document.querySelector('.hc-navigation-track-details').offsetHeight === 1184")
    assert hDetail.locator('.hc-navigation-track-profile').first.evaluate('(h)=>h.getBoundingClientRect().width')>1100
    oPage.wait_for_function("(()=>{const h=document.querySelector('.hc-navigation-track-profile'),r=h.getBoundingClientRect();return r.width>1100 && Math.abs(h.width-r.width*2)<2 && Math.abs(h.height-r.height*2)<2})()")
    assert oPage.evaluate('panel.preferences().trackChartAxis')=='distance'
    assert hDetail.get_by_label('Chart horizontal axis').count()==0
    assert hDetail.get_by_label('Chart layout').count()==0
    # Starý serverový limit znamená 100 %, nové klíče mají přednost.
    oPage.evaluate("localStorage.setItem('hc_navigation:track-card:synthetic-test','{}');window.cardPreferences={width:1100,height:900,opacity:85};mount()")
    assert oPage.evaluate('panel.preferences().trackCardWidthPercent')==100 and oPage.evaluate('panel.preferences().trackCardHeightPercent')==100
    oPage.evaluate('window.cardPreferences={width:1100,height:900,widthPercent:55,heightPercent:60};mount()')
    assert oPage.evaluate('panel.preferences().trackCardWidthPercent')==55 and oPage.evaluate('panel.preferences().trackCardHeightPercent')==60
    # Porovnání: vynutí dvě trasy, GPX rychlost z času, rozdílné délky a obě značky.
    oPage.evaluate("document.querySelector('#hc-navigation-app').style.width='1100px';document.querySelector('#map').style.width='800px';document.querySelector('#map').style.height='720px';mount()")
    aCompareFiles=[
        {'name':'long.gpx','mimeType':'application/gpx+xml','buffer':fixture(0,20,30,'2026-01-02').replace(
            b'</trkpt><trkpt lat="0" lon="0.01">',b'</trkpt><trkpt lat="0" lon="0.003"><ele>105</ele><time>2026-01-02T00:00:10Z</time></trkpt><trkpt lat="0" lon="0.01">')},
        {'name':'short.gpx','mimeType':'application/gpx+xml','buffer':fixture(0.01,-10,15,'2026-02-03').replace(b'lon="0.01"',b'lon="0.004"')},
        {'name':'unknown.gpx','mimeType':'application/gpx+xml','buffer':fixture(0,None,0,None)},
    ]
    hInput.set_input_files(aCompareFiles)
    hRows.nth(2).wait_for()
    assert oPage.evaluate('panel.canCompare()')
    hRows.first.locator('.hc-navigation-track-more').click()
    oPage.get_by_role('button',name='Compare rides',exact=False).click()
    assert oPage.get_by_role('columnheader',name='C · unknown.gpx').is_visible()
    oPage.get_by_role('region',name='Compare rides').get_by_role('button',name='Close').click()
    hRows.nth(2).locator('input[type=checkbox]').uncheck()
    assert oPage.evaluate('panel.canCompare()')
    oPage.evaluate('panel.compareSelected()')
    hCompare=oPage.get_by_role('region',name='Compare rides')
    assert hCompare.is_visible()
    assert hCompare.get_by_role('columnheader',name='A · long.gpx').is_visible()
    assert hCompare.get_by_role('columnheader',name='B · short.gpx').is_visible()
    hRange=hCompare.get_by_role('slider',name='Comparison distance')
    hReadout=hCompare.locator('output')
    hMarkers=oPage.locator('.hc-navigation-compare-marker')
    assert 'A: 100 m' in hReadout.inner_text() and 'B: 100 m' in hReadout.inner_text()
    assert hMarkers.nth(0).is_visible() and hMarkers.nth(1).is_visible()
    hMetric=hCompare.get_by_label('Comparison metric')
    hMetric.select_option('speed')
    assert hCompare.get_by_text('GPS speed is estimated between recorded points when needed.').is_visible()
    hRange.fill('380')
    assert 'B:' in hReadout.inner_text() and hReadout.inner_text().count('km/h') == 2,hReadout.inner_text()
    hRange.fill('1000')
    assert 'B: —' in hReadout.inner_text() and not hMarkers.nth(1).is_visible()
    assert hMarkers.nth(0).is_visible()
    hCompare.get_by_label('Section end').fill('500')
    hCompare.get_by_role('button',name='Zoom selected section').click()
    assert hCompare.locator('.hc-navigation-track-axis').inner_text().splitlines()[-1]=='0.56 km'
    hCompare.get_by_role('button',name='Reset section zoom').click()
    hCanvas=hCompare.get_by_role('img')
    hCanvas.click(position={'x':53,'y':20})
    assert hMarkers.nth(1).is_visible()
    hRows.nth(1).locator('input[type=checkbox]').uncheck()
    assert not hCompare.is_visible() and hMarkers.filter(visible=True).count()==0
    hRows.first.locator('.hc-navigation-track-more').click()
    assert oPage.get_by_role('button',name='Compare rides',exact=False).is_disabled()
    oPage.keyboard.press('Escape')
    hRows.nth(2).locator('input[type=checkbox]').check()
    oPage.evaluate('panel.compareSelected()')
    assert 'B: —' in hCompare.locator('output').inner_text()
    hCompare.get_by_role('button',name='Close').click()
    hRows.first.locator('.hc-navigation-track-more').click()
    oPage.get_by_role('button',name='Ride detail',exact=True).click()
    assert oPage.get_by_role('region',name='Ride detail').is_visible()
    assert hMarkers.filter(visible=True).count()==0
    hDetail.get_by_label('Section end').fill('500')
    hDetail.get_by_role('button',name='Zoom selected section').click()
    assert hDetail.locator('.hc-navigation-track-axis').first.inner_text().splitlines()[-1]=='00:00:15'
    hDetail.get_by_role('button',name='Reset section zoom').click()
    assert hDetail.locator('.hc-navigation-track-axis').first.inner_text().splitlines()[-1]=='00:00:30'
    print('PASS: multi-ride comparison, section zoom, raw elevation, calculated GPX speed, map markers, shorter/missing data and ordinary ride detail.')
    assert not aErrors,aErrors
    print('PASS: dates, absent data, select/deselect/invert, aggregate totals, independent detail, profile/histogram, settings, drag/keyboard, map event isolation, rename/delete, byte-identical download, stored size and opacity, responsive bounds.')
    oBrowser.close()
