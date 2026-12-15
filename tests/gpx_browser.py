from pathlib import Path
from playwright.sync_api import sync_playwright
import sys
# 2026-12-06: browser integration test; argument is extracted Core project path.
c=Path(sys.argv[1]).resolve(); n=Path(__file__).resolve().parents[1]
with sync_playwright() as pw:
    browser=pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
    page=browser.new_page(accept_downloads=True)
    errors=[];page.on('pageerror',lambda e: errors.append(str(e)))
    page.set_content('<div id="hc-navigation-app"><section id="host"></section><div id="map" style="width:800px;height:400px;position:relative"></div></div>')
    page.add_style_tag(path=str(n/'src/css/style.css'))
    page.add_script_tag(path=str(c/'src/js/hc_shared_app_core.js'))
    page.add_script_tag(path=str(n/'src/js/tracks.js'))
    result=page.evaluate('''() => { const t=HcSharedAppCore.tracks, s='<gpx xmlns="http://www.topografix.com/GPX/1/1"><trk><name>Test</name><trkseg><trkpt lat="0" lon="0"><ele>100</ele><time>2026-01-01T00:00:00Z</time></trkpt><trkpt lat="0" lon="0.01"><ele>120</ele><time>2026-01-01T00:01:00Z</time></trkpt></trkseg><trkseg><trkpt lat="40" lon="30"><ele>300</ele></trkpt></trkseg></trk></gpx>';const r=t.analyze(t.parse(s)[0]);if(Math.abs(r.distance-1111.95)>.1||r.gain!==20||r.duration!==60||r.profile[2].segment!==1)throw Error('stats'); for(const x of ['<!DOCTYPE gpx><gpx/>','<gpx><trk>','<gpx><rte><rtept lat="" lon="0"/></rte></gpx>','<gpx><rte><rtept lat="91" lon="0"/></rte></gpx>']) {let ok=false;try{t.parse(x)}catch(e){ok=e.message==='GPX_INVALID'}if(!ok)throw Error('validation '+x)}const a=t.analyze(t.parse('<gpx><rte><rtept lat="0" lon="179.9"/><rtept lat="0" lon="-179.9"/></rte></gpx>')[0]);if(Math.abs(a.distance-22239)>1||a.duration!==null||a.gain!==null)throw Error('dateline');if(t.sample([0,1,2,3,4],3).join()!=='0,2,4')throw Error('sample');window.panel=HcNavigationTracks({host:document.querySelector('#host'),map:document.querySelector('#map'),tracks:t,translate:x=>x,fit:()=>{},project:p=>({x:100+p.lon*100,y:100+p.lat}),refresh:()=>window.panel.render(12)});return s}''')
    page.locator('input[type=file]').set_input_files({'name':'test.gpx','mimeType':'application/gpx+xml','buffer':result.encode()})
    page.get_by_role('button',name='Export original file').wait_for()
    assert page.locator('.hc-navigation-track-details dl').inner_text().find('1.11')>=0, page.locator('.hc-navigation-track-details dl').inner_text()
    assert page.locator('.hc-navigation-track-position').count()==1
    page.locator('.hc-navigation-track-position').fill('1')
    assert '120' in page.locator('output').inner_text()
    with page.expect_download() as d:
        page.get_by_role('button',name='Export original file').click()
    assert Path(d.value.path()).read_bytes()==result.encode()
    page.locator('input[type=file]').set_input_files({'name':'bad.gpx','mimeType':'application/gpx+xml','buffer':b'<!DOCTYPE gpx><gpx/>'})
    page.get_by_role('status').get_by_text('Invalid or empty GPX/FIT file',exact=False).wait_for()
    page.locator('.hc-navigation-track-more').click()
    page.get_by_role('button',name='Remove track').click()
    assert page.locator('.hc-navigation-track-details dl').count()==0
    assert not errors,errors
    print('PASS Chromium: GPX parser, segment statistics, invalid XML, antimeridian, sampling, file import, profile cursor, byte-identical download, invalid import, remove; no browser errors.')
    browser.close()
