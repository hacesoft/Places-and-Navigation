#!/usr/bin/env python3
"""2026-12-10 / 1.7.2: 24 dlouhých názvů, posun tabulky, responzivní osa.
Předpony: p cesta, s řetězec, n číslo, a pole, o objekt, h DOM lokátor, b boolean.
Vstup: rozbalený Core; syntetické GPX. Izolovaný Chromium, nikoli Nextcloud.
"""
from pathlib import Path
import sys
from playwright.sync_api import sync_playwright

pCore=Path(sys.argv[1]).resolve()
pNav=Path(__file__).resolve().parents[1]

def check_axis(hAxis):
    """Ověří, že viditelné popisky jsou v jedné řadě a nepřekrývají se."""
    aRects=hAxis.evaluate('h=>[...h.children].filter(e=>getComputedStyle(e).visibility!=="hidden").map(e=>{const r=e.getBoundingClientRect();return {left:r.left,right:r.right,top:r.top}})')
    assert len(aRects)>=2, aRects
    assert max(r['top'] for r in aRects)-min(r['top'] for r in aRects)<2,aRects
    assert all(oA['right']<=oB['left']+1 for oA,oB in zip(aRects,aRects[1:])),aRects

with sync_playwright() as oPw:
    oBrowser=oPw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
    oPage=oBrowser.new_page(viewport={'width':1500,'height':1000},locale='en-US',device_scale_factor=2)
    oPage.set_default_timeout(5000)
    aErrors=[]
    oPage.on('pageerror',lambda oError:aErrors.append(str(oError)))
    oPage.set_content('<html><body><div id="hc-navigation-app" data-user-id="synthetic-test" style="display:flex;width:1400px;height:930px;--color-main-background:#181818;--color-main-text:#eee;--color-primary-element:#0082c9;--color-border:#777;color:#eee;background:#222"><section id="hc-navigation-tracks" style="width:300px;overflow:auto"></section><div id="map" style="position:relative;width:480px;height:920px;flex:none"></div></div></body></html>')
    oPage.evaluate('()=>{const m=new Map();Object.defineProperty(window,"localStorage",{value:{getItem:k=>m.get(k)||null,setItem:(k,v)=>m.set(k,v)}})}')
    oPage.add_style_tag(path=str(pNav/'src/css/style.css'))
    oPage.add_script_tag(path=str(pCore/'src/js/hc_shared_app_core.js'))
    oPage.add_script_tag(path=str(pNav/'src/js/tracks.js'))
    oPage.evaluate('''()=>{const m=document.querySelector('#map');window.panel=HcNavigationTracks({host:document.querySelector('#hc-navigation-tracks'),map:m,tracks:HcSharedAppCore.tracks,cardPreferences:{widthPercent:100,heightPercent:100},translate:x=>x,fit:()=>{},project:p=>({x:100+p.lon*100,y:100+p.lat}),refresh:()=>window.panel?.render(12)})}''')
    aNames=[f'{nIndex:02d}-VelmiDlouhyNazevBezMezer'+'CyklovyletBrnoJizniMorava'*4+'.gpx' for nIndex in range(24)]
    aFiles=[{'name':sName,'mimeType':'application/gpx+xml','buffer':f'<gpx><trk><trkseg><trkpt lat="49" lon="16"><ele>200</ele></trkpt><trkpt lat="49.1" lon="{16.1+nIndex/100}"><ele>400</ele></trkpt></trkseg></trk></gpx>'.encode()} for nIndex,sName in enumerate(aNames)]
    oPage.locator('input[type=file]').set_input_files(aFiles)
    oPage.locator('.hc-navigation-track-row').nth(23).wait_for()
    oPage.evaluate('panel.compareSelected()')
    hCard=oPage.get_by_role('region',name='Compare rides');hScroll=hCard.locator('.hc-navigation-compare-scroll');hSlider=hCard.get_by_role('slider',name='Scroll ride comparison');hAxis=hCard.locator('.hc-navigation-track-axis')
    hSlider.wait_for()
    assert hCard.locator('thead th').count()==25
    assert hCard.locator('.hc-navigation-compare-name').last.get_attribute('title')=='X · '+aNames[-1]
    assert hCard.locator('.hc-navigation-compare-name').evaluate_all('a=>a.every(h=>{const r=h.getBoundingClientRect(),p=h.parentElement.getBoundingClientRect();return r.left>=p.left&&r.right<=p.right&&r.height<=parseFloat(getComputedStyle(h).lineHeight)*2+1&&getComputedStyle(h).overflow==="hidden"})')
    assert hScroll.evaluate('h=>h.scrollWidth>h.clientWidth*5')
    check_axis(hAxis)
    hSlider.fill('1000')
    oPage.wait_for_function("()=>{const h=document.querySelector('.hc-navigation-compare-scroll');return Math.abs(h.scrollLeft+h.clientWidth-h.scrollWidth)<2}")
    assert hScroll.evaluate('h=>Math.abs(h.querySelector("th").getBoundingClientRect().left-h.getBoundingClientRect().left)<2')
    hScroll.evaluate('h=>h.scrollLeft=(h.scrollWidth-h.clientWidth)/2')
    oPage.wait_for_function("()=>Math.abs(Number(document.querySelector('.hc-navigation-compare-scroll-control input').value)-500)<2")
    hSlider.fill('0')
    oPage.wait_for_function("()=>document.querySelector('.hc-navigation-compare-scroll').scrollLeft===0")
    oPage.evaluate("document.querySelector('#map').style.width='300px'")
    oPage.wait_for_function("()=>document.querySelector('.hc-navigation-track-details').offsetWidth===284")
    check_axis(hAxis)
    assert hSlider.is_visible()
    oPage.evaluate("document.querySelector('#map').style.width='1100px'")
    oPage.wait_for_function("()=>document.querySelector('.hc-navigation-track-details').offsetWidth===1084")
    check_axis(hAxis)
    hCard.get_by_role('button',name='Close').click()
    for hRow in oPage.locator('.hc-navigation-track-row').all()[2:]:hRow.locator('input[type=checkbox]').uncheck()
    oPage.evaluate('panel.compareSelected()')
    assert not hCard.locator('.hc-navigation-compare-scroll-control').is_visible()
    check_axis(hAxis)
    hCard.get_by_role('button',name='Close').click()
    assert not aErrors,aErrors
    print('PASS: 24 rides with long unbroken names, fixed columns, full title, 2-line clamp, sticky metric labels, bidirectional scrolling, 300/480/1100px map, no-scroll case, non-overlapping horizontal ticks.')
    oBrowser.close()
