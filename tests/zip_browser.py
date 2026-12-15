#!/usr/bin/env python3
"""2026-12-06 / 1.1.3: ZIP import, CRC, cesty a limity v Chromium.
Předpony: a bajty/seznam, n číslo, s text, o objekt, p cesta, b boolean.
Pouze vlastní anonymní testovací data.
"""
from pathlib import Path
from io import BytesIO
from zipfile import ZipFile, ZIP_STORED, ZIP_DEFLATED
from playwright.sync_api import sync_playwright
import sys, struct

def archive(aMembers,nMethod=ZIP_DEFLATED):
    """Vrátí ZIP z dvojic (název, bajty); pouze v paměti."""
    oBuffer=BytesIO()
    with ZipFile(oBuffer,'w',compression=nMethod) as oZip:
        for sName,aData in aMembers:oZip.writestr(sName,aData)
    return oBuffer.getvalue()

pCore=Path(sys.argv[1]).resolve();pNav=Path(__file__).resolve().parents[1]
aGpx=b'<gpx><rte><rtept lat="0" lon="0"/><rtept lat="0" lon="0.01"/></rte></gpx>'
with sync_playwright() as oPw:
    oBrowser=oPw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox']);oPage=oBrowser.new_page(accept_downloads=True)
    aErrors=[];oPage.on('pageerror',lambda oError:aErrors.append(str(oError)))
    oPage.set_content('<section id="host"></section><div id="map" style="width:800px;height:400px;position:relative"></div>')
    oPage.add_script_tag(path=str(pCore/'src/js/hc_shared_app_core.js'));oPage.add_script_tag(path=str(pNav/'src/js/tracks.js'))
    oPage.evaluate('''()=>{window.setup=()=>{window.panel?.destroy();const t=HcSharedAppCore.tracks;window.panel=HcNavigationTracks({host:document.querySelector('#host'),map:document.querySelector('#map'),tracks:t,translate:x=>x,fit:()=>{},project:p=>({x:100+p.lon*100,y:100+p.lat}),refresh:()=>window.panel.render(12)})};window.setup()}''')
    for nMethod in (ZIP_STORED,ZIP_DEFLATED):
        aZip=archive([('nested/Ride.GPX',aGpx),('nested/ignored.txt',b'x'),('empty.fit',b'')],nMethod)
        oPage.evaluate('setup()');oPage.locator('input[type=file]').set_input_files({'name':'test.ZIP','mimeType':'application/zip','buffer':aZip})
        oPage.get_by_role('button',name='nested/Ride.GPX',exact=True).wait_for();assert oPage.locator('.hc-navigation-track-row').count()==1
        assert 'Skipped files: 1' in oPage.locator('p[role=status]').first.inner_text()
        with oPage.expect_download() as oDownload:oPage.get_by_role('button',name='Export original file').click()
        assert Path(oDownload.value.path()).read_bytes()==aGpx
    for aZip,sExpected in [(archive([('../evil.gpx',aGpx)]),'ZIP_INVALID'),(archive([('readme.txt',b'x')]),'ZIP_EMPTY'),(archive([(f'{n}.gpx',aGpx) for n in range(65)]),'ZIP_LIMIT'),(b'not zip','ZIP_INVALID')]:
        assert oPage.evaluate('''async ([a,s])=>{try{for await(const m of HcSharedAppCore.tracks.archiveFiles(new Blob([new Uint8Array(a)]))){}return false}catch(e){return e.message===s}}''',[list(aZip),sExpected]),sExpected
    aBad=bytearray(archive([('bad.gpx',aGpx),('good.gpx',aGpx)],ZIP_STORED));nOffset=30+len('bad.gpx');aBad[nOffset]^=1
    assert oPage.evaluate('''async a=>{const r=[];for await(const m of HcSharedAppCore.tracks.archiveFiles(new Blob([new Uint8Array(a)])))r.push(m.error||m.name);return r.join(',')==='ZIP_INVALID,good.gpx'}''',list(aBad))
    # Nezávislá anonymní FIT fixture: File ID Activity a dva GPS záznamy.
    aData=bytes([0x41,0,0,0,0,1,0,1,0,1,4,0x40,0,0,20,0,2,0,4,0x85,1,4,0x85])+bytes([0])+struct.pack('<ii',0,0)+bytes([0])+struct.pack('<ii',0,119305)
    aHeader=struct.pack('<BBHI4s',14,0x10,0,0xfffffff0,b'.FIT')
    nCrc=0
    for nByte in aHeader:
        nCrc^=nByte
        for nBit in range(8):nCrc=(nCrc>>1)^(0xA001 if nCrc&1 else 0)
    aFit=aHeader+struct.pack('<H',nCrc)+aData
    aZip=archive([('a.gpx',aGpx),('nested/recovered.fit',aFit)])
    oPage.evaluate('setup()');oPage.locator('input[type=file]').set_input_files({'name':'mixed.zip','mimeType':'application/zip','buffer':aZip})
    oPage.get_by_role('button',name='⚠ Invalid file · nested/recovered.fit',exact=True).wait_for()
    assert oPage.locator('.hc-navigation-track-row').count()==2
    assert 'Invalid recovered tracks: 1' in oPage.locator('p[role=status]').first.inner_text()
    oPage.get_by_role('button',name='⚠ Invalid file · nested/recovered.fit',exact=True).click();oPage.locator('.hc-navigation-track-row').filter(has_text='nested/recovered.fit').locator('.hc-navigation-track-more').click();oPage.get_by_role('button',name='Ride detail',exact=True).click()
    with oPage.expect_download() as oDownload:oPage.get_by_role('button',name='Export original file').click()
    assert Path(oDownload.value.path()).read_bytes()==aFit
    assert not aErrors,aErrors
    print('PASS: ZIP STORE/DEFLATE, nested folders, ignored extensions, member CRC, traversal rejection, limits, original export.')
    oBrowser.close()
