#!/usr/bin/env python3
"""2026-12-10 / 1.7.3: oba režimy bez obnovy stránky; 1.7.1: regresní test skutečných mapových úseček, hit testu a zoomu.
Předpony: n číslo, a pole, o objekt, h lokátor, p cesta, s řetězec.
Vstup: rozbalený Core; syntetická anonymní trasa, bez externí sítě.
"""
from pathlib import Path
from playwright.sync_api import sync_playwright
import sys
pCore=Path(sys.argv[1]).resolve(); pNav=Path(__file__).resolve().parents[1]
# Four closely spaced observations with a real temporal discontinuity in a single GPX segment.
aSamples=[(0.001,0),(0.002,1),(0.003,2),(0.013,62),(0.014,63),(0.015,64)]
sGpx='<gpx><trk><trkseg>'+''.join(f'<trkpt lat="0" lon="{nLon}"><ele>100</ele><time>2026-01-02T00:{nSec//60:02}:{nSec%60:02}Z</time></trkpt>' for nLon,nSec in aSamples)+'</trkseg></trk></gpx>'
with sync_playwright() as oPw:
 oBrowser=oPw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox']);oPage=oBrowser.new_page(viewport={'width':1200,'height':800},reduced_motion='reduce');aErrors=[];oPage.on('pageerror',lambda oErr:aErrors.append(str(oErr)))
 oPage.set_content('<div id="hc-navigation-app" style="display:flex;width:1100px;height:720px"><section id="host" style="width:300px;overflow:auto"></section><div id="map" style="position:relative;width:800px;height:720px"></div></div>')
 oPage.add_style_tag(path=str(pNav/'src/css/style.css'));oPage.add_script_tag(path=str(pCore/'src/js/hc_shared_app_core.js'));oPage.add_script_tag(path=str(pNav/'src/js/tracks.js'))
 oPage.evaluate('''()=>{window.paths=[];window.fits=[];const p=CanvasRenderingContext2D.prototype;for(const m of ['beginPath','moveTo','lineTo','stroke']){const f=p[m];p[m]=function(...args){if(this.canvas.classList.contains('hc-navigation-track-canvas')){if(m==='beginPath')this.testPath=[];if(m==='moveTo'||m==='lineTo')this.testPath.push([m,...args]);if(m==='stroke'&&this.testPath)paths.push(this.testPath.slice());}return f.apply(this,args);};}window.panel=HcNavigationTracks({host:document.querySelector('#host'),map:document.querySelector('#map'),tracks:HcSharedAppCore.tracks,translate:x=>x,fit:t=>fits.push(t.segments.map(a=>a.map(p=>p.lon))),project:p=>({x:100+p.lon*30000,y:120}),refresh:()=>window.panel.render(12)})}''')
 oPage.locator('#host input[type=file]').set_input_files({'name':'gap.gpx','mimeType':'application/gpx+xml','buffer':sGpx.encode()})
 hDetail=oPage.get_by_role('region',name='Ride detail');hDetail.wait_for()
 # The default false connects the display only, including the hit geometry.
 oPage.evaluate('document.querySelector("#host").append(panel.settingsContent());paths=[];panel.render(12)')
 hToggle=oPage.get_by_label('Show recording interruptions',exact=True)
 aPaths=oPage.evaluate('paths');assert aPaths and all(sum(x[0]=='moveTo' for x in aPath)==1 for aPath in aPaths),aPaths
 assert oPage.evaluate('panel.pick(340,120)'), 'continuous display must be clickable'
 oPage.evaluate('paths=[]');hToggle.check()
 aPaths=oPage.evaluate('paths');assert aPaths and all(sum(x[0]=='moveTo' for x in aPath)==2 for aPath in aPaths),aPaths
 assert not oPage.evaluate('panel.pick(340,120)'), 'false map hit in missing interval'
 oPage.evaluate('paths=[]');hToggle.uncheck()
 aPaths=oPage.evaluate('paths');assert aPaths and all(sum(x[0]=='moveTo' for x in aPath)==1 for aPath in aPaths),aPaths
 assert oPage.evaluate('panel.pick(340,120)'), 'cache must switch back immediately'
 hToggle.check()
 assert oPage.evaluate('panel.pick(150,120)'), 'real map line must remain selectable'
 hDetail.get_by_label('Section end').fill('40');hDetail.get_by_role('button',name='Zoom selected section').click()
 assert oPage.evaluate('fits.at(-1)[0].length')==3,oPage.evaluate('fits')
 hDetail.get_by_role('button',name='Reset section zoom').click();assert oPage.evaluate('fits.at(-1)[0].length')==6
 # The same behavior holds for a timer pause on a valid FIT point with no GPS gap.
 oPage.evaluate('''()=>{panel.destroy();paths=[];const a=[{lat:0,lon:.001,time:0,ele:100},{lat:0,lon:.002,time:1000,ele:100},{lat:0,lon:.013,time:2000,ele:100,timerBreakBefore:true},{lat:0,lon:.014,time:3000,ele:100}];const core={...HcSharedAppCore.tracks,parseFile:async()=>[{name:'timer.fit',segments:[a],samples:a}]};panel=HcNavigationTracks({host:document.querySelector('#host'),map:document.querySelector('#map'),tracks:core,cardPreferences:{showBreaks:true},translate:x=>x,fit:()=>{},project:p=>({x:100+p.lon*30000,y:120}),refresh:()=>panel.render(12)})}''')
 oPage.locator('#host input[type=file]').set_input_files({'name':'timer.fit','mimeType':'application/octet-stream','buffer':b'fixture'})
 hDetail.wait_for();oPage.evaluate('paths=[];panel.render(12)');aPaths=oPage.evaluate('paths');assert aPaths and all(sum(x[0]=='moveTo' for x in aPath)==2 for aPath in aPaths),aPaths
 assert not oPage.evaluate('panel.pick(340,120)')
 oPage.evaluate('document.querySelector("#host").append(panel.settingsContent())');oPage.evaluate('paths=[]');oPage.get_by_label('Show recording interruptions',exact=True).uncheck();aPaths=oPage.evaluate('paths');assert aPaths and all(sum(x[0]=='moveTo' for x in aPath)==1 for aPath in aPaths),aPaths
 assert oPage.evaluate('panel.pick(340,120)')
 assert not aErrors,aErrors
 print('PASS: GPX and FIT interruption switch, immediate redraw and hit test in both modes, section zoom and full ride reset.')
 oBrowser.close()
