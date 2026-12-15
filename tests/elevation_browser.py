#!/usr/bin/env python3
"""2026-12-06 / 1.1.11: model výšky s anonymním mockem, bez externí sítě.
Předpony: o objekt, p cesta, a pole, h lokátor, s řetězec, n číslo.
Vstup: rozbalený Core; výstup: PASS nebo výjimka.
"""
from pathlib import Path
import sys
from playwright.sync_api import sync_playwright
pCore=Path(sys.argv[1]);pNav=Path(__file__).resolve().parents[1]
with sync_playwright() as oPw:
    oBrowser=oPw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
    oPage=oBrowser.new_page(accept_downloads=True)
    aErrors=[];oPage.on('pageerror',lambda oError:aErrors.append(str(oError)))
    oPage.set_content('<div id="hc-navigation-app"><section id="host"></section><div id="map" style="width:800px;height:500px;position:relative"></div></div>')
    oPage.add_style_tag(path=str(pNav/'src/css/style.css'))
    oPage.add_script_tag(path=str(pCore/'src/js/hc_shared_app_core.js'))
    oPage.add_script_tag(path=str(pNav/'src/js/tracks.js'))
    sXml=oPage.evaluate('''async()=>{const oCore=HcSharedAppCore.tracks;if(HcSharedAppCore.version!=='0.31.6')throw Error('version '+HcSharedAppCore.version);const sXml='<gpx><trk><trkseg><trkpt lat="0" lon="0"><ele>100</ele></trkpt><trkpt lat="0" lon="0.01"><ele>120</ele></trkpt><trkpt lat="0" lon="0.02"><ele>110</ele></trkpt></trkseg><trkseg><trkpt lat="40" lon="30"><ele>300</ele></trkpt><trkpt lat="40" lon="30.01"><ele>310</ele></trkpt></trkseg></trk></gpx>';const oTrack=oCore.parse(sXml)[0],sBefore=JSON.stringify(oTrack);const oModel=await oCore.correctElevation(oTrack,async()=>[200,205,202,400,410]);if(oModel.gain!==15||oModel.loss!==3||oModel.min!==200||oModel.max!==410||oModel.elevationAt({lat:null,lon:null})!==null||JSON.stringify(oTrack)!==sBefore)throw Error('model');let bRejected=false;try{await oCore.correctElevation(oTrack,async()=>[200,205,-100000,400,410])}catch(oError){bRejected=true}if(!bRejected)throw Error('sentinel');window.calls=0;window.fail=false;window.panel=HcNavigationTracks({host:document.querySelector('#host'),map:document.querySelector('#map'),tracks:oCore,elevationLookup:async()=>{calls++;if(fail)throw Error('offline');return [200,205,202,400,410]},translate:s=>s,fit:()=>{},project:o=>({x:100+o.lon*100,y:100+o.lat}),refresh:()=>window.panel.render(12)});return sXml}''')
    oPage.locator('#host input[type=file]').set_input_files({'name':'model.gpx','mimeType':'application/gpx+xml','buffer':sXml.encode()})
    hDetail=oPage.locator('.hc-navigation-track-details');hToggle=hDetail.get_by_label('Correct elevation using terrain model')
    hToggle.wait_for();assert not hToggle.is_checked();assert oPage.evaluate('calls')==0
    assert '30 m' in hDetail.locator('dl').inner_text()
    hToggle.check();hDetail.get_by_text('Terrain elevation: Mapy.com.',exact=False).wait_for();assert '15 m' in hDetail.locator('dl').inner_text();assert '410 m' in hDetail.locator('dl').inner_text();assert 'Totals include terrain-corrected elevation.' in oPage.locator('#host').inner_text()
    hToggle.uncheck();assert '30 m' in hDetail.locator('dl').inner_text();hToggle.check();assert oPage.evaluate('calls')==1
    with oPage.expect_download() as oDownload:hDetail.get_by_role('button',name='Export original file').click()
    assert Path(oDownload.value.path()).read_bytes()==sXml.encode()
    # Second track; provider fails, original remains selected.
    oPage.evaluate('fail=true');oPage.locator('#host input[type=file]').set_input_files({'name':'offline.gpx','mimeType':'application/gpx+xml','buffer':sXml.replace('100','101').encode()})
    # Select the new row detail via menu; multi-file behavior opens only first import.
    oPage.locator('.hc-navigation-track-more').last.click();oPage.get_by_role('button',name='Ride detail').click();hToggle.click();hDetail.get_by_text('Terrain elevation unavailable. Original elevation retained.').wait_for();assert not hToggle.is_checked()
    assert not aErrors,aErrors
    oBrowser.close();print('PASS: opt-in, terrain statistics, segment boundaries, unchanged originals, cached page toggle, provider failure.')
