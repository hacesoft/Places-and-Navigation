#!/usr/bin/env python3
"""FIT: oddělení telemetrie a GPS, vizuální kontinuita, nativní statistiky.
2026-12-06 / 1.1.15: kontrola grafu nezávisle na bitmapovém rozlišení.
2026-12-06 / 1.1.12: kurzor mapy na skutečném vzorku, chybějící GPS, nezávislost výběru.
2026-12-06 / 1.1.10: nezávislá anonymní fixture a test vykreslení v Chromiu.
Předpony: a pole/bajty, n číslo, p cesta, s řetězec, o objekt, h lokátor.
Vstup: cesta k rozbalenému Core; výstup: PASS nebo výjimka. Bez sítě a osobních dat.
"""
from pathlib import Path
import struct
import sys
from playwright.sync_api import sync_playwright


def crc(aBytes):
    """Vrátí CRC16 FIT pro zadané bajty; nemění vstup."""
    nCrc = 0
    for nByte in aBytes:
        nCrc ^= nByte
        for _ in range(8):
            nCrc = (nCrc >> 1) ^ (0xA001 if nCrc & 1 else 0)
    return nCrc


def fixture():
    """Sestaví validní FIT s pauzou, jedním vzorkem bez GPS a jednou chybějící rychlostí."""
    nTime = 1100000000
    aData = bytes([0x40, 0, 0, 20, 0, 7, 253, 4, 0x86, 0, 4, 0x85, 1, 4, 0x85, 2, 2, 0x84, 5, 4, 0x86, 6, 2, 0x84, 13, 1, 1])
    aData += bytes([0x41, 0, 0, 21, 0, 3, 253, 4, 0x86, 0, 1, 0, 1, 1, 0])
    for nIndex, nDelta in enumerate([0, 1, 10, 11, 12]):
        if nIndex == 2:
            aData += bytes([1]) + struct.pack('<IBB', nTime + 2, 0, 4)
            aData += bytes([1]) + struct.pack('<IBB', nTime + 10, 0, 0)
        nPosition = 2147483647 if nIndex == 2 else nIndex * 10000
        nSpeed = 65535 if nIndex == 3 else 5000
        aData += bytes([0]) + struct.pack('<IiiHIHb', nTime + nDelta, nPosition, nPosition, 3000 + nIndex * 5, nIndex * 10000, nSpeed, 20 + nIndex)
    aData += bytes([0x42, 0, 0, 18, 0, 8, 2, 4, 0x86, 7, 4, 0x86, 8, 4, 0x86, 9, 4, 0x86, 14, 2, 0x84, 15, 2, 0x84, 57, 1, 1, 58, 1, 1, 2])
    aData += struct.pack('<IIIIHHbb', nTime, 12000, 4000, 40000, 4398, 5100, 22, 24)
    aHeader = struct.pack('<BBHI4s', 14, 0x20, 0, len(aData), b'.FIT')
    aFile = aHeader + struct.pack('<H', crc(aHeader)) + aData
    return aFile + struct.pack('<H', crc(aFile))


