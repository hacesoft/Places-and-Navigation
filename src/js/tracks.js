/* 2026-12-25 / 1.9.8: zapamatování osobního výběru tras. Předpona p příslib. */
/* 2026-12-17 / 1.8.17: vlastní sledování vypočtené nebo uložené trasy. Předpony o objekt, h prvek, s text, n číslo, a pole, b příznak, fn funkce. */
/* 2026-12-16 / 1.8.13: rozpoznání přechodu mezi kopiemi otočené mapy. Předpony o objekt, h prvek, s text, n číslo, a pole, b příznak, fn funkce. */
/* 2026-12-14 / 1.8.0: samostatná vrstva fotografií a její index. Předpony s text, n číslo, a pole, o objekt, h prvek či stream, b logická hodnota, fn funkce, m smíšený typ. */
/* 2026-12-10 / 1.7.3: společná volba přerušení mapy, grafů a výběru; originály beze změny. */
/* 2026-12-10 / 1.7.1: oddělené GPS mezery, přiblížení výřezu a porovnání více jízd.
 * 2026-12-10 / 1.7.0: porovnání dvou jízd a jejich vzorků podle vzdálenosti. */
/* 2026-12-08 / 1.6.0: při výběru importovaných souborů otevře sekci tras. Předpony o objekt, a pole. */
/* GPX/FIT panel Navigace; pouze uživatelské ovládání, matematika je v Core.
 * 2026-12-10 / 1.7.2: ohraničené názvy jízd a synchronizovaný posun porovnávací tabulky.
 * 2026-12-06 / 1.1.17: polohování nabídek v aktuálním viditelném výřezu.
 * Předpony: s řetězec, n číslo, a pole, o objekt, h DOM, fn funkce, b boolean, v hodnota smíšeného typu.
 * 2026-12-06 / 1.1.16: import v globální nabídce a kompaktní synchronizované checkboxy výběru.
 * 2026-12-06 / 1.1.15: společné uživatelské nastavení grafů a histogramu.
 * 2026-12-06 / 1.1.15: ostré grafy v rozlišení displeje, samostatný kurzor a úklid sledování velikosti.
 * 2026-12-06 / 1.1.14: responzivní dlaždice souhrnných statistik v detailu jízdy.
 * 2026-12-06 / 1.1.13: procentuální rozměry karty, převod starých preferencí a reakce na velikost mapy.
 * 2026-12-06 / 1.1.12: samostatný mapový kurzor grafu, aktualizace bez překreslení mapy.
 * 2026-12-06 / 1.1.11: volitelný terénní výškový model Core, originální data beze změny.
 * 2026-12-06 / 1.1.10: samostatná FIT časová řada, statistiky, čitelné grafy, nativní vzdálenost a volitelné mezery záznamu.
 * 2026-12-06 / 1.1.9: přejmenování přímo v řádku, adaptivní plovoucí nabídka a úklid posluchačů.
 * 2026-12-06 / 1.1.8: samostatný fokus trasy, hit-test mapy a krátké zvýraznění.
 * 2026-12-06 / 1.1.7: trvalé úložiště, ACL, hromadný export, globální nastavení karty.
 * 2026-12-06 / 1.1.5: datum, hromadný výběr, součty a nastavitelný detail.
 * 2026-12-06 / 1.1.4: kompaktní nabídka tras, lokální přejmenování a pořadí.
 * 2026-12-06 / 1.1.3: import ZIP a trvalé označení nevalidní trasy v panelu.
 * 2026-12-06 / 1.1.2: viditelná výstraha obnoveného FIT a přesnější diagnostika.
 * 2026-12-06 / 1.1.1: automatická volba GPX/FIT a dostupné sportovní hodnoty.
 * 2026-12-06 / 1.1.0: lokální import, více tras, statistiky, profil a export originálu.
 */
