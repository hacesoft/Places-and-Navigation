#!/usr/bin/env python3
"""2026-12-06 / 1.1.7: UI test trvalého archivu s paměťovým dvojníkem HTTP služby.
Předpony: a pole, n číslo, p cesta, s řetězec, o objekt, h lokátor.
Volitelný druhý argument je soukromý testovací ZIP; nikdy se nekopíruje do projektu.
"""
from pathlib import Path
from playwright.sync_api import sync_playwright
import sys
import io
import zipfile

pCore = Path(sys.argv[1]).resolve()
pNav = Path(__file__).resolve().parents[1]
# Anonymní fixture s více než jednou stránkou.
oZip = io.BytesIO()
with zipfile.ZipFile(oZip, 'w', compression=zipfile.ZIP_DEFLATED) as oArchive:
    for nIndex in range(28):
        oArchive.writestr(f'{nIndex:02}.gpx', f'<gpx><rte><rtept lat="49" lon="16"/><rtept lat="49.01" lon="{16+nIndex/1000}"/></rte></gpx>')
aBytes = Path(sys.argv[2]).read_bytes() if len(sys.argv)>2 else oZip.getvalue()
nExpected = 19 if len(sys.argv)>2 else 28
with sync_playwright() as oPw:
    oBrowser=oPw.chromium.launch(executable_path='/usr/bin/chromium', args=['--no-sandbox'])
    oPage=oBrowser.new_page(viewport={'width':1200,'height':800}, accept_downloads=True)
    oPage.set_default_timeout(10000); aErrors=[];oPage.on('pageerror',lambda oError:aErrors.append(str(oError)))
    oPage.set_content('<html><div id="hc-navigation-app" data-user-id="synthetic-test" style="display:flex;width:1100px;height:720px"><section id="host" style="width:300px;overflow:auto"></section><div id="map" style="position:relative;width:800px;height:720px"></div></div><div id="dialog"></div></html>')
    oPage.add_style_tag(path=str(pNav/'src/css/style.css'));oPage.add_script_tag(path=str(pCore/'src/js/hc_shared_app_core.js'));oPage.add_script_tag(path=str(pNav/'src/js/tracks.js'))
    oPage.evaluate('''()=>{const aRows=[],oFiles=new Map(),oGrants=new Map();window.aRows=aRows;window.aExport=[];let nId=0;window.sPermission='owner';const oStorage={
      list:async()=>aRows.map(oRow=>({...oRow,permission:window.sPermission})),
      create:async(oFile,sName,nIndex)=>{const aBytes=new Uint8Array(await oFile.arrayBuffer()),sKey=oFile.name+':'+nIndex;const oPrior=aRows.find(oRow=>oRow.key===sKey);if(oPrior)return {...oPrior,duplicate:true};const sId=String(++nId),oRow={id:sId,key:sKey,filename:oFile.name,name:sName,track_index:nIndex,byte_count:oFile.size,permission:'owner'};aRows.push(oRow);oFiles.set(sId,aBytes);return oRow},
      file:async(sId,sName)=>new File([oFiles.get(sId)],sName),rename:async(sId,sName)=>{aRows.find(oRow=>oRow.id===sId).name=sName},remove:async sId=>aRows.splice(aRows.findIndex(oRow=>oRow.id===sId),1),
      shares:async sId=>oGrants.get(sId)||[],share:async(sId,sType,sTarget,sPermission)=>{let a=oGrants.get(sId)||[];a=a.filter(g=>g.target_id!==sTarget||g.target_type!==sType);if(sPermission)a.push({target_id:sTarget,target_type:sType,permission:sPermission});oGrants.set(sId,a);return a},
      export:async aIds=>{window.aExport=aIds;return new Blob(['mock ZIP response'],{type:'application/zip'})}};
      window.mount=()=>{window.panel?.destroy();window.panel=HcNavigationTracks({host:document.querySelector('#host'),map:document.querySelector('#map'),tracks:HcSharedAppCore.tracks,translate:x=>x,fit:()=>{},project:p=>({x:100+p.lon*100,y:100+p.lat}),refresh:()=>window.panel?.render(12),storage:oStorage,confirmRemove:async()=>true,dialog:(sTitle,hContent)=>document.querySelector('#dialog').replaceChildren(hContent)})};window.mount()}''')
    oPage.wait_for_function("window.panel.canImport()")
    oPage.locator('#host input[type=file]').set_input_files({'name':'test.zip','mimeType':'application/zip','buffer':aBytes})
    oPage.wait_for_function(f'window.aRows.length==={nExpected} && window.panel.canImport()')
    assert oPage.locator('.hc-navigation-track-row').count()==min(nExpected,24)
    if nExpected==19:
        assert oPage.locator('.hc-navigation-track-invalid').count()==2
    else:
        oPage.get_by_role('button',name='Next page').click();oPage.wait_for_function("document.querySelectorAll('.hc-navigation-track-row').length===4");oPage.get_by_role('button',name='Previous page').click();oPage.wait_for_function("document.querySelectorAll('.hc-navigation-track-row').length===24")
    # Znovu vytvořený panel obnoví všechny dostupné originály.
    oPage.evaluate('mount()');oPage.wait_for_function(f"document.querySelectorAll('.hc-navigation-track-row').length==={min(nExpected,24)}")
    hRows=oPage.locator('.hc-navigation-track-row');hRows.first.locator('input[type=checkbox]').uncheck();oPage.get_by_role('checkbox',name='Deselect all',exact=True).click();hRows.nth(1).locator('input[type=checkbox]').check()
    with oPage.expect_download() as oDownload:oPage.evaluate('panel.exportSelected()')
    assert oDownload.value.suggested_filename=='GPS-tracks.zip' and len(oPage.evaluate('aExport'))==1
    hRows.first.locator('.hc-navigation-track-more').click();hMenu=oPage.locator('.hc-navigation-track-floating')
    assert hMenu.evaluate("h=>getComputedStyle(h).flexDirection")=='column'
    hMenu.get_by_role('button',name='Rename',exact=True).click();oPage.locator('.hc-navigation-track-rename').fill('Stored ride');oPage.locator('.hc-navigation-track-rename').press('Enter');oPage.get_by_role('button',name='Stored ride',exact=True).wait_for()
    oPage.evaluate('mount()');oPage.get_by_role('button',name='Stored ride',exact=True).wait_for()
    hRows.first.locator('.hc-navigation-track-more').click();oPage.get_by_role('button',name='Share',exact=True).click();oPage.locator('#dialog').get_by_label('User or group ID').fill('reader');oPage.locator('#dialog').get_by_role('button',name='Add sharing').click();oPage.locator('#dialog').get_by_text('reader · User · Read only').wait_for()
    oPage.evaluate("sPermission='read';mount()");oPage.wait_for_function("document.querySelectorAll('.hc-navigation-track-row').length>0");hRows.first.locator('.hc-navigation-track-more').click();assert oPage.get_by_role('button',name='Rename',exact=True).count()==0 and oPage.get_by_role('button',name='Remove track',exact=True).count()==0
    assert oPage.get_by_role('button',name='Export original file',exact=True).is_visible();oPage.keyboard.press('Escape');hRows.first.locator('button.hc-navigation-track-name').dblclick();assert oPage.locator('.hc-navigation-track-rename').count()==0
    oPage.evaluate("sPermission='edit';mount()");oPage.wait_for_function("document.querySelectorAll('.hc-navigation-track-row').length>0");hRows.first.locator('.hc-navigation-track-more').click();assert oPage.get_by_role('button',name='Rename',exact=True).is_visible();oPage.get_by_role('button',name='Remove track',exact=True).click();oPage.wait_for_function(f'aRows.length==={nExpected-1}')
    assert not aErrors,aErrors
    print(f'PASS: persistent import/restore ({nExpected} tracks), selection export request, vertical menu, persisted rename, sharing UI, read/edit permissions, read-only double-click protection and deletion with simulated storage.')
    oBrowser.close()
