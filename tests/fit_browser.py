#!/usr/bin/env python3
"""2026-12-06 / 1.1.2: unfinished FIT recovery and strict rejection tests.
2026-12-06 / 1.1.1: synthetic FIT protocol + browser integration.
Prefixes: a bytes/list, n integer, s string, b bool, p path, o object.
Fixtures generated independently from public FIT field specifications, not GpxPod.
"""
from pathlib import Path
from playwright.sync_api import sync_playwright
import struct,sys

def crc(aBytes):
    """Return FIT CRC16 for bytes, no side effects."""
    nCrc=0
    for nByte in aBytes:
        nCrc^=nByte
        for _ in range(8): nCrc=(nCrc>>1)^(0xA001 if nCrc&1 else 0)
    return nCrc

def fixture(bLittle=True,nHeader=14):
    """Return FIT activity with two GPS records, compressed time, sensors and unknown field."""
    sOrder='<' if bLittle else '>'
    aFields=bytes([253,4,0x86,0,4,0x85,1,4,0x85,2,2,0x84,3,1,2,4,1,2,6,2,0x84,7,2,0x84,13,1,1,100,2,0x84])
    aDefinition=bytes([0x60,0,0 if bLittle else 1])+struct.pack(sOrder+'H',20)+bytes([10])+aFields+bytes([1,1,2,0])
    nTime=1100000030
    aFirst=bytes([0])+struct.pack(sOrder+'IiiHBBHHbH',nTime,0,0,3000,120,70,5000,180,15,4)+b'\x11\x22'
    aSecond=bytes([0x80|2])+struct.pack(sOrder+'iiHBBHHbH',0,119305,3100,130,80,6000,200,16,5)+b'\x33\x44'
    aData=aDefinition+aFirst+aSecond
    aHeader=struct.pack('<BBHI4s',nHeader,0x20,0,len(aData),b'.FIT')
    if nHeader==14:aHeader+=struct.pack('<H',crc(aHeader))
    aFile=aHeader+aData
    return aFile+struct.pack('<H',crc(aFile))

def unfinished_fixture():
    """Create synthetic activity with valid unfinished header and complete records; no personal data."""
    aData=bytes([0x41,0,0,0,0,1,0,1,0,1,4])+fixture()[14:-2]
    aHeader=struct.pack('<BBHI4s',14,0x10,0,0xfffffff0,b'.FIT')
    return aHeader+struct.pack('<H',crc(aHeader))+aData

def summary_fixture():
    """Append a valid single Session to the synthetic FIT data and update both CRCs."""
    aData=fixture()[14:-2]
    aData+=bytes([0x42,0,0,18,0,7,2,4,0x86,7,4,0x86,8,4,0x86,9,4,0x86,11,2,0x84,22,2,0x84,23,2,0x84,2])+struct.pack('<IIIIHHH',1100000029,9000,6000,123456,42,12,10)
    aHeader=struct.pack('<BBHI4s',14,0x20,0,len(aData),b'.FIT')
    aFile=aHeader+struct.pack('<H',crc(aHeader))+aData
    return aFile+struct.pack('<H',crc(aFile))

pCore=Path(sys.argv[1]).resolve();pNav=Path(__file__).resolve().parents[1]
with sync_playwright() as oPw:
    oBrowser=oPw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox']);oPage=oBrowser.new_page(accept_downloads=True)
    aErrors=[];oPage.on('pageerror',lambda oError:aErrors.append(str(oError)))
    oPage.set_content('<section id="host"></section><div id="map" style="width:800px;height:400px;position:relative"></div>')
    oPage.add_script_tag(path=str(pCore/'src/js/hc_shared_app_core.js'));oPage.add_script_tag(path=str(pNav/'src/js/tracks.js'))
    for bLittle in [True,False]:
        for nHeader in [12,14]:
            aFile=fixture(bLittle,nHeader)
            oResult=oPage.evaluate('''async aBytes=>{const t=HcSharedAppCore.tracks, a=await t.parseFile(new Blob([new Uint8Array(aBytes)]),'Ride.FIT');return {point:a[0].segments[0][1],stats:t.analyze(a[0])}}''',list(aFile))
            assert oResult['point']['heartRate']==130 and oResult['point']['speed']==6 and oResult['point']['cadence']==80 and oResult['point']['power']==200 and oResult['point']['temperature']==16,oResult
            assert oResult['stats']['duration']==4 and oResult['stats']['gain']==20,oResult
    oSummary=oPage.evaluate("""a=>HcSharedAppCore.tracks.parseFit(new Uint8Array(a).buffer)[0].summary""",list(summary_fixture()))
    assert oSummary=={'start':1731065629000,'elapsed':9,'duration':6,'distance':1234.56,'calories':42,'gain':12,'loss':10},oSummary
    aFile=fixture();aBad=bytearray(aFile);aBad[20]^=1
    assert oPage.evaluate('''async a=>{for(const [n,b] of [['ride.fit',a],['ride.gpx',a],['ride.xyz',a]]){try{await HcSharedAppCore.tracks.parseFile(new Blob([new Uint8Array(b)]),n);return false}catch(e){if(!['FIT_INVALID','GPX_INVALID','TRACK_FORMAT'].includes(e.message))return false}}return true}''',list(aBad))
    aRecovered=unfinished_fixture()
    assert oPage.evaluate("""a=>HcSharedAppCore.tracks.parseFit(new Uint8Array(a).buffer)[0].recovered===true""",list(aRecovered))
    aBadHeader=bytearray(aRecovered);aBadHeader[12]^=1
    for aInvalid in [aBadHeader,aRecovered[:-1],aRecovered[:14]+fixture()[14:-2]]:
        assert oPage.evaluate("""a=>{try{HcSharedAppCore.tracks.parseFit(new Uint8Array(a).buffer);return false}catch(e){return e.message==='FIT_INVALID'}}""",list(aInvalid))
    oPage.evaluate('''()=>{const t=HcSharedAppCore.tracks;window.panel=HcNavigationTracks({host:document.querySelector('#host'),map:document.querySelector('#map'),tracks:t,translate:x=>x,fit:()=>{},project:p=>({x:100+p.lon*100,y:100+p.lat}),refresh:()=>window.panel.render(12)})}''')
    oPage.locator('input[type=file]').set_input_files({'name':'Ride.FIT','mimeType':'application/octet-stream','buffer':aFile})
    oPage.get_by_role('button',name='Export original file').wait_for();assert '130 bpm' in oPage.locator('.hc-navigation-track-stat-table').inner_text()
    oPage.locator('.hc-navigation-track-position').fill('1');assert '200 W' in oPage.locator('output').inner_text()
    with oPage.expect_download() as oDownload:oPage.get_by_role('button',name='Export original file').click()
    assert Path(oDownload.value.path()).read_bytes()==aFile
    oPage.locator('input[type=file]').set_input_files({'name':'second.gpx','mimeType':'application/gpx+xml','buffer':b'<gpx><rte><rtept lat="0" lon="0"/><rtept lat="0" lon="0.01"/></rte></gpx>'})
    oPage.get_by_role('button',name='second.gpx',exact=True).wait_for();assert oPage.locator('.hc-navigation-track-row').count()==2
    assert not aErrors,aErrors
    print('PASS: FIT 12/14 byte headers, both byte orders, compressed timestamps, developer fields, CRC, sensors, GPX/FIT dispatch, mixed import, original FIT export.')
    oBrowser.close()