(function () {
'use strict';
/** Vytvoří panel a mapovou vrstvu; oOptions obsahuje Core API, DOM a mapové callbacky.
 * Vrací ovládání panelu, mapy, exportu, porovnání a nastavení; mění DOM a přes předané úložiště provádí autorizované I/O. */
window.HcNavigationTracks = function (oOptions) {
 const {host:hHost,map:hMap,tracks:oCore,translate:fnTr,fit:fnFit,project:fnProject,refresh:fnRefresh}=oOptions;
 const hCanvas=document.createElement('canvas'); hCanvas.className='hc-navigation-track-canvas'; hCanvas.setAttribute('aria-hidden','true'); hMap.append(hCanvas);
 const hCursor=document.createElement('span');hCursor.className='hc-navigation-track-map-cursor';hCursor.hidden=true;hCursor.setAttribute('aria-hidden','true');hMap.append(hCursor);
 const aCompareLabels=Array.from({length:24},(_,nIndex)=>String.fromCharCode(65+nIndex));
 const aCompareMarkers=[];
 /** Vytvoří mapovou značku jen pro skutečně porovnávanou jízdu. */
 function createCompareMarker(sLabel){
  const hMarker=element('span',sLabel);hMarker.className='hc-navigation-track-map-cursor hc-navigation-compare-marker';
  hMarker.hidden=true;hMarker.dataset.ride=sLabel;hMarker.setAttribute('aria-hidden','true');hMap.append(hMarker);return hMarker;
 }
 let aCompared=null,aComparePoints=[];
 const oStorage=oOptions.storage;
 const aEntries=[];let aPageIds=[],pVisibility=Promise.resolve(); let oOpenTools=null,oFocused=null,nRenderZoom=0,nFlashStart=null,nFlashFrame=0,oSelected=null, oCursor=null, bBusy=false, bDestroyed=false,nPageStart=0,nNextPage=null;const aPageHistory=[];
 let fnDisposeGraphs=()=>{};
 const aColors=['#1769e0','#c62828','#087f5b','#9c27b0','#d15c00','#00838f'];
 /** Vytvoří DOM prvek s bezpečným textem; vrací prvek, nemění okolní DOM. */
 function element(sTag,sText=''){const hNode=document.createElement(sTag);hNode.textContent=sText;return hNode;}
 /** Vytvoří tlačítko a připojí callback; vrací DOM prvek. */
 function button(sKey,fnClick){const hButton=element('button',fnTr(sKey));hButton.type='button';hButton.onclick=fnClick;return hButton;}
 const hHeader=element('div');hHeader.className='hc-navigation-section-title';hHeader.append(element('strong',fnTr('GPS tracks')));
 const hInput=element('input');hInput.type='file';hInput.accept='.gpx,.fit,.zip,application/gpx+xml,application/zip';hInput.multiple=true;hInput.hidden=true;
 /** Otevře výběr souborů z globální nabídky; neumožní souběžný import ani obnovu. Vrací bool. */
 function openImport(){if(bBusy||bDestroyed)return false;oOptions.focusList?.();hInput.click();return true;}
 /** Vrátí dostupnost importu bez vedlejších účinků. */
 function canImport(){return !bBusy&&!bDestroyed;}
 const hStatus=element('p',fnTr(oStorage?'Loading tracks…':'Tracks are temporary until exported.'));hStatus.setAttribute('role','status');
 const hPopupHost=hHost.closest('#hc-navigation-app')||hHost;
 const hList=element('div'),hDetails=element('section'),hSummary=element('div'),hSelection=element('div');
 hDetails.className='hc-navigation-track-details';hDetails.hidden=true;hDetails.setAttribute('role','region');hDetails.setAttribute('aria-label',fnTr('Ride detail'));
 hSummary.className='hc-navigation-track-summary';hSummary.setAttribute('aria-live','polite');hSelection.className='hc-navigation-track-selection';
 /** Vytvoří přístupný kompaktní checkbox s popiskem; vrací vstup pro synchronizaci stavu. */
 function selectionCheck(sKey,fnChange){const hLabel=element('label'),hCheck=element('input');hCheck.type='checkbox';hCheck.onchange=()=>fnChange(hCheck.checked);hLabel.append(hCheck,element('span',fnTr(sKey)));hSelection.append(hLabel);return hCheck;}
 hSelection.setAttribute('role','group');hSelection.setAttribute('aria-label',fnTr('Selected tracks'));
 const hSelectAll=selectionCheck('Select all',bChecked=>setSelection(bChecked?'all':'none')),hSelectNone=selectionCheck('Deselect all',()=>setSelection('none')),hInvert=selectionCheck('Invert selection',()=>setSelection('invert'));
 const hPages=element('div');hPages.className='hc-navigation-track-pages';
 const hPrevious=button('Previous page',()=>{if(bBusy||!aPageHistory.length)return;void restore(aPageHistory.pop());}),hNext=button('Next page',()=>{if(bBusy||nNextPage===null)return;aPageHistory.push(nPageStart);void restore(nNextPage);});
 hPages.hidden=true;hPages.append(hPrevious,hNext);hHost.append(hHeader,hInput,hStatus,hSelection,hList,hSummary,hPages);hMap.append(hDetails);
 const sUid=hMap.closest('[data-user-id]')?.dataset.userId,sPreferenceKey=sUid?'hc_navigation:track-card:'+sUid:null;
 const oCardPrefs={widthPercent:65,heightPercent:80,left:16,top:65,opacity:88};
 let oStored={};
 if(sPreferenceKey)try{oStored=JSON.parse(localStorage.getItem(sPreferenceKey)||'{}')||{};}catch(oError){/* Ignoruje neplatné preference. */}
 /** Vybere první platnou číselnou preferenci a omezí ji na povolený rozsah. */
 function boundedPreference(aValues,nMin,nMax,nDefault){const nValue=aValues.find(Number.isFinite);return Math.round(Math.max(nMin,Math.min(nMax,nValue??nDefault)));}
 /** Převede historický počet pixelů na podíl původního maxima, bez závislosti na zařízení. */
 function legacyPercent(nValue,nOldMax){return Number.isFinite(nValue)?100*nValue/nOldMax:null;}
 const oServer=oOptions.cardPreferences||{};
 oCardPrefs.widthPercent=boundedPreference([oServer.widthPercent,oStored.widthPercent,legacyPercent(oServer.width,1100),legacyPercent(oStored.width,1100)],25,100,65);
 oCardPrefs.heightPercent=boundedPreference([oServer.heightPercent,oStored.heightPercent,legacyPercent(oServer.height,900),legacyPercent(oStored.height,900)],20,100,80);
 const aHistogramKeys=['Elevation profile','Speed','Temperature','Heart rate','Cadence','Power'];
 /** Vybere první povolenou volbu, jinak bezpečnou výchozí hodnotu. */
 function choice(aValues,aAllowed,sDefault){return aValues.find(sValue=>aAllowed.includes(sValue))??sDefault;}
 oCardPrefs.axis=choice([oServer.axis,oStored.axis],['time','distance'],'time');
 oCardPrefs.layout=choice([oServer.layout,oStored.layout],['combined','separate'],'combined');
 oCardPrefs.histogram=choice([oServer.histogram,oStored.histogram],aHistogramKeys,'Speed');
 oCardPrefs.showBreaks=[oServer.showBreaks,oStored.showBreaks].find(bValue=>typeof bValue==='boolean')??false;
 oCardPrefs.opacity=boundedPreference([oServer.opacity,oStored.opacity],45,100,88);
 oCardPrefs.left=boundedPreference([oStored.left],0,Number.MAX_SAFE_INTEGER,16);
 oCardPrefs.top=boundedPreference([oStored.top],0,Number.MAX_SAFE_INTEGER,65);
 for(const sEvent of ['pointerdown','pointermove','pointerup','pointercancel','click','dblclick','wheel','touchstart','touchmove'])hDetails.addEventListener(sEvent,oEvent=>oEvent.stopPropagation());
 const oResize=new ResizeObserver(()=>{if(!hDetails.hidden)placeCard();if(oOpenTools)positionTools();});oResize.observe(hMap);
 /** Aktualizuje pouze aktivní řádek, bez rekonstrukce seznamu, nabídky nebo detailu. */
 function syncFocus(bScroll=false){
  const aRows=hList.querySelectorAll('.hc-navigation-track-row');
  aRows.forEach((hRow,nIndex)=>{const bActive=aEntries[nIndex]===oFocused;hRow.classList.toggle('is-focused',bActive);const hName=hRow.querySelector('.hc-navigation-track-name');hName.dataset.trackFocus=String(bActive);if(bActive)hName.setAttribute('aria-current','true');else hName.removeAttribute('aria-current');if(bActive&&bScroll)hRow.scrollIntoView({block:'nearest',inline:'nearest'});});
 }
 /** Ověří, zda se celá trasa vejde do mapy s bezpečným okrajem. Vstup trasa, výstup bool. */
 function fitsViewport(oTrack){
  const nW=hMap.clientWidth,nH=hMap.clientHeight,nPad=Math.min(24,nW/8,nH/8);
  if(!nW||!nH)return false;
  for(const aSegment of oTrack.segments)for(const oPoint of aSegment){const oPos=fnProject(oPoint);if(oPos.x<nPad||oPos.x>nW-nPad||oPos.y<nPad||oPos.y>nH-nPad)return false;}
  return true;
 }
 /** Krátký pulz zvýraznění; kreslí pouze canvas, nikoli dlaždice. Respektuje omezení pohybu. */
 function flash(){
  if(nFlashFrame)cancelAnimationFrame(nFlashFrame);nFlashFrame=0;
  if(window.matchMedia('(prefers-reduced-motion: reduce)').matches){nFlashStart=null;render(nRenderZoom);return;}
  nFlashStart=performance.now();let nLastDraw=nFlashStart;
  /** Časový snímek animace; končí po 1,4 s, bez síťových požadavků. */
  function tick(nNow){nFlashFrame=0;if(bDestroyed)return;if(nNow-nFlashStart>=1400){nFlashStart=null;render(nRenderZoom);return;}if(nNow-nLastDraw>=120){nLastDraw=nNow;render(nRenderZoom);}nFlashFrame=requestAnimationFrame(tick);}
  nFlashFrame=requestAnimationFrame(tick);
 }
 /** Fokus z levého menu: zviditelní jen tuto trasu, případně přizpůsobí mapu; zachová ostatní výběr. */
 function focusTrack(oEntry,bFromMap=false){
  oFocused=oEntry;
  if(!bFromMap){if(!oEntry.visible){oEntry.visible=true;saveVisibility([oEntry]);}const nIndex=aEntries.indexOf(oEntry),hCheck=hList.querySelectorAll('.hc-navigation-track-row input[type=checkbox]')[nIndex];if(hCheck)hCheck.checked=true;updateTotals();oOptions.focusMap?.();if(!fitsViewport(oEntry.track))fnFit(oEntry.track);}
  else{oOptions.focusList?.();}
  syncFocus(bFromMap);if(bFromMap){const hActive=hList.querySelector('.hc-navigation-track-row.is-focused');if(hActive)requestAnimationFrame(()=>{if(!bDestroyed&&oFocused===oEntry)hActive.scrollIntoView({block:'nearest',inline:'nearest'});});}
  flash();fnRefresh();
 }
 /** Otevře detail trasy samostatně; při jediném importu ji také zobrazí. */
 function select(oEntry,bShow=true){aCompared=null;oSelected=oEntry;oCursor=null;if(bShow){focusTrack(oEntry);}else{oFocused=oEntry;}oOptions.openDetail?.();update();fnRefresh();}
 /** Exportuje původní nemodifikovaný soubor; vytvoří dočasný URL a vyvolá stažení. */
 async function download(oEntry){try{const oFile=oStorage?await oStorage.file(oEntry.id,oEntry.file.name):oEntry.file;saveDownload(oFile,oEntry.file.name);}catch(oError){report(oError);}}
 /** Stáhne ověřený blob; objektový URL uvolní po použití. */
 function saveDownload(oFile,sName){const sUrl=URL.createObjectURL(oFile);const hLink=element('a');hLink.href=sUrl;hLink.download=sName;hLink.click();setTimeout(()=>URL.revokeObjectURL(sUrl),1000);}
 /** Zobrazí chybu bez interpretace HTML; neprovede neúspěšnou mutaci. */
 function report(oError){hStatus.textContent=fnTr('Error loading application')+' · '+fnTr(String(oError.message||oError));}
 /** ZIP vytvoří server, ACL ověří u každé vybrané trasy. */
 async function exportSelected(){const aIds=aEntries.filter(oEntry=>oEntry.visible).map(oEntry=>oEntry.id);if(!aIds.length){hStatus.textContent=fnTr('Select tracks first.');return;}if(!oStorage)return;try{saveDownload(await oStorage.export(aIds),'GPS-tracks.zip');}catch(oError){report(oError);}}
 /** Nastavení sdílení; server umožní změny pouze vlastníkovi. */
 async function openSharing(oEntry){if(!oStorage||oEntry.permission!=='owner')return;try{
  const hPanel=element('div');hPanel.className='hc-navigation-form';const hCurrent=element('div');hPanel.append(hCurrent);
  const hType=element('select'),hTarget=element('input'),hPerm=element('select'),hError=element('p'),hPicker=element('div');let oPicker=null;hTarget.placeholder=fnTr('User or group ID');hTarget.maxLength=64;
  for(const [sValue,sText] of [['user','User'],['group','Group']]){const hOption=element('option',fnTr(sText));hOption.value=sValue;hType.append(hOption);}
  for(const [sValue,sText] of [['read','Read only'],['edit','Can edit']]){const hOption=element('option',fnTr(sText));hOption.value=sValue;hPerm.append(hOption);}
  hType.setAttribute('aria-label',fnTr('User or group'));hTarget.setAttribute('aria-label',fnTr('User or group ID'));hPerm.setAttribute('aria-label',fnTr('Permission'));
  /** Překreslí jen ACL, nikoli kartu jízdy. */
  function renderShares(aShares){hCurrent.replaceChildren(element('strong',fnTr('Current sharing')));for(const oGrant of aShares){const hLine=element('div',oGrant.target_id+' · '+fnTr(oGrant.target_type==='group'?'Group':'User')+' · '+fnTr(oGrant.permission==='edit'?'Can edit':'Read only'));hLine.append(button('Delete',async()=>{try{renderShares(await oStorage.share(oEntry.id,oGrant.target_type,oGrant.target_id,''));}catch(oError){hError.textContent=fnTr(oError.message);}}));hCurrent.append(hLine);}}
  renderShares(await oStorage.shares(oEntry.id));if(oOptions.picker){hPanel.append(hPicker);}else hPanel.append(hType,hTarget);hPanel.append(hPerm,button('Add sharing',async()=>{try{const oTarget=oPicker?oPicker.selected()[0]:{type:hType.value,id:hTarget.value.trim()};if(!oTarget?.id){hError.textContent=fnTr('Choose a user or group first.');return;}renderShares(await oStorage.share(oEntry.id,oTarget.type,oTarget.id,hPerm.value));oPicker?.clear();hTarget.value='';hError.textContent='';}catch(oError){hError.textContent=fnTr(oError.message);}}),hError);oOptions.dialog?.(fnTr('Share')+' · '+oEntry.name,hPanel);if(oOptions.picker)oPicker=oOptions.picker(hPicker);
 }catch(oError){report(oError);}}
 /** Formátuje číslo, chybějící údaje označí pomlčkou. Bez vedlejších účinků. */
 function format(nValue,nDigits=0){return !Number.isFinite(nValue)?'—':new Intl.NumberFormat(undefined,{maximumFractionDigits:nDigits}).format(nValue);}
 /** Zavře otevřenou nabídku. bFocus vrátí fokus na její tlačítko; obnoví původní DOM, bez I/O. */
 function closeTools(bFocus=false){
  if(!oOpenTools)return;
  const {panel:hPanel,anchor:hAnchor,home:hHome}=oOpenTools;oOpenTools=null;
  hPanel.hidden=true;hPanel.classList.remove('hc-navigation-track-floating');hPanel.removeAttribute('data-placement');hPanel.removeAttribute('style');hAnchor.setAttribute('aria-expanded','false');
  if(hHome.isConnected)hHome.after(hPanel);else hPanel.remove();
  if(bFocus&&hAnchor.isConnected)hAnchor.focus({preventScroll:true});
 }
 /** Umístí otevřenou nabídku do viditelné části panelu. Bez parametrů/výstupu; mění pouze CSS a případně zavře nabídku mimo výřez. */
 function positionTools(){
  if(!oOpenTools)return;
  const {panel:hPanel,anchor:hAnchor,row:hRow}=oOpenTools;
  if(!hAnchor.isConnected){closeTools();return;}
  const oAnchor=hAnchor.getBoundingClientRect(),oRow=hRow.getBoundingClientRect(),oRoot=hPopupHost.getBoundingClientRect(),hScroll=hAnchor.closest('.hc-navigation-sidebar-scroll'),oScroll=hScroll?.getBoundingClientRect()||oRoot,nGap=5,nMargin=6;
  const oVp=window.visualViewport,nVpTop=oVp?.offsetTop??0,nVpLeft=oVp?.offsetLeft??0;
  const nTop=Math.max(nVpTop,oRoot.top,oScroll.top)+nMargin,nBottom=Math.min(nVpTop+(oVp?.height??window.innerHeight),oRoot.bottom,oScroll.bottom)-nMargin;
  const nLeft=Math.max(nVpLeft,oRoot.left)+nMargin,nRight=Math.min(nVpLeft+(oVp?.width??window.innerWidth),oRoot.right)-nMargin;
  if(nBottom<=nTop||nRight<=nLeft||oAnchor.bottom<=nTop||oAnchor.top>=nBottom||oAnchor.right<=nLeft||oAnchor.left>=nRight){closeTools();return;}
  const nWidth=Math.min(Math.max(180,oRow.width),320,nRight-nLeft);
  hPanel.style.width=nWidth+'px';hPanel.style.maxHeight='none';
  const nNatural=hPanel.getBoundingClientRect().height,nBelow=Math.max(0,nBottom-oAnchor.bottom-nGap),nAbove=Math.max(0,oAnchor.top-nTop-nGap),bAbove=nNatural>nBelow&&nAbove>nBelow;
  const nSpace=bAbove?nAbove:nBelow;
  // Při extrémně malé ploše použije celý dostupný výřez; nabídka zůstane posuvná.
  const bOverlay=nSpace<40;
  hPanel.style.maxHeight=Math.max(1,bOverlay?nBottom-nTop:nSpace)+'px';
  const nHeight=hPanel.getBoundingClientRect().height;
  hPanel.style.left=Math.max(nLeft,Math.min(oRow.right-nWidth,nRight-nWidth))+'px';
  hPanel.style.top=(bOverlay?nTop:bAbove?oAnchor.top-nGap-nHeight:oAnchor.bottom+nGap)+'px';
  hPanel.dataset.placement=bOverlay?'overlay':bAbove?'above':'below';
 }
 /** Otevře nebo zavře nabídku řádku. Vstupy DOM panel, spouštěč, řádek a místo návratu; bez I/O. */
 function toggleTools(hPanel,hAnchor,hRow,hHome){
  const bSame=oOpenTools?.panel===hPanel;closeTools();if(bSame)return;
  oOpenTools={panel:hPanel,anchor:hAnchor,row:hRow,home:hHome};
  hPanel.classList.add('hc-navigation-track-floating');hPopupHost.append(hPanel);hPanel.hidden=false;hAnchor.setAttribute('aria-expanded','true');positionTools();
 }
 /** Zavře nabídku při kliknutí mimo ni; vstup událost ukazatele, bez změny výběru tras. */
 function onToolsOutside(oEvent){if(oOpenTools&&!oOpenTools.panel.contains(oEvent.target)&&!oOpenTools.anchor.contains(oEvent.target))closeTools();}
 /** Escape zavře nabídku a vrátí fokus; vstup klávesová událost, bez I/O. */
 function onToolsKey(oEvent){if(oOpenTools&&oEvent.key==='Escape'){oEvent.preventDefault();oEvent.stopPropagation();closeTools(true);}}
 /** Aktualizuje polohu při posunu nebo změně rozměrů; ignoruje vlastní posun obsahu nabídky. */
 function onToolsLayout(oEvent){if(oOpenTools&&(!(oEvent.target instanceof Node)||!oOpenTools.panel.contains(oEvent.target)))positionTools();}
 document.addEventListener('pointerdown',onToolsOutside,true);document.addEventListener('keydown',onToolsKey,true);document.addEventListener('scroll',onToolsLayout,true);window.addEventListener('resize',onToolsLayout);window.visualViewport?.addEventListener('resize',onToolsLayout);window.visualViewport?.addEventListener('scroll',onToolsLayout);
 /** Přepne název na editaci přímo v řádku. Vstupy záznam a tlačítko názvu; Enter/blur ukládá přes ACL API, Escape ruší; bez změny originálu. */
 function beginRename(oEntry,hName){
  if(bBusy||!hName.isConnected||(oStorage&&oEntry.permission!=='owner'&&oEntry.permission!=='edit'))return;
  closeTools();
  const hEdit=element('input');hEdit.type='text';hEdit.className='hc-navigation-track-name hc-navigation-track-rename';hEdit.maxLength=160;hEdit.value=oEntry.name;hEdit.setAttribute('aria-label',fnTr('Name'));hEdit.title=oEntry.name;
  let bPending=false,bFinished=false;
  /** Vrátí název do řádku bez zápisu; obnoví označení a volitelně fokus. */
  function finish(bFocus){if(bFinished)return;bFinished=true;if(hEdit.isConnected){hEdit.replaceWith(hName);syncFocus();if(bFocus)hName.focus({preventScroll:true});}}
  /** Uloží validní nový název právě jednou; při chybě zachová editor i původní záznam. */
  async function commit(bFocus){
   if(bPending||bFinished||!hEdit.isConnected)return;
   const sName=hEdit.value.trim();if(!sName||sName===oEntry.name){finish(bFocus);return;}
   bPending=true;hEdit.readOnly=true;
   try{if(oStorage)await oStorage.rename(oEntry.id,sName);oEntry.name=sName;finish(false);if(!bDestroyed){update();if(bFocus){const nIndex=aEntries.indexOf(oEntry);hList.querySelectorAll('.hc-navigation-track-name')[nIndex]?.focus({preventScroll:true});}}}
   catch(oError){if(!bDestroyed){report(oError);bPending=false;hEdit.readOnly=false;if(hEdit.isConnected){hEdit.focus({preventScroll:true});hEdit.select();}}}
  }
  hEdit.onkeydown=oEvent=>{if(oEvent.key==='Enter'||oEvent.key==='Escape'){oEvent.preventDefault();oEvent.stopPropagation();if(oEvent.key==='Enter')void commit(true);else if(!bPending)finish(true);}};
  hEdit.onblur=()=>{void commit(false);};
  hName.replaceWith(hEdit);syncFocus();hEdit.focus({preventScroll:true});hEdit.select();
 }
 /** Překreslí seznam a detail vybrané trasy; mění pouze DOM panelu. */
 function update(){
  closeTools();hList.replaceChildren();
  for(const oEntry of aEntries){
   const hRow=element('div');hRow.className='hc-navigation-track-row';
   const hCheck=element('input');hCheck.type='checkbox';hCheck.checked=oEntry.visible;hCheck.setAttribute('aria-label',oEntry.name);hCheck.onchange=()=>{oEntry.visible=hCheck.checked;saveVisibility([oEntry]);updateTotals();fnRefresh();};
   const hName=button('Show on map',()=>focusTrack(oEntry));hName.className='hc-navigation-track-name';hName.ondblclick=oEvent=>{oEvent.preventDefault();beginRename(oEntry,hName);};hName.textContent=oEntry.name;hName.title=oEntry.name;hName.dataset.trackFocus=String(oFocused===oEntry);if(oEntry.track.recovered){hName.textContent='⚠ '+fnTr('Invalid file')+' · '+oEntry.name;hName.title+=' · '+fnTr('Invalid file')+' · '+fnTr('Recovered FIT: completeness and checksum cannot be verified.');hName.classList.add('hc-navigation-track-invalid');}hName.style.borderInlineStart='4px solid '+oEntry.color;
   const hColor=element('input');hColor.type='color';hColor.value=oEntry.color;hColor.setAttribute('aria-label',fnTr('Track color'));hColor.oninput=()=>{oEntry.color=hColor.value;hName.style.borderInlineStartColor=oEntry.color;if(aCompared?.includes(oEntry))renderDetail();fnRefresh();};
   const hTools=element('div');hTools.className='hc-navigation-track-tools';hTools.hidden=true;
   const hMore=button('Application tools',()=>{hCompareRide.disabled=!oEntry.visible||!canCompare();toggleTools(hTools,hMore,hRow,hDate);});hMore.className='hc-navigation-track-more';hMore.textContent='⋯';hMore.setAttribute('aria-label',fnTr('Application tools')+': '+oEntry.name);hMore.setAttribute('aria-expanded','false');
   /** Změní pořadí v dočasném seznamu; vstup posun o jednu položku. */
   function fnReorder(nDelta){if(bBusy)return;const nIndex=aEntries.indexOf(oEntry),nTarget=nIndex+nDelta;if(nTarget<0||nTarget>=aEntries.length)return;[aEntries[nIndex],aEntries[nTarget]]=[aEntries[nTarget],aEntries[nIndex]];update();fnRefresh();}
   const hRename=button('Rename',()=>beginRename(oEntry,hName));
   const hUp=button('Move up',()=>fnReorder(-1)),hDown=button('Move down',()=>fnReorder(1));hUp.disabled=aEntries.indexOf(oEntry)===0;hDown.disabled=aEntries.indexOf(oEntry)===aEntries.length-1;
   const hRemove=button('Remove track',async()=>{if(bBusy)return;if(oStorage){const bConfirmed=oOptions.confirmRemove?await oOptions.confirmRemove(oEntry.name):window.confirm(fnTr('Remove track')+' · '+oEntry.name+'?');if(!bConfirmed)return;}hRemove.disabled=true;try{if(oStorage)await oStorage.remove(oEntry.id);const nIndex=aEntries.indexOf(oEntry);if(nIndex>=0)aEntries.splice(nIndex,1);if(oSelected===oEntry){oSelected=null;oCursor=null;}if(oFocused===oEntry)oFocused=null;update();fnRefresh();}catch(oError){report(oError);hRemove.disabled=false;}});
   hRemove.classList.add('hc-navigation-track-remove');
   const hDetail=button('Ride detail',()=>select(oEntry,false)),hExport=button('Export original file',()=>download(oEntry));
   const hCompareRide=button('Compare rides',compareSelected);hCompareRide.disabled=true;const aActions=[[hDetail,'📊'],[hCompareRide,'⇄'],[hRename,'✏'],[hUp,'↑'],[hDown,'↓'],[hExport,'⬇'],[hRemove,'🗑']];
   if(oStorage&&oEntry.permission==='owner')aActions.splice(4,0,[button('Share',()=>openSharing(oEntry)),'👥']);
   for(const [hAction,sIcon] of aActions){if(oStorage&&oEntry.permission==='read'&&(hAction===hRename||hAction===hRemove))continue;const hIcon=element('span',sIcon);hIcon.setAttribute('aria-hidden','true');hIcon.className='hc-navigation-track-menu-icon';hAction.prepend(hIcon);const fnAction=hAction.onclick;hAction.onclick=oEvent=>{closeTools();return fnAction(oEvent);};hTools.append(hAction);}
   if(oStorage&&oEntry.permission!=='owner')hName.title+=' · '+fnTr(oEntry.permission==='edit'?'Can edit':'Read only');hRow.append(hCheck,hName,hColor,hMore);const hDate=element('small',fnTr('Ride date')+': '+dateText(startDate(oEntry)));hDate.className='hc-navigation-track-date';if(oStorage&&oEntry.permission!=='owner')hDate.textContent+=' · '+fnTr(oEntry.permission==='edit'?'Can edit':'Read only');hList.append(hRow,hDate,hTools);
  }
  syncFocus();updateTotals();renderDetail();
 }
 /** Získá souhrn přístroje přednostně před GPS výpočtem; výstup v SI jednotkách,
  * zdroj času je označen, chybějící údaje zůstanou null. Bez I/O. */
 function metrics(oEntry){
  const oStats=oEntry.stats,oNative=oEntry.track.summary;
  return {distance:oNative?.distance??oStats.distance,gain:oEntry.elevationEnabled?oEntry.elevation.gain:oNative?.gain??oStats.gain,loss:oEntry.elevationEnabled?oEntry.elevation.loss:oNative?.loss??oStats.loss,
   duration:oNative?.duration??oStats.duration,nativeTime:oNative?.duration!=null};
 }
 /** Formátuje počet sekund na hh:mm:ss (hodiny bez omezení na 24); null = neznámé. */
 function duration(nSeconds){if(!Number.isFinite(nSeconds)||nSeconds<0)return '—';const nValue=Math.round(nSeconds);return [Math.floor(nValue/3600),Math.floor(nValue/60)%60,nValue%60].map(nPart=>String(nPart).padStart(2,'0')).join(':');}
 /** Vrátí datum zahájení z ověřené FIT session nebo prvního časovaného GPS bodu. */
 function startDate(oEntry){return oEntry.track.summary?.start??oEntry.stats.profile.find(oItem=>Number.isFinite(oItem.point.time))?.point.time??null;}
 /** Lokalizovaný datum a volitelně čas v časové zóně prohlížeče, bez odhadu. */
 function dateText(nTime,bTime=false){return Number.isFinite(nTime)?new Intl.DateTimeFormat(undefined,{dateStyle:'medium',...(bTime?{timeStyle:'short'}:{})}).format(nTime):'—';}
 /** Přidá dvojici popisek/hodnota do souhrnu výběru; zachovává sémantiku dl. */
 function stat(hTarget,sLabel,sValue){hTarget.append(element('dt',fnTr(sLabel)),element('dd',sValue));}
 /** Přidá dlaždici popisek/hodnota do detailu jízdy, bez HTML interpolace. */
 function statCard(hTarget,sLabel,sValue){const hItem=element('div');hItem.className='hc-navigation-track-stat-card';const hLabel=element('dt',fnTr(sLabel));hLabel.className='hc-navigation-track-stat-label';const hValue=element('dd',sValue);hValue.className='hc-navigation-track-stat-value';hItem.append(hLabel,hValue);hTarget.append(hItem);}
 /** Aktualizuje součet pouze viditelných tras, uvádí chybějící a neúplné údaje. */
 function updateTotals(){
  const aVisible=aEntries.filter(oEntry=>oEntry.visible),nCount=aVisible.length;
  hSummary.replaceChildren();hSummary.append(element('strong',fnTr('Selected tracks')+': '+nCount+' / '+aEntries.length));
  const hTotals=element('dl');hTotals.className='hc-navigation-track-totals';
  const aValues=aVisible.map(metrics);
  for(const [sKey,sLabel,sUnit,nScale] of [['distance','Distance',' km',0.001],['gain','Ascent',' m',1],['loss','Descent',' m',1],['duration','Duration','',1]]){
   const aKnown=aValues.map(oMetric=>oMetric[sKey]).filter(Number.isFinite),nTotal=aKnown.reduce((nSum,nValue)=>nSum+nValue,0);
   const sTotal=nCount&&!aKnown.length?'—':sKey==='duration'?duration(nTotal):format(nTotal*nScale,sKey==='distance'?2:0)+sUnit;
   stat(hTotals,sLabel,sTotal+(aKnown.length<nCount?' ('+aKnown.length+'/'+nCount+')':''));
  }
  hSummary.append(hTotals);
  if(aVisible.some(oEntry=>oEntry.elevationEnabled))hSummary.append(element('small',fnTr('Totals include terrain-corrected elevation.')));
  if(aVisible.some(oEntry=>oEntry.track.recovered)||aValues.some(oMetric=>[oMetric.gain,oMetric.loss,oMetric.duration].some(nValue=>nValue===null)))hSummary.append(element('small',fnTr('Partial totals: invalid or missing data.')));
  if(aValues.some(oMetric=>!oMetric.nativeTime&&oMetric.duration!==null))hSummary.append(element('small',fnTr('Duration includes GPS-based estimates.')));
  const bEmpty=!aEntries.length;hSelectAll.disabled=hSelectNone.disabled=hInvert.disabled=bEmpty;
  hSelectAll.checked=!bEmpty&&nCount===aEntries.length;hSelectAll.indeterminate=nCount>0&&nCount<aEntries.length;
  hSelectNone.checked=!bEmpty&&nCount===0;hInvert.checked=false;
  if(aCompared&&(aCompared.length!==aVisible.length||aCompared.some(oEntry=>!aVisible.includes(oEntry)))){aCompared=null;renderDetail();}
 }
 /** Změní viditelnost všech tras podle režimu, bez změny originálů a detailu. */
 function setSelection(sMode){for(const oEntry of aEntries)oEntry.visible=sMode==='all'||(sMode==='invert'&&!oEntry.visible);saveVisibility(aEntries,sMode==='none');hList.querySelectorAll('.hc-navigation-track-row input[type=checkbox]').forEach((hCheck,nIndex)=>{hCheck.checked=aEntries[nIndex].visible;});updateTotals();fnRefresh();}
 //** -------------------------------------------------------------------
 /** Zapíše změny výběru v pořadí kliknutí a oznámí chybu ukládání. */
 function saveVisibility(aChanges,bClear=false){
  if(!oStorage?.visibility)return;
  const aShown=[],aHidden=[];
  for(const oEntry of aChanges){if(oEntry.id)(oEntry.visible?aShown:aHidden).push(oEntry.id);}
  if(!bClear&&!aShown.length&&!aHidden.length)return;
  pVisibility=pVisibility.then(()=>oStorage.visibility({shown:aShown,hidden:aHidden,clear:bClear})).catch(oError=>{
   if(!bDestroyed)report(oError);
  });
 }
 /** Uloží lokální kopii vzhledu a polohu karty, nikdy údaje jízd. Serverové rozměry ukládá globální dialog. */
 function saveCard(){if(!sPreferenceKey)return;try{localStorage.setItem(sPreferenceKey,JSON.stringify(oCardPrefs));}catch(oError){/* Nedostupné úložiště nebrání práci. */}}
 /** Omezí rozměry a polohu karty na aktuální prostor mapy; bez změny mapových dat. */
 function placeCard(){
  const nW=hMap.clientWidth,nH=hMap.clientHeight;if(!nW||!nH)return;
  const nPadX=Math.min(8,Math.floor((nW-1)/2)),nPadY=Math.min(8,Math.floor((nH-1)/2));
  const nAvailableW=nW-2*nPadX,nAvailableH=nH-2*nPadY;
  const nWidth=Math.min(nAvailableW,Math.max(200,Math.round(nAvailableW*oCardPrefs.widthPercent/100))),nHeight=Math.min(nAvailableH,Math.max(180,Math.round(nAvailableH*oCardPrefs.heightPercent/100)));
  hDetails.style.width=nWidth+'px';hDetails.style.height=nHeight+'px';
  hDetails.style.left=Math.max(nPadX,Math.min(oCardPrefs.left,nW-nPadX-nWidth))+'px';hDetails.style.top=Math.max(nPadY,Math.min(oCardPrefs.top,nH-nPadY-nHeight))+'px';
  hDetails.style.setProperty('--hc-track-card-opacity',String(oCardPrefs.opacity)+'%');
 }
 /** Zavře detail, odstraní kurzor, obnoví fokus na původní položku. */
 function closeDetail(){aCompared=null;oSelected=null;oCursor=null;renderDetail();fnRefresh();hList.querySelector('[data-track-focus="true"]')?.focus();}
 /** Aktualizuje společnou volbu grafu, uloží lokální kopii a obnoví otevřený detail bez síťových požadavků. */
 function setChartPreference(sField,vValue){oCardPrefs[sField]=vValue;saveCard();if(oSelected||aCompared)renderDetail();fnRefresh();}
 /** Vytvoří globální výběr z povolených hodnot s lokalizovanými názvy. */
 function chartControl(sLabel,sField,aOptions){const hLabel=element('label',fnTr(sLabel)),hSelect=element('select');hSelect.setAttribute('aria-label',fnTr(sLabel));for(const [sValue,sText] of aOptions){const hOption=element('option',fnTr(sText));hOption.value=sValue;hSelect.append(hOption);}hSelect.value=oCardPrefs[sField];hSelect.onchange=()=>setChartPreference(sField,hSelect.value);hLabel.append(hSelect);return hLabel;}
 /** Vytvoří přístupný popsaný posuvník nastavení karty; aktualizuje preference. */
 function cardControl(sLabel,sField,nMin,nMax,nStep){const hLabel=element('label',fnTr(sLabel)+' '),hRange=element('input'),hValue=element('span',String(oCardPrefs[sField]));hRange.type='range';hRange.min=String(nMin);hRange.max=String(nMax);hRange.step=String(nStep);hRange.value=String(oCardPrefs[sField]);hRange.setAttribute('aria-label',fnTr(sLabel));hRange.className='hc-navigation-track-card-control';hRange.oninput=()=>{oCardPrefs[sField]=Number(hRange.value);hValue.textContent=hRange.value;placeCard();saveCard();};hLabel.append(hValue,hRange);return hLabel;}
 /** Vytvoří jedinou sekci preferencí pro globální dialog aplikace; ukládá per-user v prohlížeči. */
 function settingsContent(){const hSettings=element('section');hSettings.className='hc-navigation-track-card-settings hc-app-settings-group';hSettings.append(element('h3',fnTr('Card settings')),cardControl('Card width (%)','widthPercent',25,100,1),cardControl('Card height (%)','heightPercent',20,100,1),cardControl('Card opacity (%)','opacity',45,100,5),chartControl('Chart horizontal axis','axis',[['time','Elapsed time'],['distance','Distance']]),chartControl('Chart layout','layout',[['combined','Combined chart'],['separate','Separate charts']]),chartControl('Histogram','histogram',aHistogramKeys.map(sKey=>[sKey,sKey])));const hLabel=element('label',fnTr('Show recording interruptions')),hCheck=element('input');hCheck.type='checkbox';hCheck.checked=oCardPrefs.showBreaks;hCheck.setAttribute('aria-label',fnTr('Show recording interruptions'));hCheck.onchange=()=>setChartPreference('showBreaks',hCheck.checked);hLabel.append(hCheck);hSettings.append(hLabel,element('small',fnTr('Interruptions may be timer pauses, missing GPS positions, recording gaps or segment boundaries; they do not prove a stop. Long time gaps are estimated from sample spacing.')));return hSettings;}
 /** Vytvoří hlavičku s tažením myší/dotykem a klávesnicí; omezení polohy zajišťuje placeCard. */
 function cardHeader(sName){
  const hHead=element('div');hHead.className='hc-navigation-track-card-header';
  const hTitle=button('Move detail card',()=>{});hTitle.className='hc-navigation-track-card-handle';hTitle.textContent='⠿ '+sName;hTitle.title=sName+' · '+fnTr('Move detail card');hTitle.setAttribute('aria-label',fnTr('Move detail card')+': '+sName);
  let oDrag=null;
  hTitle.onpointerdown=oEvent=>{if(oEvent.button!==0)return;oEvent.preventDefault();oDrag={id:oEvent.pointerId,x:oEvent.clientX,y:oEvent.clientY,left:hDetails.offsetLeft,top:hDetails.offsetTop};hTitle.setPointerCapture(oEvent.pointerId);};
  hTitle.onpointermove=oEvent=>{if(oDrag?.id!==oEvent.pointerId)return;oCardPrefs.left=oDrag.left+oEvent.clientX-oDrag.x;oCardPrefs.top=oDrag.top+oEvent.clientY-oDrag.y;placeCard();};
  /** Ukončí tažení, uloží omezenou polohu a uvolní zachycení ukazatele. */
  function finish(oEvent){if(oDrag?.id!==oEvent.pointerId)return;oDrag=null;oCardPrefs.left=hDetails.offsetLeft;oCardPrefs.top=hDetails.offsetTop;saveCard();if(hTitle.hasPointerCapture(oEvent.pointerId))hTitle.releasePointerCapture(oEvent.pointerId);}
  hTitle.onpointerup=finish;hTitle.onpointercancel=finish;hTitle.onlostpointercapture=finish;
  hTitle.onkeydown=oEvent=>{const oDelta={ArrowLeft:[-16,0],ArrowRight:[16,0],ArrowUp:[0,-16],ArrowDown:[0,16]}[oEvent.key];if(!oDelta)return;oEvent.preventDefault();oCardPrefs.left=hDetails.offsetLeft+oDelta[0];oCardPrefs.top=hDetails.offsetTop+oDelta[1];placeCard();oCardPrefs.left=hDetails.offsetLeft;oCardPrefs.top=hDetails.offsetTop;saveCard();};
  const hClose=button('Close',closeDetail);hClose.textContent='×';hClose.setAttribute('aria-label',fnTr('Close'));hHead.append(hTitle,hClose);hDetails.append(hHead);
 }
 /** Vytvoří histogram četnosti vzorků pro zvolenou metriku. Vstupy jsou hodnoty a jednotka.
  * Četnost není čas strávený v intervalu. Originální vzorky se nemění. */
 function histogram(aValues,sUnit,hTarget){
  hTarget.replaceChildren();let nMin=Infinity,nMax=-Infinity;for(const nValue of aValues){nMin=Math.min(nMin,nValue);nMax=Math.max(nMax,nValue);}if(!aValues.length)return;
  const nBins=nMin===nMax?1:10,aCounts=Array(nBins).fill(0),nSpan=nMax-nMin;
  for(const nValue of aValues)aCounts[nSpan?Math.min(nBins-1,Math.floor((nValue-nMin)/nSpan*nBins)):0]++;
  const nPeak=Math.max(...aCounts);const hBars=element('div');hBars.className='hc-navigation-track-histogram';
  for(const [nIndex,nCount] of aCounts.entries()){
   const nLow=nMin+nSpan*nIndex/nBins,nHigh=nMin+nSpan*(nIndex+1)/nBins,hBin=element('div'),hBar=element('div');hBin.className='hc-navigation-track-bin';hBar.style.height=(100*nCount/nPeak)+'%';hBar.title=format(nLow,1)+'–'+format(nHigh,1)+' '+sUnit+': '+nCount;hBar.setAttribute('aria-label',hBar.title);hBin.append(hBar);hBars.append(hBin);
  }
  hTarget.append(hBars,element('small',format(nMin,1)+' – '+format(nMax,1)+' '+sUnit+' · '+fnTr('Samples')+': '+aValues.length));
 }
 /** Vykreslí detail jedné jízdy: souhrn, statistiky, průběh a histogram; bez sítě. */
 function renderDetail(){
  fnDisposeGraphs();fnDisposeGraphs=()=>{};
  aComparePoints=[];
  for(const hMarker of aCompareMarkers)hMarker.remove();aCompareMarkers.length=0;
  if(aCompared)for(let nIndex=0;nIndex<aCompared.length;nIndex++)aCompareMarkers.push(createCompareMarker(aCompareLabels[nIndex]));
  hDetails.replaceChildren();hDetails.hidden=!oSelected&&!aCompared;
  hDetails.setAttribute('aria-label',fnTr(aCompared?'Compare rides':'Ride detail'));
  renderCursor();
  if(aCompared){renderComparison();return;}
  if(!oSelected){oCursor=null;return;}
  const oEntry=oSelected,oStats=oEntry.stats,oMetric=metrics(oEntry),oNative=oEntry.track.summary;
  const oElevation=oEntry.elevationEnabled?oEntry.elevation:null;
  const bFit=Array.isArray(oEntry.track.samples),aSamples=oEntry.track.samples||[];
  // Vzdálenost FIT používáme jen při úplné, neklesající řadě počítadla.
  const bRecordedDistance=bFit&&aSamples.length>0&&aSamples.every((oSample,nIndex)=>Number.isFinite(oSample.recordedDistance)&&oSample.recordedDistance>=0&&(nIndex===0||oSample.recordedDistance>=aSamples[nIndex-1].recordedDistance));
  const oGpsProfile=new Map(oStats.profile.map(oItem=>[oItem.point,oItem]));
  const aProfile=bFit?aSamples.map(oPoint=>({point:oPoint,distance:bRecordedDistance?oPoint.recordedDistance:oGpsProfile.get(oPoint)?.distance??null,segment:0})):oStats.profile;
  const nAxisDistance=bRecordedDistance?Math.max(oNative?.distance??0,aSamples[aSamples.length-1].recordedDistance):oStats.distance;
  cardHeader(oEntry.name);placeCard();
  const hBody=element('div');hBody.className='hc-navigation-track-card-body';hDetails.append(hBody);
  hBody.append(element('strong',fnTr('Ride detail')),element('p',fnTr('Ride date')+': '+dateText(startDate(oEntry),true)));
  if(oOptions.followRoute) {
   hBody.append(button('Follow route',()=>{
    if(oOptions.followRoute(mapSegments(oEntry),oEntry.name)) closeDetail();
   }));
  }
  if(oEntry.track.recovered){const hWarning=element('p','⚠ '+fnTr('Invalid file')+' — '+fnTr('Recovered FIT: completeness and checksum cannot be verified.'));hWarning.className='hc-navigation-track-invalid';hBody.append(hWarning);}
  // Výslovný souhlas před prvním externím dotazem; v paměti pouze této stránky.
  if(oOptions.elevationLookup&&oCore.correctElevation){
   const hElevation=element('input'),hLabel=element('label'),hMessage=element('small');hElevation.type='checkbox';hElevation.checked=!!oElevation;hElevation.disabled=!!oEntry.elevationPending;
   hLabel.append(hElevation,document.createTextNode(' '+fnTr('Correct elevation using terrain model')));
   hMessage.textContent=fnTr(oEntry.elevationPending?'Loading terrain elevation…':oEntry.elevationError||'Elevation correction sends GPS coordinates to Mapy.com and uses API credits.');
   hBody.append(hLabel,hMessage);
   if(oElevation)hBody.append(element('small',fnTr('Terrain elevation: Mapy.com. Ground model may differ from actual road height.')));
   hElevation.onchange=async()=>{
    if(!hElevation.checked){oEntry.elevationEnabled=false;updateTotals();renderDetail();return;}
    if(oEntry.elevation){oEntry.elevationEnabled=true;updateTotals();renderDetail();return;}
    oEntry.elevationPending=true;oEntry.elevationError=null;hElevation.disabled=true;hMessage.textContent=fnTr('Loading terrain elevation…');
    try{oEntry.elevation=await oCore.correctElevation(oEntry.track,async aPositions=>{if(bDestroyed||!aEntries.includes(oEntry))throw new Error('ELEVATION_CANCELLED');return oOptions.elevationLookup(aPositions);});oEntry.elevationEnabled=true;}
    catch(oError){oEntry.elevationEnabled=false;oEntry.elevationError=oError.message==='ELEVATION_LIMIT'?'Elevation correction limit: 8192 distinct positions.':'Terrain elevation unavailable. Original elevation retained.';}
    finally{oEntry.elevationPending=false;if(!bDestroyed){updateTotals();if(oSelected===oEntry)renderDetail();}}
   };
  }
  const hStats=element('dl');hStats.className='hc-navigation-track-stat-grid';
  for(const [sLabel,sValue] of [['Distance',format(oMetric.distance/1000,2)+' km'],['Ascent',oMetric.gain===null?'—':format(oMetric.gain)+' m'],['Descent',oMetric.loss===null?'—':format(oMetric.loss)+' m'],['Minimum elevation',format(oElevation?oElevation.min:oStats.min)+' m'],['Maximum elevation',format(oElevation?oElevation.max:oStats.max)+' m'],['Duration',duration(oMetric.duration)]])statCard(hStats,sLabel,sValue);
  if(oNative?.calories!=null)statCard(hStats,'Calories',format(oNative.calories)+' kcal');
  if(oNative?.elapsed!=null)statCard(hStats,'Elapsed time',duration(oNative.elapsed));
  hBody.append(hStats,element('small',fnTr(oMetric.nativeTime?'Recorded timer time':'GPS segment duration')),button('Export original file',()=>download(oEntry)));
  const aFields=[['Elevation profile','ele','m',1,'#8797a6'],['Speed','speed','km/h',3.6,'#21965a'],['Temperature','temperature','°C',1,'#d15c00'],['Heart rate','heartRate','bpm',1,'#c62828'],['Cadence','cadence','rpm',1,'#1769e0'],['Power','power','W',1,'#9c27b0']];
  const aSeries=[];
  const oNativeKeys={speed:['avgSpeed','maxSpeed'],temperature:['avgTemperature','maxTemperature','minTemperature'],heartRate:['avgHeartRate','maxHeartRate','minHeartRate'],cadence:['avgCadence','maxCadence'],power:['avgPower','maxPower']};
  for(const [sLabel,sField,sUnit,nScale,sColor] of aFields){
   const aValues=aProfile.map(oItem=>{const nValue=sField==='ele'&&oElevation?oElevation.elevationAt(oItem.point):oItem.point[sField];return Number.isFinite(nValue)?nValue*nScale:null;});let nMin=Infinity,nMax=-Infinity,nSum=0,nCount=0;
   for(const nValue of aValues)if(nValue!==null){nMin=Math.min(nMin,nValue);nMax=Math.max(nMax,nValue);nSum+=nValue;nCount++;}
   const aKeys=oNativeKeys[sField]||[],oSensors=oNative?.sensors||{};
   const nAvg=oSensors[aKeys[0]],nNativeMax=oSensors[aKeys[1]],nNativeMin=oSensors[aKeys[2]];
   if(nCount||[nAvg,nNativeMax,nNativeMin].some(Number.isFinite)){
    aSeries.push({label:sLabel,unit:sUnit,color:sColor,values:aValues,min:nMin,max:nMax,mean:nCount?nSum/nCount:null,count:nCount,displayMin:Number.isFinite(nNativeMin)?nNativeMin*nScale:nCount?nMin:null,displayMean:Number.isFinite(nAvg)?nAvg*nScale:nCount?nSum/nCount:null,displayMax:Number.isFinite(nNativeMax)?nNativeMax*nScale:nCount?nMax:null});
   }
  }
  // Přístupná tabulka souhrnu: přednost mají hodnoty přístroje, jinak vzorky.
  if(aSeries.length){const hTable=element('table'),hHead=element('thead'),hRow=element('tr'),hRows=element('tbody');hTable.className='hc-navigation-track-stat-table';
   for(const sKey of ['Ride data','Minimum','Average','Maximum']){const hCell=element('th',fnTr(sKey));hCell.scope='col';hRow.append(hCell);}hHead.append(hRow);hTable.append(hHead,hRows);
   for(const oSeries of aSeries){const hLine=element('tr'),hName=element('th',fnTr(oSeries.label)+' ('+oSeries.unit+')');hName.scope='row';hLine.append(hName);for(const nValue of [oSeries.displayMin,oSeries.displayMean,oSeries.displayMax])hLine.append(element('td',Number.isFinite(nValue)?format(nValue,1)+' '+oSeries.unit:'—'));hRows.append(hLine);}
   hBody.append(hTable,element('small',fnTr('Device statistics when available; otherwise recorded samples.')));
  }
  // Hranice záznamu jsou nezávislé na platnosti sportovní veličiny a GPS segmentu.
  // Časová mezera je pouze odhad: >15 s a současně >5násobek mediánu rozestupů.
  const nGap=gapThreshold(aProfile.map(oItem=>oItem.point));
  const aBreaks=aProfile.map((oItem,nIndex)=>{if(!nIndex)return null;const oPrevious=aProfile[nIndex-1],oPoint=oItem.point,oPrev=oPrevious.point;
   const bTimer=!!oPoint.timerBreakBefore,bGps=bFit&&(Number.isFinite(oPoint.lat)!==Number.isFinite(oPrev.lat)||Number.isFinite(oPoint.lon)!==Number.isFinite(oPrev.lon)),bGap=Number.isFinite(oPoint.time)&&Number.isFinite(oPrev.time)&&oPoint.time-oPrev.time>nGap,bSegment=oItem.segment!==oPrevious.segment;
   return bTimer||bGps||bGap||bSegment?{timer:bTimer,gps:bGps,gap:bGap,segment:bSegment}:null;});
  const hBreakLabel=element('label'),hBreaks=element('input');hBreaks.type='checkbox';hBreaks.checked=oCardPrefs.showBreaks;hBreakLabel.className='hc-navigation-track-break-toggle';hBreakLabel.append(hBreaks,document.createTextNode(' '+fnTr('Show recording interruptions')));
  const hBreakHelp=element('small',fnTr('Interruptions may be timer pauses, missing GPS positions, recording gaps or segment boundaries; they do not prove a stop. Long time gaps are estimated from sample spacing.'));
  const hBreakCount=element('small');hBreakCount.hidden=!hBreaks.checked;hBreakCount.textContent=fnTr('Detected interruption boundaries')+': '+aBreaks.filter(Boolean).length;
  const aPlotted=aSeries.filter(oSeries=>oSeries.count>0);
  const hCharts=element('div'),hRange=element('input'),hReadout=element('output'),hAxis=element('select'),hAxisLabel=element('label',fnTr('Chart horizontal axis')+' ');
  hAxis.setAttribute('aria-label',fnTr('Chart horizontal axis'));for(const [sValue,sLabel] of [['distance','Distance'],['time','Elapsed time']]){const hOption=element('option',fnTr(sLabel));hOption.value=sValue;hAxis.append(hOption);}
  const nFirstSample=aProfile.find(oItem=>Number.isFinite(oItem.point.time))?.point.time??null,nFirst=Number.isFinite(oNative?.start)&&nFirstSample!==null&&oNative.start<=nFirstSample?oNative.start:nFirstSample,nLastSample=aProfile.reduce((nMax,oItem)=>Number.isFinite(oItem.point.time)?Math.max(nMax,oItem.point.time):nMax,nFirst??0),nLast=Number.isFinite(oNative?.elapsed)&&nFirst!==null?Math.max(nLastSample,nFirst+oNative.elapsed*1000):nLastSample;
  hAxis.options[1].disabled=nFirst===null||nLast<=nFirst;hAxis.value=hAxis.options[1].disabled?'distance':oCardPrefs.axis;hAxisLabel.append(hAxis);
  const hMode=element('select'),hModeLabel=element('label',fnTr('Chart layout')+' ');hMode.setAttribute('aria-label',fnTr('Chart layout'));
  for(const [sValue,sLabel] of [['combined','Combined chart'],['separate','Separate charts']]){const hOption=element('option',fnTr(sLabel));hOption.value=sValue;hMode.append(hOption);}hMode.value=oCardPrefs.layout;hModeLabel.append(hMode);
  hRange.type='range';hRange.min='0';hRange.max=String(Math.max(0,aProfile.length-1));hRange.value='0';hRange.setAttribute('aria-label',fnTr('Position on track'));hRange.className='hc-navigation-track-position';hReadout.setAttribute('aria-live','polite');
  const aGraphs=[];let aAxisPoints=[],nCursorIndex=0,nViewStart=0,nViewEnd=1;
  /** Vrátí relativní souřadnici vzorku podle času či vzdálenosti, null pro chybějící čas. */
  function fullAxis(oItem){return hAxis.value==='time'?(Number.isFinite(oItem.point.time)?Math.max(0,Math.min(1,(oItem.point.time-nFirst)/Math.max(1,nLast-nFirst))):null):(Number.isFinite(oItem.distance)?Math.max(0,Math.min(1,oItem.distance/Math.max(1,nAxisDistance))):null);}
  /** Přepočítá původní osu do zvoleného výřezu; mimo výřez vrací null. */
  function axis(oItem){const nX=fullAxis(oItem);return nX===null||nX<nViewStart||nX>nViewEnd?null:(nX-nViewStart)/(nViewEnd-nViewStart);}
  /** Formátuje pozici v celé ose, bez interpolace naměřených veličin. */
  function axisText(nX){return hAxis.value==='time'?duration((nLast-nFirst)/1000*nX):format(nAxisDistance/1000*nX,2)+' km';}
  const hZoom=element('div'),hFrom=element('input'),hTo=element('input'),hZoomReadout=element('small');hZoom.className='hc-navigation-track-zoom';
  for(const [hField,sLabel,sValue] of [[hFrom,'Section start','0'],[hTo,'Section end','1000']]){const hLabel=element('label',fnTr(sLabel));hField.type='range';hField.min='0';hField.max='1000';hField.value=sValue;hField.setAttribute('aria-label',fnTr(sLabel));hLabel.append(hField);hZoom.append(hLabel);}
  /** Aktualizuje popis a zabrání převrácení rozsahu; mění pouze ovládání. */
  function sectionChange(bStart){if(Number(hFrom.value)>=Number(hTo.value)){if(bStart)hFrom.value=String(Number(hTo.value)-1);else hTo.value=String(Number(hFrom.value)+1);}hZoomReadout.textContent=axisText(Number(hFrom.value)/1000)+' – '+axisText(Number(hTo.value)/1000);}
  hFrom.oninput=()=>sectionChange(true);hTo.oninput=()=>sectionChange(false);sectionChange(true);
  /** Přiblíží vybraný interval grafu a existující GPS body v mapě; nemění originál ani statistiky. */
  function zoomSection(){const nStart=Number(hFrom.value)/1000,nEnd=Number(hTo.value)/1000;const aSelected=aProfile.filter(oItem=>{const nX=fullAxis(oItem);return nX!==null&&nX>=nStart&&nX<=nEnd;});if(!aSelected.length){hZoomReadout.textContent=fnTr('No data in selected section.');return;}nViewStart=nStart;nViewEnd=nEnd;nCursorIndex=aProfile.indexOf(aSelected[0]);drawGraphs();const aPoints=aSelected.map(oItem=>oItem.point).filter(oPoint=>Number.isFinite(oPoint.lat)&&Number.isFinite(oPoint.lon));if(aPoints.length)fnFit({segments:[aPoints]});fnRefresh();}
  /** Vrátí graf i mapu na celý záznam. */
  function resetSection(){nViewStart=0;nViewEnd=1;hFrom.value='0';hTo.value='1000';sectionChange(true);drawGraphs();fnFit(oEntry.track);fnRefresh();}
  hZoom.append(hZoomReadout,button('Zoom selected section',zoomSection),button('Reset section zoom',resetSection));
  /** Aktualizuje grafy a odečet pro index skutečného vzorku; bReveal dovolí posun mapy při interakci. Bez návratové hodnoty; nemění data ani výběr. */
  function profile(nIndex,bReveal=false){
   const oItem=aProfile[nIndex];if(!oItem)return;nCursorIndex=nIndex;const nX=axis(oItem);if(nX!==null)hRange.value=String(Math.round(nX*Number(hRange.max)));for(const oGraph of aGraphs)positionGraphCursor(oGraph,nX);
   hReadout.textContent=(Number.isFinite(oItem.distance)?format(oItem.distance/1000,2)+' km':'—')+(Number.isFinite(oItem.point.time)&&nFirst!==null?' · '+duration((oItem.point.time-nFirst)/1000):'');
   for(const oSeries of aPlotted){const nValue=oSeries.values[nIndex];if(nValue!==null)hReadout.textContent+=' · '+fnTr(oSeries.label)+': '+format(nValue,1)+' '+oSeries.unit;}
   if(hBreaks.checked&&aBreaks[nIndex]){const oBreak=aBreaks[nIndex];hReadout.textContent+=' · '+[oBreak.timer?'Timer pause boundary':null,oBreak.gps?'Missing GPS position boundary':null,oBreak.gap?'Long recording gap':null,oBreak.segment?'Track segment boundary':null].filter(Boolean).map(fnTr).join(', ');}
   oCursor=Number.isFinite(oItem.point.lat)&&Number.isFinite(oItem.point.lon)?oItem.point:null;
   if(!oCursor)hReadout.textContent+=' · '+fnTr('GPS position unavailable for this sample.');
   renderCursor(bReveal);
  }
  /** Najde nejbližší skutečný vzorek v seřazené ose; neinterpoluje naměřené údaje. */
  function nearestSample(nTarget){if(!aAxisPoints.length)return 0;let nLow=0,nHigh=aAxisPoints.length-1;while(nLow<nHigh){const nMid=Math.floor((nLow+nHigh)/2);if(aAxisPoints[nMid].x<nTarget)nLow=nMid+1;else nHigh=nMid;}return (nLow>0&&Math.abs(aAxisPoints[nLow-1].x-nTarget)<Math.abs(aAxisPoints[nLow].x-nTarget)?aAxisPoints[nLow-1]:aAxisPoints[nLow]).index;}
  /** Umístí kurzor do grafu podle relativní polohy vzorku; nemění bitmapu ani mapu. */
  function positionGraphCursor(oGraph,nX){oGraph.cursor.hidden=nX===null||!oGraph.width;if(!oGraph.cursor.hidden)oGraph.cursor.style.left=(oGraph.left+nX*oGraph.span)+'px';}
  /** Vykreslí veličinu v logických pixelech. Pauzy FIT jsou volitelné; chybějící hodnoty a GPX segmenty se respektují vždy. */
  function drawSeries(oCtx,oSeries,oGraph){oCtx.strokeStyle=oSeries.color;oCtx.lineWidth=1.5;oCtx.lineJoin='round';oCtx.beginPath();let bStarted=false,nSegment=-1,nPreviousX=-1;
   for(const [nIndex,oItem] of aProfile.entries()){const nValue=oSeries.values[nIndex],nX=axis(oItem);if(nValue===null||nX===null||(hBreaks.checked&&(oItem.segment!==nSegment||aBreaks[nIndex]))||nX<nPreviousX)bStarted=false;nSegment=oItem.segment;if(nValue===null||nX===null)continue;const nY=oSeries.max===oSeries.min?oGraph.height/2:oGraph.height-oGraph.padY-(oGraph.height-2*oGraph.padY)*(nValue-oSeries.min)/(oSeries.max-oSeries.min);const nPx=oGraph.left+oGraph.span*nX;if(bStarted)oCtx.lineTo(nPx,nY);else{oCtx.moveTo(nPx,nY);bStarted=true;}nPreviousX=nX;}oCtx.stroke();}
  /** Překreslí graf v aktuální velikosti CSS a fyzických pixelech displeje. Rozpočet 4 Mi pixelů na graf omezuje paměť; data se nemění. */
  function paintGraph(oGraph){
   const hGraph=oGraph.canvas,oRect=hGraph.getBoundingClientRect(),nWidth=oRect.width,nHeight=oRect.height;if(nWidth<1||nHeight<1)return;
   const nRatio=Math.min(window.devicePixelRatio||1,8192/nWidth,8192/nHeight,Math.sqrt(4194304/(nWidth*nHeight)));
   const nPixelWidth=Math.max(1,Math.floor(nWidth*nRatio)),nPixelHeight=Math.max(1,Math.floor(nHeight*nRatio));
   const sText=getComputedStyle(hDetails).color||'#888';
   if(oGraph.width===nWidth&&oGraph.height===nHeight&&hGraph.width===nPixelWidth&&hGraph.height===nPixelHeight&&oGraph.textColor===sText)return;
   oGraph.width=nWidth;oGraph.height=nHeight;oGraph.textColor=sText;
   const bCombined=oGraph.group.length>1,oFirst=oGraph.group[0];oGraph.left=Math.min(bCombined?12:52,nWidth/4);const nRight=Math.min(10,nWidth/10);oGraph.span=Math.max(1,nWidth-oGraph.left-nRight);oGraph.padY=Math.min(10,nHeight/4);
   hGraph.width=nPixelWidth;hGraph.height=nPixelHeight;const oCtx=hGraph.getContext('2d');if(!oCtx)return;
   oCtx.setTransform(nPixelWidth/nWidth,0,0,nPixelHeight/nHeight,0,0);oCtx.font='11px sans-serif';oCtx.textAlign='right';oCtx.textBaseline='middle';oCtx.lineWidth=1;
   for(const nFraction of [0,.25,.5,.75,1]){const nY=nHeight-oGraph.padY-nFraction*(nHeight-2*oGraph.padY);oCtx.strokeStyle=sText;oCtx.globalAlpha=.18;oCtx.beginPath();oCtx.moveTo(oGraph.left,nY);oCtx.lineTo(oGraph.left+oGraph.span,nY);oCtx.stroke();if(!bCombined){oCtx.globalAlpha=.9;oCtx.fillStyle=sText;oCtx.fillText(format(oFirst.min+nFraction*(oFirst.max-oFirst.min),1),oGraph.left-5,nY);}}oCtx.globalAlpha=1;
   if(hBreaks.checked){oCtx.save();oCtx.fillStyle='#d97706';oCtx.globalAlpha=.16;for(let nIndex=1;nIndex<aBreaks.length;nIndex++){if(!aBreaks[nIndex])continue;const nA=axis(aProfile[nIndex-1]),nB=axis(aProfile[nIndex]);if(nA===null||nB===null||nB<nA)continue;const nX=oGraph.left+oGraph.span*nA,nBand=Math.max(2,oGraph.span*(nB-nA));oCtx.fillRect(nX,0,Math.min(nBand,nWidth-nX),nHeight);}oCtx.restore();}
   for(const oSeries of oGraph.group)drawSeries(oCtx,oSeries,oGraph);
   oGraph.ticks.style.paddingLeft=oGraph.left+'px';oGraph.ticks.style.paddingRight=nRight+'px';
   positionGraphCursor(oGraph,aProfile[nCursorIndex]?axis(aProfile[nCursorIndex]):null);
  }
  /** Aktualizuje pouze grafy, jejichž skutečné rozměry, DPI nebo barva textu se změnily. */
  function resizeGraphs(){for(const oGraph of aGraphs)paintGraph(oGraph);}
  const oGraphResize=new ResizeObserver(resizeGraphs);let oDprQuery=null;
  /** Sleduje změnu hustoty pixelů při zoomu či přesunu mezi monitory, i bez změny CSS rozměru. */
  function watchDpr(){oDprQuery?.removeEventListener('change',watchDpr);oDprQuery=window.matchMedia('(resolution: '+(window.devicePixelRatio||1)+'dppx)');oDprQuery.addEventListener('change',watchDpr);resizeGraphs();}
  watchDpr();window.addEventListener('resize',resizeGraphs);
  fnDisposeGraphs=()=>{oGraphResize.disconnect();oDprQuery?.removeEventListener('change',watchDpr);window.removeEventListener('resize',resizeGraphs);aGraphs.length=0;};
  /** Vytvoří grafy a nezávislou kurzorovou vrstvu; bitmapy se vykreslí až podle layoutu. */
  function drawGraphs(){
   oGraphResize.disconnect();hCharts.replaceChildren();aGraphs.length=0;
   aAxisPoints=aProfile.map((oItem,nIndex)=>({x:axis(oItem),index:nIndex})).filter(oPoint=>oPoint.x!==null).sort((oA,oB)=>oA.x-oB.x);
   const aGroups=hMode.value==='combined'&&aPlotted.length>1?[aPlotted]:aPlotted.map(oSeries=>[oSeries]);
   for(const aGroup of aGroups){const bCombined=aGroup.length>1,oFirst=aGroup[0],hLabel=element('strong',bCombined?fnTr('Combined chart'):fnTr(oFirst.label)+' ('+oFirst.unit+')'),hGraph=element('canvas'),hFrame=element('div'),hCursorLine=element('span'),hTicks=element('div');
    hGraph.className='hc-navigation-track-profile'+(bCombined?' is-combined':'');hGraph.setAttribute('aria-label',hLabel.textContent);hFrame.className='hc-navigation-track-chart-frame';hCursorLine.className='hc-navigation-track-chart-cursor';hCursorLine.setAttribute('aria-hidden','true');hCursorLine.hidden=true;hFrame.append(hGraph,hCursorLine);
    const oGraph={canvas:hGraph,cursor:hCursorLine,ticks:hTicks,group:aGroup,width:0,height:0,left:0,span:1,padY:0,textColor:''};
    /** Pohyb nebo kliknutí nad grafem posune kurzor na nejbližší skutečný vzorek. */
    function moveCursor(oEvent){if(!aAxisPoints.length||!oGraph.width)return;const oRect=hGraph.getBoundingClientRect(),nTarget=Math.max(0,Math.min(1,(oEvent.clientX-oRect.left-oGraph.left)/oGraph.span)),nBest=nearestSample(nTarget);if(nBest!==nCursorIndex)profile(nBest,true);else renderCursor(true);}
    hGraph.onclick=moveCursor;hGraph.onpointermove=oEvent=>{if(oEvent.pointerType==='mouse')moveCursor(oEvent);};
    hCharts.append(hLabel);
    if(bCombined){const hLegend=element('div');hLegend.className='hc-navigation-track-legend';for(const oSeries of aGroup){const hKey=element('span'),hSwatch=element('span');hSwatch.className='hc-navigation-track-legend-swatch';hSwatch.style.backgroundColor=oSeries.color;hKey.append(hSwatch,document.createTextNode(fnTr(oSeries.label)+' '+format(oSeries.min,1)+'–'+format(oSeries.max,1)+' '+oSeries.unit));hLegend.append(hKey);}hCharts.append(hLegend,element('small',fnTr('Each curve uses its own scale shown in the legend.')));}
    hTicks.className='hc-navigation-track-axis';for(const nFraction of [0,.25,.5,.75,1])hTicks.append(element('small',axisText(nViewStart+(nViewEnd-nViewStart)*nFraction)));hCharts.append(hFrame,hTicks);aGraphs.push(oGraph);oGraphResize.observe(hGraph);paintGraph(oGraph);
   }
   profile(nCursorIndex);
  }
  hBreaks.onchange=()=>{hBreakCount.hidden=!hBreaks.checked;drawGraphs();};hAxis.onchange=resetSection;hMode.onchange=drawGraphs;hRange.oninput=()=>profile(nearestSample(Number(hRange.value)/Math.max(1,Number(hRange.max))),true);hBody.append(element('strong',fnTr('Ride progress')),element('small',fnTr('Chart horizontal axis')+': '+fnTr(hAxis.value==='time'?'Elapsed time':'Distance')));if(hBreaks.checked)hBody.append(hBreakHelp,hBreakCount);hBody.append(hZoom,hRange,hReadout,hCharts);
  if(aPlotted.length){const hHistogram=element('div'),hMetric=element('select'),hMetricLabel=element('label',fnTr('Histogram')+' ');hMetric.setAttribute('aria-label',fnTr('Histogram'));for(const [nIndex,oSeries] of aPlotted.entries()){const hOption=element('option',fnTr(oSeries.label));hOption.value=String(nIndex);hMetric.append(hOption);}const nPreferred=aPlotted.findIndex(oSeries=>oSeries.label===oCardPrefs.histogram),nSpeed=aPlotted.findIndex(oSeries=>oSeries.label==='Speed');hMetric.value=String(nPreferred>=0?nPreferred:nSpeed>=0?nSpeed:0);hBody.append(element('strong',fnTr('Histogram')+' · '+fnTr(aPlotted[Number(hMetric.value)].label)),hHistogram);
   /** Přepočítá histogram vybrané metriky ze skutečných vzorků. */
   function drawHistogram(){const oSeries=aPlotted[Number(hMetric.value)];histogram(oSeries.values.filter(Number.isFinite),oSeries.unit,hHistogram);}
   hMetric.onchange=drawHistogram;drawHistogram();}
  drawGraphs();
 }
 /** Ověří, že jsou v načteném seznamu alespoň dvě vybrané jízdy; vrací bool bez vedlejších účinků. */
 function canCompare(){return !bBusy&&!bDestroyed&&aEntries.filter(oEntry=>oEntry.visible).length>=2;}
 /** Otevře společnou kartu a přizpůsobí mapu vybraným jízdám, bez změny výběru a síťových požadavků. */
 function compareSelected(){
  if(!canCompare())return;
  aCompared=aEntries.filter(oEntry=>oEntry.visible);
  oSelected=null;oCursor=null;
  oOptions.openDetail?.();
  renderDetail();
  if(!aCompared.every(oEntry=>fitsViewport(oEntry.track))){
   fnFit({segments:aCompared.flatMap(oEntry=>oEntry.track.segments)});
  }
  fnRefresh();
  (hDetails.querySelector('select')??hDetails.querySelector('button'))?.focus({preventScroll:true});
 }
 /** Z profilu jízdy oEntry vrátí vzorky pro společný graf bez zápisu. Odhad rychlosti používá jen GPS interval uvnitř segmentu. */
 function comparisonProfile(oEntry){
  const aProfile=oEntry.stats.profile,oBoundaries=new Set(mapSegments(oEntry).map(aSegment=>aSegment[0]));
  return aProfile.map((oItem,nIndex)=>{
   const oPoint=oItem.point,oPrevious=aProfile[nIndex-1];
   const bBreak=!oPrevious||oPrevious.segment!==oItem.segment||oBoundaries.has(oPoint);
   const nSeconds=!bBreak&&Number.isFinite(oPoint.time)&&Number.isFinite(oPrevious.point.time)?(oPoint.time-oPrevious.point.time)/1000:0;
   const nSpeed=Number.isFinite(oPoint.speed)?oPoint.speed:nSeconds>0?(oItem.distance-oPrevious.distance)/nSeconds:null;
   return {distance:oItem.distance,point:oPoint,break:bBreak,ele:oPoint.ele,speed:Number.isFinite(nSpeed)?nSpeed*3.6:null,heartRate:oPoint.heartRate};
  });
 }
 /** Pro profil aProfile a vzdálenost nDistance vyhledá nejbližší vzorek. Za koncem vrací null, beze změny profilu. */
 function comparisonSample(aProfile,nDistance){
  if(!aProfile.length||nDistance>aProfile.at(-1).distance)return null;
  let nLow=0,nHigh=aProfile.length-1;
  while(nLow<nHigh){
   const nMid=Math.floor((nLow+nHigh)/2);
   if(aProfile[nMid].distance<nDistance)nLow=nMid+1;else nHigh=nMid;
  }
  const oCurrent=aProfile[nLow],oPrevious=aProfile[nLow-1];
  return oPrevious&&nDistance-oPrevious.distance<oCurrent.distance-nDistance?oPrevious:oCurrent;
 }
 /** Z vybraných jízd vytvoří posuvnou tabulku souhrnů; hBody je cílová karta. Vrací funkci pro úklid sledování velikosti a posluchače posunu. */
 function comparisonTable(hBody){
  const hTable=element('table'),hHead=element('thead'),hHeaderRow=element('tr'),hRows=element('tbody');
  hTable.className='hc-navigation-track-stat-table hc-navigation-compare-table';
  for(const [nIndex,sLabel] of [fnTr('Ride data'),...aCompared.map((oEntry,nIndex)=>aCompareLabels[nIndex]+' · '+oEntry.name)].entries()){
   const hCell=element('th',sLabel);hCell.scope='col';
   if(nIndex){
    const hName=element('span',sLabel);hName.className='hc-navigation-compare-name';hName.title=sLabel;hCell.replaceChildren(hName);hCell.title=sLabel;
    hCell.style.borderTop='4px '+(nIndex===1?'solid ':'dashed ')+aCompared[nIndex-1].color;
   }
   hHeaderRow.append(hCell);
  }
  hHead.append(hHeaderRow);hTable.append(hHead,hRows);
  const aMetrics=aCompared.map(oEntry=>metrics({...oEntry,elevationEnabled:false}));
  for(const [sLabel,aValues] of [
   ['Ride date',aCompared.map(oEntry=>dateText(startDate(oEntry),true))],
   ['Distance',aMetrics.map(oMetric=>format(oMetric.distance/1000,2)+' km')],
   ['Ascent',aMetrics.map(oMetric=>Number.isFinite(oMetric.gain)?format(oMetric.gain)+' m':'—')],
   ['Descent',aMetrics.map(oMetric=>Number.isFinite(oMetric.loss)?format(oMetric.loss)+' m':'—')],
   ['Duration',aMetrics.map(oMetric=>duration(oMetric.duration)+(Number.isFinite(oMetric.duration)&&!oMetric.nativeTime?' · '+fnTr('GPS segment duration'):''))]
  ]){
   const hRow=element('tr'),hLabel=element('th',fnTr(sLabel));hLabel.scope='row';hRow.append(hLabel);
   for(const sValue of aValues)hRow.append(element('td',sValue));
   hRows.append(hRow);
  }
  const hWrap=element('div'),hScroll=element('div'),hControl=element('label'),hSlider=element('input');
  hWrap.className='hc-navigation-compare-table-wrap';hScroll.className='hc-navigation-compare-scroll';hScroll.tabIndex=0;hScroll.setAttribute('role','region');hScroll.setAttribute('aria-label',fnTr('Ride data'));
  hControl.className='hc-navigation-compare-scroll-control';hControl.hidden=true;hSlider.type='range';hSlider.min='0';hSlider.max='1000';hSlider.value='0';hSlider.setAttribute('aria-label',fnTr('Scroll ride comparison'));
  hTable.style.minWidth=(152*(aCompared.length+1))+'px';hScroll.append(hTable);hControl.append(element('span',fnTr('Scroll ride comparison')),hSlider);hWrap.append(hScroll,hControl);hBody.append(hWrap);
  /** Synchronizuje ovladač s nativním posunem, včetně změny velikosti karty. */
  function syncScroll(){const nMax=hScroll.scrollWidth-hScroll.clientWidth;hControl.hidden=nMax<=1;hSlider.value=String(nMax>0?Math.round(1000*hScroll.scrollLeft/nMax):0);}
  hSlider.oninput=()=>{hScroll.scrollLeft=(hScroll.scrollWidth-hScroll.clientWidth)*Number(hSlider.value)/1000;};
  hScroll.addEventListener('scroll',syncScroll,{passive:true});const oScrollObserver=new ResizeObserver(syncScroll);oScrollObserver.observe(hScroll);oScrollObserver.observe(hTable);syncScroll();
  /** Uvolní sledování tabulky při zavření nebo překreslení karty. */
  return ()=>{oScrollObserver.disconnect();hScroll.removeEventListener('scroll',syncScroll);hSlider.oninput=null;};
 }
 /** Z aktuálního výběru sestaví kartu se společnou osou a měřítkem; vrací void, mění DOM a mapové kurzory. */
 function renderComparison(){
  const aProfiles=aCompared.map(comparisonProfile);
  const nDistance=Math.max(0,...aProfiles.map(aProfile=>aProfile.at(-1)?.distance??0));
  const hBody=element('div');hBody.className='hc-navigation-track-card-body';
  cardHeader(fnTr('Compare rides'));placeCard();hDetails.append(hBody);
  const fnDisposeTable=comparisonTable(hBody);fnDisposeGraphs=fnDisposeTable;
  if(aCompared.some(oEntry=>oEntry.track.recovered))hBody.append(element('small',fnTr('Partial totals: invalid or missing data.')));
  if(!nDistance){hBody.append(element('p',fnTr('No comparable chart data.')));return;}
  const aFields=[['ele','Elevation profile','m'],['speed','Speed','km/h'],['heartRate','Heart rate','bpm']];
  const aAvailable=aFields.filter(([sField])=>aProfiles.some(aProfile=>aProfile.some(oSample=>Number.isFinite(oSample[sField]))));
  if(!aAvailable.length){hBody.append(element('p',fnTr('No comparable chart data.')));return;}
  const hMetric=element('select'),hMetricLabel=element('label',fnTr('Comparison metric')+' ');
  for(const [sField,sLabel,sUnit] of aAvailable){const hOption=element('option',fnTr(sLabel)+' ('+sUnit+')');hOption.value=sField;hMetric.append(hOption);}
  hMetric.value=aAvailable[0][0];hMetricLabel.append(hMetric);
  const hFrame=element('div'),hGraph=element('canvas'),hLine=element('span'),hTicks=element('div'),hRange=element('input'),hReadout=element('output');
  hFrame.className='hc-navigation-track-chart-frame';
  hGraph.className='hc-navigation-track-profile is-combined';hGraph.setAttribute('role','img');
  hLine.className='hc-navigation-track-chart-cursor';hLine.setAttribute('aria-hidden','true');
  hTicks.className='hc-navigation-track-axis';
  hRange.type='range';hRange.min='0';hRange.max='1000';hRange.value='0';hRange.className='hc-navigation-track-position';hRange.setAttribute('aria-label',fnTr('Comparison distance'));
  hReadout.setAttribute('aria-live','polite');
  const hSpeedNote=element('small',fnTr('GPS speed is estimated between recorded points when needed.'));
  const hZoom=element('div'),hFrom=element('input'),hTo=element('input'),hZoomReadout=element('small');hZoom.className='hc-navigation-track-zoom';
  for(const [hField,sLabel,sValue] of [[hFrom,'Section start','0'],[hTo,'Section end','1000']]){const hLabel=element('label',fnTr(sLabel));hField.type='range';hField.min='0';hField.max='1000';hField.value=sValue;hField.setAttribute('aria-label',fnTr(sLabel));hLabel.append(hField);hZoom.append(hLabel);}
  let nLeft=0,nSpan=1,nCursor=0,sUnit='',nMin=0,nMax=0,nViewStart=0,nViewEnd=nDistance;
  /** Vykreslí popisky společné vzdálenostní osy pro aktuální výřez. */
  function updateTicks(){hTicks.replaceChildren();for(const nFraction of [0,.25,.5,.75,1])hTicks.append(element('small',format((nViewStart+(nViewEnd-nViewStart)*nFraction)/1000,2)+' km'));}
  /** Zobrazí meze výřezu v kilometrech a zabrání jejich překřížení. */
  function sectionChange(bStart){if(Number(hFrom.value)>=Number(hTo.value)){if(bStart)hFrom.value=String(Number(hTo.value)-1);else hTo.value=String(Number(hFrom.value)+1);}hZoomReadout.textContent=format(nDistance*Number(hFrom.value)/1000000,2)+' – '+format(nDistance*Number(hTo.value)/1000000,2)+' km';}
  /** Přizpůsobí graf a mapu skutečným vzorkům všech porovnávaných jízd uvnitř výřezu. */
  function zoomSection(){const nStart=nDistance*Number(hFrom.value)/1000,nEnd=nDistance*Number(hTo.value)/1000;const aSegments=aProfiles.map(aProfile=>aProfile.filter(oSample=>oSample.distance>=nStart&&oSample.distance<=nEnd).map(oSample=>oSample.point)).filter(aPoints=>aPoints.length);if(!aSegments.length){hZoomReadout.textContent=fnTr('No data in selected section.');return;}nViewStart=nStart;nViewEnd=nEnd;nCursor=nViewStart;updateTicks();paintComparison();fnFit({segments:aSegments});fnRefresh();}
  /** Obnoví celý rozsah všech vybraných jízd. */
  function resetSection(){hFrom.value='0';hTo.value='1000';sectionChange(true);nViewStart=0;nViewEnd=nDistance;nCursor=0;updateTicks();paintComparison();fnFit({segments:aCompared.flatMap(oEntry=>oEntry.track.segments)});fnRefresh();}
  hFrom.oninput=()=>sectionChange(true);hTo.oninput=()=>sectionChange(false);sectionChange(true);updateTicks();
  hZoom.append(hZoomReadout,button('Zoom selected section',zoomSection),button('Reset section zoom',resetSection));
  hFrame.append(hGraph,hLine);hBody.append(hMetricLabel,hSpeedNote,hZoom,hFrame,hTicks,hRange,hReadout);
  /** Nastaví odečet, čáru grafu a GPS značky na nejbližší skutečné vzorky. Vstup vzdálenost v metrech. */
  function showDistance(nTarget){
   nCursor=Math.max(nViewStart,Math.min(nViewEnd,nTarget));nTarget=nCursor;hLine.style.left=(nLeft+(nTarget-nViewStart)/(nViewEnd-nViewStart)*nSpan)+'px';
   const sDistance=format(nTarget/1000,2)+' km';
   hRange.value=String(Math.round((nTarget-nViewStart)/(nViewEnd-nViewStart)*1000));hRange.setAttribute('aria-valuetext',sDistance);
   const aSamples=aProfiles.map(aProfile=>{const oSample=comparisonSample(aProfile,nTarget);return oSample&&oSample.distance>=nViewStart&&oSample.distance<=nViewEnd?oSample:null;});
   hReadout.textContent=[sDistance,...aSamples.map((oSample,nIndex)=>{
    const nValue=oSample?.[hMetric.value];
    const sValue=Number.isFinite(nValue)?format(nValue,1)+' '+sUnit:'—';
    return aCompareLabels[nIndex]+': '+sValue+(oSample?' ('+format(oSample.distance/1000,2)+' km)':'');
   })].join(' · ');
   aComparePoints=aSamples.map(oSample=>oSample?.point??null);
   renderCursor();
  }
  /** Vykreslí vybrané série na společně škálované plátno; zachová segmenty i chybějící údaje. */
  function paintComparison(){
   const {width:nWidth,height:nHeight}=hGraph.getBoundingClientRect();
   if(nWidth<1||nHeight<1)return;
   const nRatio=Math.min(window.devicePixelRatio||1,8192/nWidth,8192/nHeight,Math.sqrt(4194304/(nWidth*nHeight)));
   hGraph.width=Math.max(1,Math.floor(nWidth*nRatio));hGraph.height=Math.max(1,Math.floor(nHeight*nRatio));
   const oCtx=hGraph.getContext('2d');if(!oCtx)return;
   oCtx.setTransform(hGraph.width/nWidth,0,0,hGraph.height/nHeight,0,0);
   nLeft=Math.min(52,nWidth/4);const nRight=Math.min(10,nWidth/10);nSpan=Math.max(1,nWidth-nLeft-nRight);
   hTicks.style.paddingInlineStart=nLeft+'px';hTicks.style.paddingInlineEnd=nRight+'px';
   const nPad=10,nRange=nMax-nMin||1,sText=getComputedStyle(hDetails).color||'#888';
   oCtx.font='11px sans-serif';oCtx.textAlign='right';oCtx.textBaseline='middle';
   for(const nFraction of [0,.5,1]){
    const nY=nHeight-nPad-nFraction*(nHeight-2*nPad);
    oCtx.strokeStyle=sText;oCtx.globalAlpha=.18;oCtx.beginPath();oCtx.moveTo(nLeft,nY);oCtx.lineTo(nLeft+nSpan,nY);oCtx.stroke();
    oCtx.fillStyle=sText;oCtx.globalAlpha=.9;oCtx.fillText(format(nMin+nRange*nFraction,1),nLeft-5,nY);
   }
   oCtx.globalAlpha=1;oCtx.lineWidth=2;oCtx.lineJoin='round';
   for(const [nIndex,aProfile] of aProfiles.entries()){
    oCtx.strokeStyle=aCompared[nIndex].color;oCtx.setLineDash(nIndex%3===0?[]:nIndex%3===1?[6,4]:[2,4]);oCtx.beginPath();
    let bConnected=false;
    for(const oSample of aProfile){
     const nValue=oSample[hMetric.value];
     if(!Number.isFinite(nValue)||oSample.distance<nViewStart||oSample.distance>nViewEnd){bConnected=false;continue;}
     const nX=nLeft+nSpan*(oSample.distance-nViewStart)/(nViewEnd-nViewStart),nY=nHeight-nPad-(nHeight-2*nPad)*(nValue-nMin)/nRange;
     if(bConnected&&(!oCardPrefs.showBreaks||!oSample.break))oCtx.lineTo(nX,nY);
     else{oCtx.moveTo(nX,nY);oCtx.lineTo(nX+.5,nY);}
     bConnected=true;
    }
    oCtx.stroke();
   }
   showDistance(nCursor);
  }
  /** Přepočítá společný rozsah zvolené metriky a aktualizuje graf i jeho popisek. */
  function changeMetric(){
   const sField=hMetric.value;
   hSpeedNote.hidden=sField!=='speed';
   sUnit=aAvailable.find(([sKey])=>sKey===sField)[2];
   hGraph.setAttribute('aria-label',hMetric.selectedOptions[0].textContent);
   nMin=Infinity;nMax=-Infinity;
   for(const aProfile of aProfiles)for(const oSample of aProfile){
    const nValue=oSample[sField];if(!Number.isFinite(nValue))continue;
    nMin=Math.min(nMin,nValue);nMax=Math.max(nMax,nValue);
   }
   if(nMax===nMin){nMin-=.5;nMax+=.5;}
   paintComparison();
  }
  /** Převede kliknutí či pohyb myší na vzdálenost na společné ose. Mění kurzory a odečet. */
  function moveComparison(oEvent){
   const nOffset=oEvent.clientX-hGraph.getBoundingClientRect().left-nLeft;
   showDistance(nViewStart+(nViewEnd-nViewStart)*Math.max(0,Math.min(1,nOffset/nSpan)));
  }
  hGraph.onclick=moveComparison;
  hGraph.onpointermove=oEvent=>{if(oEvent.pointerType==='mouse')moveComparison(oEvent);};
  hRange.oninput=()=>showDistance(nViewStart+(nViewEnd-nViewStart)*Number(hRange.value)/1000);
  hMetric.onchange=changeMetric;changeMetric();
  const oObserver=new ResizeObserver(paintComparison);oObserver.observe(hGraph);
  window.addEventListener('resize',paintComparison);
  fnDisposeGraphs=()=>{fnDisposeTable();oObserver.disconnect();window.removeEventListener('resize',paintComparison);};
 }
 /** Převede kód chyby importu na překlad; vstup kód chyby, výstup text, bez I/O. */
 function importError(sCode){return fnTr(({GPX_LIMIT:'Track import limit reached',TRACK_FORMAT:'Unsupported file format',FIT_EMPTY_FILE:'Empty FIT file',FIT_EMPTY:'FIT file contains no GPS track',ZIP_LIMIT:'ZIP import limit reached',ZIP_INVALID:'Invalid ZIP archive or entry',ZIP_EMPTY:'ZIP contains no GPX or FIT files',ZIP_UNSUPPORTED:'Unsupported ZIP compression or encryption'})[sCode]||'Invalid or empty GPX/FIT file');}
 /** Importuje jeden originál, kontroluje rozpočty a vrací nové položky; při produkčním importu zapíše originál přes úložiště. */
 async function addFile(oFile,sPath){
  if(oFile.size>oCore.maxBytes)throw new Error('GPX_LIMIT');
  const nExistingBytes=[...new Set(aEntries.map(oEntry=>oEntry.file))].reduce((nSum,oItem)=>nSum+oItem.size,0);
  if(!oStorage&&nExistingBytes+oFile.size>24*1024*1024)throw new Error('GPX_LIMIT');
  const aTracks=await oCore.parseFile(oFile,oFile.name);if(bDestroyed)return [];
  const aNew=aTracks.map(oTrack=>({track:oTrack,stats:oCore.analyze(oTrack),file:oFile,name:oTrack.name||sPath,color:aColors[0],visible:!oStorage,cache:new Map()}));
  if(!oStorage&&(aEntries.length+aNew.length>24||aEntries.reduce((nSum,oItem)=>nSum+(oItem.track.samples?.length??oItem.stats.count),0)+aNew.reduce((nSum,oItem)=>nSum+(oItem.track.samples?.length??oItem.stats.count),0)>200000))throw new Error('GPX_LIMIT');
  const aAdded=[];
  for(const [nIndex,oEntry] of aNew.entries()){
   if(oStorage){const oRow=await oStorage.create(oFile,oEntry.name,nIndex);if(oRow.duplicate||aEntries.some(oExisting=>oExisting.id===oRow.id))continue;oEntry.id=oRow.id;oEntry.permission=oRow.permission;oEntry.name=oRow.name;}
   oEntry.color=aColors[aEntries.length%aColors.length];if(!oStorage)aEntries.push(oEntry);aAdded.push(oEntry);
  }return aAdded;
 }
 /** Importuje jednotlivé soubory i ZIP postupně; zobrazuje souhrn, zachová originály.
  * Vedlejší účinky: DOM, paměť panelu a zápis importovaných souborů přes úložiště. */
 async function importFiles(){
  if(bBusy)return;bBusy=true;hInput.disabled=true;const aFiles=Array.from(hInput.files||[]),aErrors=[];let nImported=0,nInvalid=0,oLast=null;if(aFiles.length)oOptions.focusList?.();
  /** Zpracuje člena nebo soubor, zaznamená chybu a pokračuje; mění souhrn a seznam. */
  async function processFile(oFile,sPath){
   if(bDestroyed)return;
   try{const aNew=await addFile(oFile,sPath);if(aNew.length){nImported+=aNew.length;nInvalid+=aNew.filter(oEntry=>oEntry.track.recovered).length;oLast=aNew[0];}}
   catch(oError){aErrors.push((oStorage&& !/^(?:FIT_|GPX_|ZIP_|TRACK_)/.test(oError.message)?fnTr(oError.message):importError(oError.message))+' · '+sPath);}
  }
  try{
   hStatus.textContent=fnTr('Import in progress');
   for(const oFile of aFiles){if(bDestroyed)break;
    if(/\.zip$/i.test(oFile.name)){
     try{for await(const oMember of oCore.archiveFiles(oFile)){if(bDestroyed)break;const sPath=oFile.name+' / '+oMember.name;if(oMember.error)aErrors.push(importError(oMember.error)+' · '+sPath);else await processFile(oMember.file,oMember.name);}}
     catch(oError){aErrors.push(importError(oError.message)+' · '+oFile.name);}
    }else await processFile(oFile,oFile.name);
   }
   if(!bDestroyed){if(oStorage){aPageHistory.length=0;const bRestored=await restore(0);if(bDestroyed||!bRestored)return;if(oLast)oLast=aEntries.find(oEntry=>oEntry.id===oLast.id)||null;}if(oLast&&nImported===1)select(oLast,!oStorage);else{if(oLast){aCompared=null;oSelected=null;oCursor=null;fnFit(oLast.track);}update();fnRefresh();}hStatus.textContent=fnTr('Imported tracks')+': '+nImported+' · '+fnTr('Invalid recovered tracks')+': '+nInvalid+' · '+fnTr('Skipped files')+': '+aErrors.length; if(aErrors.length)hStatus.textContent+=' | '+aErrors.join(' | ');if(!oStorage)hStatus.textContent+=' | '+fnTr('Tracks are temporary until exported.');else if(nNextPage!==null)hStatus.textContent+=' | '+fnTr('More tracks on next page.');}
  }finally{hInput.value='';bBusy=false;hInput.disabled=false;}
 }
 hInput.onchange=()=>void importFiles();updateTotals();
 /** Načte jednu stránku autorizovaných originálů a analyzuje ji. Další stránka začíná prvním nevešlým záznamem; neomezuje trvalý archiv. */
 async function restore(nStart=0){if(!oStorage)return; bBusy=true;hInput.disabled=true;hPrevious.disabled=true;hNext.disabled=true;let nSkipped=0,nBytes=0,nPoints=0;
  try{
   await pVisibility;if(bDestroyed)return;
   const aRows=await oStorage.list();if(bDestroyed)return;
   if(nStart===0&&!aPageHistory.length){aRows.sort((oLeft,oRight)=>Number(oRight.visible===true)-Number(oLeft.visible===true));aPageIds=aRows.map(oRow=>oRow.id);}
   else{const oOrder=new Map(aPageIds.map((sId,nIndex)=>[sId,nIndex]));aRows.sort((oLeft,oRight)=>(oOrder.get(oLeft.id)??Infinity)-(oOrder.get(oRight.id)??Infinity));}
   if(nStart>=aRows.length&&nStart>0){nStart=0;aPageHistory.length=0;}
   nPageStart=nStart;nNextPage=null;aCompared=null;aEntries.length=0;oFocused=null;oSelected=null;oCursor=null;
   for(let nIndex=nStart;nIndex<aRows.length;nIndex++){
    const oRow=aRows[nIndex];if(bDestroyed)break;
    if(aEntries.length>=24||nBytes+Number(oRow.byte_count)>24*1024*1024){nNextPage=nIndex;break;}
    try{const oFile=await oStorage.file(oRow.id,oRow.filename),aTracks=await oCore.parseFile(oFile,oFile.name),oTrack=aTracks[Number(oRow.track_index)];if(!oTrack)throw new Error('Invalid file.');const oStats=oCore.analyze(oTrack);
     const nSamples=oTrack.samples?.length??oStats.count;
     if(nPoints+nSamples>200000){nNextPage=nIndex;break;}
     if(bDestroyed)break;nBytes+=oFile.size;nPoints+=nSamples;aEntries.push({id:oRow.id,permission:oRow.permission,track:oTrack,stats:oStats,file:oFile,name:oRow.name,color:aColors[aEntries.length%aColors.length],visible:oRow.visible===true,cache:new Map()});
    }catch(oError){nSkipped++;}
   }
   if(!bDestroyed){update();fnRefresh();hPages.hidden=!aPageHistory.length&&nNextPage===null;hStatus.textContent=fnTr('Loaded tracks')+': '+aEntries.length+' / '+aRows.length+(nSkipped?' · '+fnTr('Skipped files')+': '+nSkipped:'')+(nNextPage!==null?' · '+fnTr('More tracks on next page.'):'');}return !bDestroyed;
  }catch(oError){report(oError);return false;}finally{bBusy=false;hInput.disabled=false;hPrevious.disabled=!aPageHistory.length;hNext.disabled=nNextPage===null;}}
 void restore();
 /** Určí hranici časové mezery shodně s grafem; vstup pole skutečných vzorků, výstup ms. */
 function gapThreshold(aPoints){const aIntervals=[];for(let nIndex=1;nIndex<aPoints.length;nIndex++){const nA=aPoints[nIndex-1].time,nB=aPoints[nIndex].time;if(Number.isFinite(nA)&&Number.isFinite(nB)&&nB>nA)aIntervals.push(nB-nA);}aIntervals.sort((nA,nB)=>nA-nB);return Math.max(15000,5*(aIntervals[Math.floor(aIntervals.length/2)]||0));}
 /** Rozdělí původní GPS segmenty před zjednodušením. Respektuje pauzy FIT, chybějící GPS a odhadnuté časové mezery; nemění originály ani statistiky. */
 function mapSegments(oEntry){if(oEntry.mapSegments)return oEntry.mapSegments;const aRaw=oEntry.track.segments,nGap=gapThreshold(oEntry.track.samples||oEntry.stats.profile.map(oItem=>oItem.point)),aParts=[];for(const aSegment of aRaw){let aPart=[],oPrevious=null;for(const oPoint of aSegment){const bBreak=oPrevious&&(oPoint.timerBreakBefore||(Number.isFinite(oPoint.time)&&Number.isFinite(oPrevious.time)&&(oPoint.time-oPrevious.time>nGap||oPoint.time<oPrevious.time)));if(bBreak&&aPart.length){aParts.push(aPart);aPart=[];}aPart.push(oPoint);oPrevious=oPoint;}if(aPart.length)aParts.push(aPart);}oEntry.mapSegments=aParts;return aParts;}
 /** Vrátí zobrazovací segmenty podle uživatelské volby. Spojení přes mezeru je pouze vizuální, nikoli nový GPS vzorek. */
 function displaySegments(oEntry){if(oCardPrefs.showBreaks)return mapSegments(oEntry);if(!oEntry.continuousMapSegments)oEntry.continuousMapSegments=[oEntry.track.segments.flat()];return oEntry.continuousMapSegments;}
 /** Vrátí stejnou zjednodušenou geometrii pro vykreslení i výběr. Klíč zahrnuje režim přerušení; bez změny statistik. */
 function sampled(oEntry,nZoom){const nLimit=Math.min(100000,Math.max(500,Math.round(500*2**(nZoom/3)))),sKey=String(nLimit)+':'+String(oCardPrefs.showBreaks);if(!oEntry.cache.has(sKey)){oEntry.cache.clear();oEntry.cache.set(sKey,displaySegments(oEntry).map(aSegment=>oCore.sample(aSegment,Math.max(2,Math.ceil(nLimit*aSegment.length/Math.max(1,oEntry.stats.count))))));}return oEntry.cache.get(sKey);}
 /** Čtverec vzdálenosti pixelu od úsečky; zahrnuje i nulovou délku. Bez vedlejších účinků. */
 function segmentDistanceSquared(nX,nY,oA,oB){const nDx=oB.x-oA.x,nDy=oB.y-oA.y,nLength=nDx*nDx+nDy*nDy,nT=nLength?Math.max(0,Math.min(1,((nX-oA.x)*nDx+(nY-oA.y)*nDy)/nLength)):0;return (nX-oA.x-nT*nDx)**2+(nY-oA.y-nT*nDy)**2;}
 /** Vybere nejbližší viditelnou čáru v toleranci 9 CSS px. Překryvy řeší pořadím kreslení; při shodě lze zvolit trasu v seznamu. */
 function pick(nX,nY){
  if(bDestroyed||bBusy||!Number.isFinite(nX)||!Number.isFinite(nY))return false;
  let oHit=null,nBest=81;const nWorld=256*2**nRenderZoom;
  for(const oEntry of [...aEntries.filter(oItem=>oItem!==oFocused),...(oFocused?[oFocused]:[])]){if(!oEntry.visible)continue;for(const aSegment of sampled(oEntry,nRenderZoom)){let oPrevious=null;for(const oPoint of aSegment){const oPos=fnProject(oPoint),nDistance=oPrevious&&Math.hypot(oPos.x-oPrevious.x,oPos.y-oPrevious.y)<=nWorld/2?segmentDistanceSquared(nX,nY,oPrevious,oPos):segmentDistanceSquared(nX,nY,oPos,oPos);if(nDistance<=nBest){nBest=nDistance;oHit=oEntry;}oPrevious=oPos;}}}
  if(!oHit)return false;focusTrack(oHit,true);return true;
 }
 /** Promítne aktuální skutečný GPS vzorek do samostatné značky. bReveal povolí posun mapy
  * při interakci s grafem, pokud bod není vidět; vrací void, nemění výběr ani data.
  * Bez GPS značku skryje, nikdy nepoužívá poslední známou polohu jako aktuální. */
 function renderCursor(bReveal=false){
  if(bReveal&&oCursor&&oSelected&&!hDetails.hidden&&!bDestroyed)oOptions.revealPosition?.(oCursor,hDetails);
  placeCursor(hCursor,oSelected?oCursor:null,oSelected?.color);
  for(const [nIndex,hMarker] of aCompareMarkers.entries()){
   placeCursor(hMarker,aComparePoints[nIndex],aCompared?.[nIndex]?.color);
  }
  const oPositions=new Map();for(const [nIndex,hMarker] of aCompareMarkers.entries()){hMarker.textContent=aCompareLabels[nIndex];hMarker.classList.remove('is-overlapping');hMarker.title=aCompared?.[nIndex]?.name||'';if(hMarker.hidden)continue;const sKey=hMarker.style.left+','+hMarker.style.top;const aGroup=oPositions.get(sKey)||[];aGroup.push(hMarker);oPositions.set(sKey,aGroup);}
  for(const aGroup of oPositions.values()){if(aGroup.length<2)continue;const hLast=aGroup.at(-1),sLabels=aGroup.map(hMarker=>hMarker.textContent).join('/');hLast.title=sLabels;hLast.textContent=aGroup.length===2?sLabels:String(aGroup.length);hLast.classList.add('is-overlapping');for(const hMarker of aGroup.slice(0,-1))hMarker.hidden=true;}
 }
 /** Umístí předanou značku na skutečný GPS bod, nebo ji skryje mimo výřez. Mění pouze DOM značky. */
 function placeCursor(hMarker,oPoint,sColor){
  if(bDestroyed||hDetails.hidden||!oPoint){hMarker.hidden=true;return;}
  const oPos=fnProject(oPoint),nW=hMap.clientWidth,nH=hMap.clientHeight;
  if(!Number.isFinite(oPos.x)||!Number.isFinite(oPos.y)||oPos.x<0||oPos.x>nW||oPos.y<0||oPos.y>nH){hMarker.hidden=true;return;}
  hMarker.style.left=oPos.x+'px';hMarker.style.top=oPos.y+'px';
  hMarker.style.setProperty('--hc-track-cursor-color',sColor);hMarker.hidden=false;
 }
 /** Vykreslí viditelné trasy po segmentech na canvas; vstup nZoom, bez změny zdrojových bodů. */
 function render(nZoom){
  nRenderZoom=nZoom;
  const nW=hMap.clientWidth,nH=hMap.clientHeight,nDpr=Math.min(2,window.devicePixelRatio||1);if(!nW||!nH)return;
  const nWidth=Math.round(nW*nDpr),nHeight=Math.round(nH*nDpr);if(hCanvas.width!==nWidth)hCanvas.width=nWidth;if(hCanvas.height!==nHeight)hCanvas.height=nHeight;
  const oCtx=hCanvas.getContext('2d');if(!oCtx)return;oCtx.setTransform(nDpr,0,0,nDpr,0,0);oCtx.clearRect(0,0,nW,nH);oCtx.lineCap='round';oCtx.lineJoin='round';
  const nWorld=256*2**nZoom;
  /** Vykreslí jednu čáru; fokus je poslední vrstva, pulz mění pouze šířku, nikoli viditelnost. */
  function draw(oEntry,bFocus){
   oCtx.beginPath();for(const aSegment of sampled(oEntry,nZoom)){let oPrevious=null;for(const oPoint of aSegment){const oPos=fnProject(oPoint);if(!oPrevious||Math.hypot(oPos.x-oPrevious.x,oPos.y-oPrevious.y)>nWorld/2)oCtx.moveTo(oPos.x,oPos.y);else oCtx.lineTo(oPos.x,oPos.y);oPrevious=oPos;}if(aSegment.length===1){const oPos=fnProject(aSegment[0]);oCtx.moveTo(oPos.x-2,oPos.y);oCtx.lineTo(oPos.x+2,oPos.y);}}
   const nPulse=bFocus&&nFlashStart!==null?(1+Math.cos((performance.now()-nFlashStart)*2*Math.PI/700))/2:0;
   if(bFocus){oCtx.strokeStyle='#20262b';oCtx.lineWidth=9+4*nPulse;oCtx.stroke();}
   oCtx.strokeStyle='#fff';oCtx.lineWidth=bFocus?7+4*nPulse:6;oCtx.stroke();oCtx.strokeStyle=oEntry.color;oCtx.lineWidth=bFocus?4+3*nPulse:3;oCtx.stroke();
  }
  for(const oEntry of aEntries)if(oEntry.visible&&oEntry!==oFocused&&!aCompared?.includes(oEntry))draw(oEntry,false);
  if(oFocused?.visible&&!aCompared?.includes(oFocused))draw(oFocused,true);
  if(aCompared){
   for(const [nIndex,oEntry] of aCompared.entries()){oCtx.setLineDash(nIndex%3===0?[]:nIndex%3===1?[8,6]:[2,5]);draw(oEntry,false);}oCtx.setLineDash([]);
  }
  renderCursor();
 }
 /** Odstraní panel a vrstvu, uvolní data a zruší budoucí dokončení importu. */
 function destroy(){bDestroyed=true;fnDisposeGraphs();closeTools();document.removeEventListener('pointerdown',onToolsOutside,true);document.removeEventListener('keydown',onToolsKey,true);document.removeEventListener('scroll',onToolsLayout,true);window.removeEventListener('resize',onToolsLayout);window.visualViewport?.removeEventListener('resize',onToolsLayout);window.visualViewport?.removeEventListener('scroll',onToolsLayout);if(nFlashFrame)cancelAnimationFrame(nFlashFrame);nFlashFrame=0;nFlashStart=null;aEntries.length=0;oFocused=null;oSelected=null;oCursor=null;hInput.onchange=null;oResize.disconnect();hCanvas.remove();hCursor.remove();for(const hMarker of aCompareMarkers)hMarker.remove();hDetails.remove();aCompared=null;aComparePoints=[];hHost.replaceChildren();}
 /** Bez vstupu vrátí meze času aktivní jízdy v ms nebo null. Fotografie k jízdě neukládá. */
 function photoRange(){
  if(!oSelected)return null;
  if(oSelected.photoRange!==undefined)return oSelected.photoRange;
  let nFrom=Infinity,nTo=-Infinity;
  for(const oSample of oSelected.stats.profile){
   const nTime=oSample.point.time;
   if(Number.isFinite(nTime)){nFrom=Math.min(nTime,nFrom);nTo=Math.max(nTime,nTo);}
  }
  return oSelected.photoRange=nFrom<=nTo?[nFrom,nTo]:null;
 }
 return {photoRange,render,pick,destroy,settingsContent,openImport,canImport,exportSelected,canCompare,compareSelected,preferences:()=>({trackCardWidthPercent:oCardPrefs.widthPercent,trackCardHeightPercent:oCardPrefs.heightPercent,trackCardOpacity:oCardPrefs.opacity,trackChartAxis:oCardPrefs.axis,trackChartLayout:oCardPrefs.layout,trackChartShowBreaks:oCardPrefs.showBreaks,trackChartHistogram:oCardPrefs.histogram})};
};
})();