pCore = Path(sys.argv[1]).resolve()
pNav = Path(__file__).resolve().parents[1]
with sync_playwright() as oPw:
    oBrowser = oPw.chromium.launch(executable_path='/usr/bin/chromium', args=['--no-sandbox'])
    oPage = oBrowser.new_page(viewport={'width': 1200, 'height': 850})
    aErrors = []
    oPage.on('pageerror', lambda oError: aErrors.append(str(oError)))
    oPage.set_content('<div id="hc-navigation-app" style="display:flex;width:1100px;height:720px"><section id="host" style="width:300px;overflow:auto"></section><div id="map" style="position:relative;width:800px;height:720px"></div></div>')
    oPage.add_style_tag(path=str(pNav / 'src/css/style.css'))
    oPage.add_script_tag(path=str(pCore / 'src/js/hc_shared_app_core.js'))
    oPage.add_script_tag(path=str(pNav / 'src/js/tracks.js'))
    aFile = fixture()
    oTrack = oPage.evaluate('a=>{const t=HcSharedAppCore.tracks.parseFit(new Uint8Array(a).buffer)[0];return {samples:t.samples,segments:t.segments,summary:t.summary}}', list(aFile))
    assert len(oTrack['samples']) == 5 and [len(aSegment) for aSegment in oTrack['segments']] == [2, 2]
    assert oTrack['samples'][2]['lat'] is None and oTrack['samples'][2]['speed'] == 5 and oTrack['samples'][2]['timerBreakBefore'] is True
    assert oTrack['samples'][3]['speed'] is None
    assert oTrack['summary']['sensors'] == {'avgSpeed': 4.398, 'maxSpeed': 5.1, 'avgTemperature': 22, 'maxTemperature': 24}
    # Instrumentace canvasu ověří skutečné vykreslené tahy, ne pouze počet HTML elementů.
    oPage.evaluate('''()=>{window.paths=[];window.refreshCount=0;window.offsetX=0;const oProto=CanvasRenderingContext2D.prototype;for(const sMethod of ['beginPath','moveTo','lineTo','stroke']){const fnOriginal=oProto[sMethod];oProto[sMethod]=function(...aArgs){if(this.canvas.classList.contains('hc-navigation-track-profile')){if(sMethod==='beginPath')this.testPath={moves:0,lines:0};if(sMethod==='moveTo'&&this.testPath)this.testPath.moves++;if(sMethod==='lineTo'&&this.testPath)this.testPath.lines++;if(sMethod==='stroke'&&this.testPath)paths.push({...this.testPath,color:this.strokeStyle});}return fnOriginal.apply(this,aArgs)}};window.panel=HcNavigationTracks({host:document.querySelector('#host'),map:document.querySelector('#map'),tracks:HcSharedAppCore.tracks,translate:sKey=>sKey,fit:()=>{},project:oPoint=>({x:100+oPoint.lon*100000+offsetX,y:100+oPoint.lat*100000}),refresh:()=>{refreshCount++;window.panel.render(12)}})}''')
    oPage.locator('#host input[type=file]').set_input_files({'name': 'telemetry.fit', 'mimeType': 'application/octet-stream', 'buffer': aFile})
    hDetail = oPage.locator('.hc-navigation-track-details')
    hDetail.wait_for()
    assert hDetail.locator('.hc-navigation-track-profile').count() == 1
    oPaths = {oPath['color']: oPath for oPath in oPage.evaluate('paths')}
    assert oPaths['#8797a6']['moves'] == 1 and oPaths['#8797a6']['lines'] == 4, oPaths
    assert oPaths['#21965a']['moves'] == 2 and oPaths['#21965a']['lines'] == 2, oPaths
    oPage.evaluate('document.body.append(panel.settingsContent())');hPrefs=oPage.locator('.hc-navigation-track-card-settings')
    hToggle=hPrefs.get_by_label('Show recording interruptions')
    assert not hToggle.is_checked()
    oPage.evaluate('paths=[]');hToggle.check()
    oPaths={oPath['color']:oPath for oPath in oPage.evaluate('paths')}
    assert oPaths['#8797a6']['moves']==3 and oPaths['#8797a6']['lines']==2,oPaths
    assert 'Detected interruption boundaries: 2' in hDetail.inner_text()
    oPage.evaluate('paths=[]');hToggle.uncheck()
    oPaths={oPath['color']:oPath for oPath in oPage.evaluate('paths')}
    assert oPaths['#8797a6']['moves']==1 and oPaths['#8797a6']['lines']==4,oPaths
    assert '15.8 km/h'  in hDetail.locator('table').inner_text()
    hPrefs.get_by_label('Chart layout').select_option('separate')
    assert hDetail.locator('.hc-navigation-track-profile').count() == 3
    hPrefs.get_by_label('Chart horizontal axis').select_option('distance')
    hDetail.locator('.hc-navigation-track-position').fill('2')
    assert '0.2 km' in hDetail.locator('output').inner_text() and '18 km/h' in hDetail.locator('output').inner_text()
    # Chybějící GPS nesmí předstírat polohu; pohyb myší mění graf i mapovou značku bez refresh.
    hCursor=oPage.locator('.hc-navigation-track-map-cursor')
    assert not hCursor.is_visible() and 'GPS position unavailable for this sample.' in hDetail.locator('output').inner_text()
    hGraph=hDetail.locator('.hc-navigation-track-profile').first
    hGraph.scroll_into_view_if_needed();oBox=hGraph.bounding_box();nRefresh=oPage.evaluate('refreshCount')
    # Konec skutečné vzdálenostní osy, přesně nad posledním vzorkem.
    oPage.mouse.move(oBox['x']+oBox['width']-10,oBox['y']+oBox['height']/2)
    assert hCursor.is_visible()
    nExpected=100+oTrack['samples'][-1]['lon']*100000
    assert abs(float(hCursor.evaluate('h=>parseFloat(h.style.left)'))-nExpected)<.1
    assert oPage.evaluate('refreshCount')==nRefresh
    # Odškrtnutí trasy nemění detail, značku ani nevybere ostatní trasy.
    oPage.locator('.hc-navigation-track-row input[type=checkbox]').uncheck();assert hCursor.is_visible()
    assert '0 / 1' in oPage.locator('.hc-navigation-track-summary').inner_text()
    oPage.evaluate('offsetX=70;panel.render(12)');assert abs(float(hCursor.evaluate('h=>parseFloat(h.style.left)'))-nExpected-70)<.1
    hPrefs.get_by_label('Chart horizontal axis').select_option('time')
    hGraph=hDetail.locator('.hc-navigation-track-profile').first;hGraph.scroll_into_view_if_needed();oBox=hGraph.bounding_box()
    oPage.mouse.move(oBox['x']+min(52,oBox['width']/4),oBox['y']+oBox['height']/2)
    assert hCursor.is_visible() and abs(float(hCursor.evaluate('h=>parseFloat(h.style.left)'))-170)<.1
    hDetail.get_by_role('button',name='Close',exact=True).click();assert not hCursor.is_visible()
    oPage.evaluate('panel.destroy()');assert hCursor.count()==0
    assert not aErrors, aErrors
    oBrowser.close()
    print('PASS: FIT pause continuity, GPS-less telemetry, true missing measurement gaps, native statistics, combined/separate graphs, recorded distance axis.')
