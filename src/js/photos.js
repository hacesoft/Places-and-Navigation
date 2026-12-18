/* 2026-12-16 / 1.8.13: mobilní orientace mapy podle pohybu. Předpony o objekt, h prvek, s text, n číslo, a pole, b příznak, fn funkce. */
/* 2026-12-15 / 1.8.11: souhrn fotografie a GPS. Předpony o objekt, h prvek, s text, n číslo, b příznak, a pole, fn funkce. */
/* 2026-12-15 / 1.8.10: předvolba zobrazení fotografií po otevření. Předpony h prvek, s text, a pole, n číslo, o objekt, b příznak, fn funkce. */
/* 2026-12-15 / 1.8.9: volitelný zoom, časové meze médií a práce s cache. Předpony h prvek, s text, a pole, n číslo, o objekt, b příznak, fn funkce. */
/* 2026-12-15 / 1.8.7: galerie viditelné oblasti. Předpony h prvek, s text, a pole, n číslo, o objekt, b příznak, fn funkce. */
/* 2026-12-15 / 1.8.6: přiblížení skupin a rezerva výřezu. Předpony h prvek, s text, a pole, n číslo, o objekt, b příznak, fn funkce. */
/* 2026-12-15 / 1.8.5: náhledy médií na mapě a průběžné seskupování. Předpony h prvek, s text, a pole, n číslo, o objekt, b příznak, fn funkce. */
/* 2026-12-14 / 1.8.4: záložky, výběr více složek a živý stav. Předpony h prvek, s text, a pole, n číslo, o objekt, b příznak, fn funkce. */
/* 2026-12-14 / 1.8.3: karty, volba složky a Dashboard. Předpony s text, n číslo, a pole, o objekt, h prvek, b logická hodnota, fn funkce. */
/* 2026-12-14 / 1.8.1: filtrace a zobrazení fotografií a videí. Předpony s text, n číslo, a pole, o objekt, h prvek, b logická hodnota, fn funkce. */
/* 2026-12-14 / 1.8.0: samostatná vrstva fotografií a její index. Předpony s text, n číslo, a pole, o objekt, h prvek či stream, b logická hodnota, fn funkce, m smíšený typ. */

//** -------------------------------------------------------------------
/** Vytvoří samostatnou vrstvu z mapy, API a překladače. Vrací obsluhu nastavení, vykreslení a úklidu DOM. */
window.HcNavigationPhotos = function (oOptions) {
    'use strict';
    const {hMap,hHost,fnApi,fnTr,fnBounds,fnProject,fnDialog,fnRide}=oOptions;
    const sViewKey=oOptions.sUid?'hc_navigation:photo-view:'+oOptions.sUid:'';
    let sStartup=oOptions.sStartup==='hidden'?'hidden':'last';
    let nTimer=0,oRequest=null,sLast='',nLastHeading=0,aPoints=[],bClosed=false;
    const oActions={run:'Start indexing',pause:'Pause',off:'Stop',clear:'Invalidate index',rebuild:'Reindex'};

    //** -------------------------------------------------------------------
    /** Z tagu a prostého textu vrátí bezpečný DOM prvek bez vložení do dokumentu. */
    function element(sTag,sText='') {
        const hItem=document.createElement(sTag);
        hItem.textContent=sText;
        if(sTag==='button') hItem.type='button';
        return hItem;
    }
    const hLayer=element('div'),hMode=element('select'),hPeriod=element('div'),hNote=element('output');
    const hFrom=element('input'),hTo=element('input'),hRefresh=element('button',fnTr('Refresh status'));
    hLayer.className='hc-navigation-photo-layer';
    hMap.append(hLayer);
    hMode.setAttribute('aria-label',fnTr('Photos and videos'));
    for(const [sValue,sKey] of Object.entries({off:'Hidden',all:'All media',range:'Date range',ride:'Selected ride'})) {
        const hOption=element('option',fnTr(sKey));
        hOption.value=sValue;
        hMode.append(hOption);
    }
    const hCalendar=element('details'),hSummary=element('summary','📅 '+fnTr('Calendar'));
    const hSingle=element('input'),hSingleLabel=element('label'),hDatesNote=element('small');
    const aHandles=[],aLabels=[];
    let oPeriodRequest=null,nFirst=0,nLast=0,nSeek=0;
    hSingle.type='checkbox';
    hSingleLabel.append(hSingle,document.createTextNode(fnTr('One day')));
    hCalendar.append(hSummary);
    hPeriod.className='hc-navigation-period';
    for(const [hField,sKey] of [[hFrom,'From'],[hTo,'To']]) {
        const hLabel=element('label',fnTr(sKey)),hSlider=element('input');
        const hValue=element('strong'),hExact=element('label',fnTr(sKey));
        hSlider.type='range';
        hSlider.step='1';
        hSlider.setAttribute('aria-label',fnTr(sKey));
        hField.type='datetime-local';
        hField.step='60';
        hExact.append(hField);
        hCalendar.append(hExact);
        hLabel.append(hValue,hSlider);
        hPeriod.append(hLabel);
        aHandles.push(hSlider);
        aLabels.push(hValue);
        hSlider.oninput=()=>seek(hSlider);
        hField.onchange=()=>{
            hSingle.checked=false;
            updateDates();
            saveView();
            render();
        };
    }
    hPeriod.append(hSingleLabel,hDatesNote,hCalendar);
    hPeriod.hidden=true;
    hSingle.onchange=()=>seek(aHandles[0]);
    hRefresh.onclick=()=>refresh(true);
    hMode.onchange=()=>{bFirstOpen=false;refresh(false,true);setPane(true);saveView();};

    //** -------------------------------------------------------------------
    /** Z místního data vrátí pořadí dne nezávislé na změně letního času. Nic nemění. */
    function dayNumber(oDate) {
        return Date.UTC(oDate.getFullYear(),oDate.getMonth(),oDate.getDate())/86400000;
    }

    //** -------------------------------------------------------------------
    /** Z čísla dne vrátí datum pro místní kalendář bez posunu časového pásma. */
    function dayText(nDay) {
        return new Date(nDay*86400000).toISOString().slice(0,10);
    }

    //** -------------------------------------------------------------------
    /** Podle obou polí kalendáře nastaví jezdce, popisky a kontrolu pořadí. Nic nevrací. */
    function updateDates() {
        for(const [nIndex,hField] of [hFrom,hTo].entries()) {
            const oDate=new Date(hField.value);
            const sText=hField.value?oDate.toLocaleDateString(document.documentElement.lang||undefined):'—';
            aLabels[nIndex].textContent=sText;
            if(hField.value) aHandles[nIndex].value=String(dayNumber(oDate));
            aHandles[nIndex].setAttribute('aria-valuetext',sText);
        }
        aHandles[1].disabled=hSingle.checked||nFirst===nLast;
        const bValid=hFrom.value&&hTo.value&&hFrom.value<=hTo.value&&hFrom.validity.valid&&hTo.validity.valid;
        hDatesNote.textContent=bValid?'':fnTr('Invalid date range');
    }

    //** -------------------------------------------------------------------
    /** Ze změněného jezdce nastaví celé místní dny včetně poslední minuty.
     * Při rychlém posunu sloučí překreslení do posledního požadavku. Nic nevrací.
     */
    function seek(hSlider) {
        if(hSingle.checked||Number(aHandles[0].value)>Number(aHandles[1].value)) {
            for(const hHandle of aHandles) hHandle.value=hSlider.value;
        }
        hFrom.value=dayText(Number(aHandles[0].value))+'T00:00';
        hTo.value=dayText(Number(aHandles[1].value))+'T23:59';
        updateDates();
        saveView();
        clearTimeout(nSeek);
        nSeek=setTimeout(render,90);
    }

    //** -------------------------------------------------------------------
    /** Vyžádá ověřené krajní časy aktivního druhu médií bez omezení mapou.
     * Nastaví meze posuvníků a kalendář. Staré odpovědi zahodí. Vrací Promise<void>.
     */
    async function readPeriod(bPreserve) {
        const oAbort=new AbortController();
        oPeriodRequest=oAbort;
        const sFrom=hFrom.value,sTo=hTo.value;
        hDatesNote.textContent=fnTr('Loading…');
        for(const hControl of [...aHandles,hFrom,hTo,hSingle]) hControl.disabled=true;
        try {
            const oRange=await fnApi('/api/photos/period?kind='+hKind.value,{signal:oAbort.signal});
            if(bClosed||oAbort.signal.aborted) return;
            if(!Number.isFinite(oRange.from)||!Number.isFinite(oRange.to)) {
                hDatesNote.textContent=fnTr('No results.');
                return;
            }
            nFirst=dayNumber(new Date(oRange.from*1000));
            nLast=dayNumber(new Date(oRange.to*1000));
            const sMin=dayText(nFirst)+'T00:00',sMax=dayText(nLast)+'T23:59';
            for(const hHandle of aHandles) {
                hHandle.min=String(nFirst);
                hHandle.max=String(nLast);
                hHandle.disabled=nFirst===nLast;
            }
            for(const hField of [hFrom,hTo]) {
                hField.min=sMin;
                hField.max=sMax;
                hField.disabled=false;
            }
            hSingle.disabled=false;
            const bKeep=bPreserve&&sFrom>=sMin&&sTo<=sMax&&sFrom<=sTo;
            if(!bKeep) hSingle.checked=false;
            hFrom.value=bKeep?sFrom:sMin;
            hTo.value=bKeep?sTo:sMax;
            updateDates();
            render();
        } catch(oError) {
            if(!oAbort.signal.aborted) hDatesNote.textContent=fnTr('Media request failed');
        }
    }


    const hKind=element('select');
    hKind.setAttribute('aria-label',fnTr('Media type'));
    for(const [sValue,sKey] of Object.entries({all:'Photos and videos',photo:'Photos',video:'Videos'})) {
        const hOption=element('option',fnTr(sKey));
        hOption.value=sValue;
        hKind.append(hOption);
    }
    hKind.onchange=()=>{refresh(false,true);saveView();};
    hHost.append(hMode,hKind,hPeriod,hRefresh,hNote);

    //** -------------------------------------------------------------------
    /** Z cesty ověřené serverem vytvoří lokální URL DAV. Zakáže průchod mezi adresáři. */
    function mediaUrl(sPath) {
        const aParts=String(sPath||'').split('/');
        if(!oOptions.sUid||aParts.some(sPart=>!sPart||sPart==='.'||sPart==='..')) return '';
        const sBase=OC.linkToRemote?.('dav')||((OC.webroot||'')+'/remote.php/dav');
        return (sBase.endsWith('/')?sBase.slice(0,-1):sBase)+'/files/'+[oOptions.sUid,...aParts].map(encodeURIComponent).join('/');
    }

    //** -------------------------------------------------------------------
    /** Z bodů skupiny otevře galerii na titulním médiu a načte větší náhled. Nic nevrací. */
    function gallery(aGroup,oCover) {
        const hBox=element('div'),hImage=element('img'),hLink=element('a'),hCaption=element('p');
        const hBack=element('button','‹'),hNext=element('button','›');
        hBox.className='hc-navigation-photo-view';
        hLink.target='_blank';
        hLink.rel='noopener noreferrer';
        hBack.setAttribute('aria-label',fnTr('Previous'));
        hNext.setAttribute('aria-label',fnTr('Next'));
        const hVideo=element('video'),hHint=element('p',fnTr('Open in Files'));
        hVideo.controls=true;
        hVideo.playsInline=true;
        hVideo.preload='metadata';
        hVideo.autoplay=false;
        hBox.append(hImage,hVideo,hHint,hCaption,hBack,hLink,hNext);

        //** -------------------------------------------------------------------
        /** Zastaví případný stream, odstraní zdroj a uvolní přehrávač. Bez vstupu a výstupu. */
        function stopVideo() {
            if(!hVideo.hasAttribute('src')) return;
            hVideo.pause();
            hVideo.removeAttribute('src');
            hVideo.load();
        }
        hVideo.onerror=()=>{if(!hVideo.hidden)hHint.hidden=false;};
        hImage.onerror=()=>{if(!hImage.hidden)hHint.hidden=false;};
        let nIndex=aGroup.indexOf(oCover);

        //** -------------------------------------------------------------------
        /** Posune náhled o počet snímků a aktualizuje odkaz na originál v Souborech. */
        function show(nStep) {
            nIndex=(nIndex+nStep+aGroup.length)%aGroup.length;
            const oPoint=aGroup[nIndex];
            stopVideo();
            hHint.hidden=true;
            const bVideo=oPoint.kind==='video';
            hImage.hidden=bVideo;
            hVideo.hidden=!bVideo;
            hLink.textContent=oPoint.name;
            const sPreview=OC.generateUrl('/core/preview')+'?fileId='+oPoint.id+'&x=1200&y=900&a=true';
            if(bVideo) {
                hImage.removeAttribute('src');
                hVideo.poster=sPreview;
                const sUrl=mediaUrl(oPoint.path);
                if(sUrl)hVideo.src=sUrl;
                else hHint.hidden=false;
            } else {
                hImage.alt=oPoint.name;
                hImage.src=sPreview;
            }
            hLink.href=OC.generateUrl('/f/'+oPoint.id);
            hCaption.textContent=(nIndex+1)+' / '+aGroup.length+(oPoint.time?' · '+new Date(oPoint.time*1000).toLocaleString():'');
            hBack.hidden=hNext.hidden=aGroup.length===1;
        }
        hBack.onclick=()=>show(-1);
        hNext.onclick=()=>show(1);
        show(0);
        fnDialog(fnTr('Photos and videos'),hBox);
        const oObserver=new MutationObserver(()=>{
            if(!hBox.isConnected){stopVideo();oObserver.disconnect();}
        });
        oObserver.observe(document.body,{childList:true,subtree:true});
    }

    const hWorkspace=hMap.parentElement;
    const hPane=element('section'),hBar=element('div'),hTotal=element('strong');
    const hStrip=element('div'),hClose=element('button','×'),hEar=element('button','📷');
    const oThumbObserver=new IntersectionObserver(aEntries=>{
        for(const oEntry of aEntries) {
            if(!oEntry.isIntersecting||!hStrip.contains(oEntry.target)) continue;
            oThumbObserver.unobserve(oEntry.target);
            oEntry.target.src=oEntry.target.dataset.preview;
        }
    },{root:hStrip,rootMargin:'160px'});
    const hNextPage=element('button',fnTr('Next')+' ↓');
    const hModule=hHost.closest('details');
    const oDates=new Intl.DateTimeFormat(document.documentElement.lang||undefined,{dateStyle:'long'});
    let aOrdered=[],nShown=0,nStripTimer=0,sLastDay='',bFirstOpen=true;
    hPane.className='hc-navigation-media-pane';
    hPane.id='hc-navigation-media-pane';
    hPane.setAttribute('aria-label',fnTr('Photos and videos'));
    hBar.className='hc-navigation-media-bar';
    hStrip.className='hc-navigation-media-grid';
    hEar.className='hc-navigation-media-ear';
    hEar.title=fnTr('Photos and videos');
    hEar.setAttribute('aria-label',hEar.title);
    hEar.setAttribute('aria-controls',hPane.id);
    hClose.title=fnTr('Close');
    hClose.setAttribute('aria-label',hClose.title);
    hNextPage.className='hc-navigation-media-next';
    hBar.append(hTotal,hClose);
    hPane.append(hBar,hStrip);
    hPane.hidden=hEar.hidden=true;
    hMap.after(hPane,hEar);

    //** -------------------------------------------------------------------
    /** Z bodu vytvoří dlaždici s názvem a malým náhledem. Kliknutí otevře aktuální výběr. */
    function mediaTile(oPoint) {
        const hTile=element('button'),hThumb=element('img');
        hTile.className='hc-navigation-media-tile';
        hTile.title=oPoint.name;
        hThumb.alt='';
        hThumb.loading='lazy';
        hThumb.decoding='async';
        hThumb.fetchPriority='low';
        hThumb.onerror=()=>hThumb.replaceWith(element('span','📷'));
        hThumb.dataset.preview=OC.generateUrl('/core/preview')+'?fileId='+encodeURIComponent(oPoint.id)+'&x=384&y=288&a=false';
        oThumbObserver.observe(hThumb);
        hTile.append(hThumb,element('span',(oPoint.kind==='video'?'▶ ':'')+oPoint.name));
        hTile.onclick=()=>gallery(aOrdered,oPoint);
        return hTile;
    }

    //** -------------------------------------------------------------------
    /** Připojí nejvýše 36 dalších snímků z aktuálního výběru a záhlaví místních dnů. Nic nevrací. */
    function appendBatch(oExisting=null) {
        const hFragment=document.createDocumentFragment();
        const nEnd=Math.min(aOrdered.length,nShown+36);
        for(;nShown<nEnd;nShown++) {
            const oPoint=aOrdered[nShown];
            const sDay=oPoint.time?oDates.format(oPoint.time*1000):'—';
            if(sDay!==sLastDay) {
                hFragment.append(element('h3',sDay));
                sLastDay=sDay;
            }
            const hTile=oExisting?.get(oPoint)||mediaTile(oPoint);
            hTile.mediaPoint=oPoint;
            hFragment.append(hTile);
        }
        hStrip.insertBefore(hFragment,hNextPage);
        hNextPage.hidden=nShown===aOrdered.length;
    }

    //** -------------------------------------------------------------------
    /** Bez vstupu vyprázdní seznam, zruší čekající aktualizaci a uvolní odkazy na média. */
    function clearStrip() {
        clearTimeout(nStripTimer);
        aOrdered=[];
        nShown=0;
        sLastDay='';
        oThumbObserver.disconnect();
        hStrip.replaceChildren();
        hTotal.textContent='';
    }

    //** -------------------------------------------------------------------
    /** Seřadí viditelná média od nejnovějších a obnoví panel až po ustálení mapy.
     * Při shodném výběru zachová posun i načtené náhledy. Nic nevrací.
     */
    function syncStrip() {
        if(bClosed||hPane.hidden) return;
        hTotal.textContent=hNote.textContent||fnTr('Photos and videos');
        const aCurrent=aPoints.filter(insideMap).sort((oLeft,oRight)=>
            (oRight.time||0)-(oLeft.time||0)||oRight.id-oLeft.id);
        if(!aCurrent.length) {
            clearStrip();
            hTotal.textContent=hNote.textContent||fnTr('Photos and videos');
            hStrip.append(element('p',bPending?fnTr('Loading…'):oCoverage?fnTr('No results.'):hNote.textContent));
            return;
        }
        if(aOrdered.length===aCurrent.length&&aCurrent.every((oItem,nIndex)=>oItem===aOrdered[nIndex])) return;
        const oExisting=new Map();
        for(const hTile of hStrip.querySelectorAll('.hc-navigation-media-tile')) oExisting.set(hTile.mediaPoint,hTile);
        const nOffset=hStrip.scrollTop;
        const nKeep=aOrdered.length&&aOrdered[0]===aCurrent[0]?nShown:0;
        clearStrip();
        hTotal.textContent=hNote.textContent;
        aOrdered=aCurrent;
        hStrip.append(hNextPage);
        do {appendBatch(oExisting);} while(nShown<Math.min(nKeep,aOrdered.length));
        for(const hImage of hStrip.querySelectorAll('img:not([src])')) oThumbObserver.observe(hImage);
        hStrip.scrollTop=nKeep?nOffset:0;
    }

    //** -------------------------------------------------------------------
    /** Podle příznaku zobrazí panel, ouško nebo pouze mapu. Obnoví rozměry a obsah mapy. */
    function setPane(bShow) {
        const bEnabled=hMode.value!=='off';
        hPane.hidden=!bEnabled||!bShow;
        hEar.hidden=!bEnabled||bShow;
        hWorkspace.classList.toggle('hc-navigation-media-open',!hPane.hidden);
        if(hPane.hidden) clearStrip();
        else syncStrip();
        oOptions.fnResize?.();
    }

    //** -------------------------------------------------------------------
    /** Při prvním otevření sekce aktivuje všechna média. Další otevření respektuje ruční skrytí. */
    function openModule() {
        if(!hModule.open) return;
        if(bFirstOpen&&hMode.value==='off') {
            hMode.value='all';
            refresh();
            setPane(true);
            saveView();
        }
        bFirstOpen=false;
    }

    hModule?.addEventListener('toggle',openModule);
    hClose.onclick=()=>{setPane(false);saveView();hEar.focus();};
    hEar.onclick=()=>{setPane(true);saveView();hClose.focus();};
    hNextPage.onclick=()=>appendBatch();
    const oMore=new IntersectionObserver(aEntries=>{
        if(aEntries.some(oEntry=>oEntry.isIntersecting)&&!hPane.hidden&&!hNextPage.hidden) appendBatch();
    },{root:hStrip,rootMargin:'240px'});
    oMore.observe(hNextPage);
    const oSize=new ResizeObserver(()=>{
        if(bClosed) return;
        hWorkspace.classList.toggle('hc-navigation-media-narrow',hWorkspace.clientWidth<=720);
        oOptions.fnResize?.();
    });
    oSize.observe(hMap);
    oSize.observe(hWorkspace);

    const oMarkers=new Map();
    const nSpacing=54;
    const aSnapshots=[];

    //** -------------------------------------------------------------------
    /** Uloží režim, filtr a zobrazení galerie pro tento účet v prohlížeči.
     * Při nedostupném úložišti zůstane funkční aktuální zobrazení. Nic nevrací.
     */
    function saveView() {
        if(!sViewKey) return;
        try {
            localStorage.setItem(sViewKey,JSON.stringify({
                mode:hMode.value,kind:hKind.value,from:hFrom.value,to:hTo.value,
                single:hSingle.checked,pane:!hPane.hidden
            }));
        } catch { /* Soukromé okno může úložiště zakázat. */ }
    }

    //** -------------------------------------------------------------------
    /** Načte uložené ovládací prvky a podle předvolby aktivuje vrstvu nebo ponechá mapu skrytou.
     * Nic nezapisuje a při chybných datech zachová původní hodnoty.
     */
    function restoreView() {
        if(!sViewKey) return;
        try {
            const oSaved=JSON.parse(localStorage.getItem(sViewKey)||'null');
            if(!oSaved||!['off','all','range','ride'].includes(oSaved.mode)) return;
            if(['all','photo','video'].includes(oSaved.kind)) hKind.value=oSaved.kind;
            if(typeof oSaved.from==='string') hFrom.value=oSaved.from;
            if(typeof oSaved.to==='string') hTo.value=oSaved.to;
            hSingle.checked=oSaved.single===true;
            if(sStartup==='hidden') return;
            bFirstOpen=false;
            hMode.value=oSaved.mode;
            refresh(false,true);
            setPane(oSaved.pane===true);
        } catch { /* Poškozený záznam neblokuje mapu. */ }
    }

    //** -------------------------------------------------------------------
    /** Z hodnoty potvrzené v nastavení aktualizuje předvolbu příštího otevření. Mapu nemění. */
    function setStartup(sValue) {
        sStartup=sValue==='hidden'?'hidden':'last';
    }

    //** -------------------------------------------------------------------
    /** Pro úplnou odpověď uloží výřez a časové meze na minutu do paměti aktuální vrstvy.
     * Ponechá nejvýše tři výřezy. Částečné odpovědi se neukládají. Nic nevrací.
     */
    function remember(oFilter,aItems) {
        aSnapshots.unshift({oFilter,aItems,nUntil:nExpires});
        aSnapshots.length=Math.min(3,aSnapshots.length);
    }

    //** -------------------------------------------------------------------
    /** Pro oblast a filtr vyhledá úplný nadřazený výsledek. Při shodě překreslí filtrované
     * body bez dalšího volání API a vrátí true. Platnost původní odpovědi neprodlužuje.
     */
    function reuse(oView,oFilter) {
        for(const {oFilter:oStored,aItems,nUntil} of aSnapshots) {
            if(nUntil<=performance.now()||oStored.from>oFilter.from||oStored.to<oFilter.to) continue;
            if(oStored.kind!=='all'&&oStored.kind!==oFilter.kind) continue;
            if(oStored.south>oView.south||oStored.north<oView.north||
                oStored.west>oView.west||oStored.east<oView.east) continue;
            aPoints=aItems.filter(oPoint=>(oFilter.kind==='all'||oPoint.kind===oFilter.kind)
                &&(oPoint.time||0)>=oFilter.from&&(oPoint.time||0)<=oFilter.to);
            nExpires=nUntil;
            oCoverage=oStored;
            draw();
            showCount(false);
            return true;
        }
        return false;
    }

    const nPageLimit=50;

    //** -------------------------------------------------------------------
    /** Z bodů aktuálního výřezu vrátí skupiny ukotvené na skutečných GPS pozicích.
     * Porovnává i sousední buňky, aby se čtverce na hranici nepřekrývaly. DOM nemění.
     */
    function visibleGroups() {
        nVisible=0;
        const oCells=new Map();
        const nWidth=hMap.clientWidth,nHeight=hMap.clientHeight;
        for(const oPoint of aPoints) {
            const {x:nX,y:nY}=fnProject(oPoint);
            if(!Number.isFinite(nX)||!Number.isFinite(nY)||nX<0||nY<0||nX>nWidth||nY>nHeight) continue;
            nVisible++;
            const nCol=Math.floor(nX/nSpacing),nRow=Math.floor(nY/nSpacing);
            let oNearest=null,nDistance=nSpacing;
            for(let nI=nCol-1;nI<=nCol+1;nI++) {
                for(let nJ=nRow-1;nJ<=nRow+1;nJ++) {
                    const oCell=oCells.get(nI+'/'+nJ);
                    if(!oCell) continue;
                    const nDelta=Math.max(Math.abs(nX-oCell.nX),Math.abs(nY-oCell.nY));
                    if(nDelta<nDistance) {
                        oNearest=oCell;
                        nDistance=nDelta;
                    }
                }
            }
            if(!oNearest) {
                oNearest={nX,nY,nSumX:0,nSumY:0,aGroup:[],bVideo:false};
                oCells.set(nCol+'/'+nRow,oNearest);
            }
            oNearest.nSumX+=nX;
            oNearest.nSumY+=nY;
            oNearest.aGroup.push(oPoint);
            if(oPoint.kind==='video') oNearest.bVideo=true;
        }
        return oCells.values();
    }

    //** -------------------------------------------------------------------
    /** Ze souboru skupiny vytvoří tlačítko s malým náhledem Nextcloudu.
     * Při nedostupném náhledu ponechá symbol a funkční vstup do galerie.
     */
    function createMarker(oCover) {
        const hButton=element('button'),hImage=element('img');
        const hCount=element('span'),hVideo=element('span','▶');
        const hFallback=element('span',oCover.kind==='video'?'🎬':'📷');
        hCount.className='hc-navigation-photo-count';
        hVideo.className='hc-navigation-photo-play';
        hImage.alt='';
        hImage.draggable=false;
        hImage.decoding='async';
        hImage.fetchPriority='low';
        hImage.onerror=()=>hImage.remove();
        hImage.onload=()=>hFallback.remove();
        hImage.src=OC.generateUrl('/core/preview')+'?fileId='+encodeURIComponent(oCover.id)+'&x=96&y=96&a=false';
        hButton.append(hFallback,hImage,hCount,hVideo);
        hLayer.append(hButton);
        return {hButton,hCount,hVideo};
    }

    //** -------------------------------------------------------------------
    /** Přepočítá polohy a počty podle aktuální projekce. Zachová načtené obrázky.
     * Při pohybu bez nových dat pouze přesouvá známé značky. Nic nevrací.
     */
    function draw(bAllowNew=true) {
        clearTimeout(nStripTimer);
        if(!hPane.hidden) nStripTimer=setTimeout(syncStrip,140);
        const oVisible=new Set();
        for(const {nX,nY,nSumX,nSumY,aGroup,bVideo} of visibleGroups()) {
            const oCover=aGroup.find(oItem=>oItem.kind!=='video')||aGroup[0];
            const nId=oCover.id;
            if(!oMarkers.has(nId)) {
                if(!bAllowNew) continue;
                oMarkers.set(nId,createMarker(oCover));
            }
            oVisible.add(nId);
            const {hButton,hCount,hVideo}=oMarkers.get(nId);
            hButton.style.left=nX+'px';
            hButton.style.top=nY+'px';
            hCount.hidden=aGroup.length===1;
            hCount.textContent=String(aGroup.length);
            hVideo.hidden=!bVideo;
            hButton.title=aGroup.length===1?oCover.name:fnTr('Photos and videos')+' · '+aGroup.length;
            hButton.setAttribute('aria-label',hButton.title);
            hButton.onclick=oEvent=>{
                oEvent.stopPropagation();
                if(aGroup.length>1&&oOptions.fnZoom?.()<12) {
                    const nStep=hMap.clientWidth>=768?2:1;
                    if(oOptions.fnFocus?.(nSumX/aGroup.length,nSumY/aGroup.length,nStep)) return;
                }
                gallery(aGroup,oCover);
            };
        }
        for(const [nId,oMarker] of oMarkers) {
            if(oVisible.has(nId)) continue;
            oMarker.hButton.remove();
            oMarkers.delete(nId);
        }
    }

    let oCoverage=null,nExpires=0,sSelection='',bPending=false;
    let nVisible=0;

    //** -------------------------------------------------------------------
    /** Z hranic výřezu vrátí oblast rozšířenou o čtvrtinu na každou stranu.
     * Při překročení limitu se místo rezervy použije jen viditelná oblast.
     */
    function paddedBounds(oView) {
        const {north,south,east,west}=oView;
        const nX=(east-west)/4,nY=(north-south)/4;
        if(!(nX>0&&nY>0)||east-west>=360) return oView;
        return {south:Math.max(-90,south-nY),north:Math.min(90,north+nY),west:west-nX,east:east+nX};
    }

    //** -------------------------------------------------------------------
    /** Pro výřez vrací, zda jej pokryje běžící dotaz nebo čerstvá úplná odpověď. Nic nemění. */
    function covered(oView) {
        return oCoverage&&(bPending||performance.now()<nExpires)
            &&oView.south>=oCoverage.south&&oView.north<=oCoverage.north
            &&oView.west>=oCoverage.west&&oView.east<=oCoverage.east;
    }

    //** -------------------------------------------------------------------
    /** Podle příznaku další stránky zobrazí počet viditelných médií a stav načítání. Nic nevrací. */
    function showCount(bMore) {
        const sStatus=bPending?fnTr('Loading…'):fnTr('Zoom in');
        hNote.textContent=fnTr('Photos and videos')+' · '+nVisible+(bMore?' · '+sStatus:'');
    }

    //** -------------------------------------------------------------------
    /** Z bodu vrátí příznak viditelnosti v aktuální projekci. Beze změny dat. */
    function insideMap(oPoint) {
        const {x:nX,y:nY}=fnProject(oPoint);
        return nX>=0&&nX<=hMap.clientWidth&&nY>=0&&nY<=hMap.clientHeight;
    }

    //** -------------------------------------------------------------------
    /** Pro filtr výřezu postupně načte stránky bodů a obnoví značky i stav vrstvy.
     * Po zaplnění rezervy pokračuje od posledního ID jen pro viditelný výřez.
     * Přerušení přes oAbort ukončí práci bez přepsání novějšího výřezu. Vrací Promise<void>.
     */
    async function load(oFilter,oAbort,bPadded,aResult=[],nAfter=0) {
        let nLastDraw=0;
        const nLimit=5000;
        try {
            for(let nPage=1;nPage<=nPageLimit;nPage++) {
                const sParams=new URLSearchParams({...oFilter,after:nAfter,limit:Math.min(nAfter?250:100,nLimit-aResult.length)});
                const oPage=await fnApi('/api/photos/points?'+sParams,{signal:oAbort.signal});
                if(bClosed||oAbort.signal.aborted) return;
                const nRoom=nLimit-aResult.length;
                aResult.push(...oPage.items.slice(0,nRoom));
                nAfter=oPage.next;
                const bMore=Boolean(nAfter)||oPage.items.length>nRoom;
                const bDone=!nAfter||nPage===nPageLimit||aResult.length===nLimit;
                if(bDone&&nAfter&&bPadded) {
                    oCoverage=fnBounds();
                    const aVisible=aResult.filter(insideMap);
                    if(aVisible.length<nLimit) {
                        return load({...oFilter,...oCoverage},oAbort,false,aVisible,nAfter);
                    }
                }
                if(bDone) {
                    bPending=false;
                    nExpires=bMore?0:performance.now()+60000;
                    if(!bMore) remember(oFilter,aResult);
                }
                if(bDone||nPage===1||performance.now()-nLastDraw>=400) {
                    aPoints=aResult.slice();
                    draw();
                    nLastDraw=performance.now();
                    showCount(bMore);
                }
                if(bDone) break;
            }
        } catch(oError) {
            if(!oAbort.signal.aborted) {oCoverage=null;bPending=false;sLast='';aPoints=[];draw();hNote.textContent=fnTr('Media request failed');}
        }
    }

    //** -------------------------------------------------------------------
    /** Z aktuálního režimu, času a mapy naplánuje dotaz pouze po změně. Nic nevrací. */
    function render() {
        if(bClosed) return;
        const sMode=hMode.value;
        const aRange=sMode==='ride'?fnRide():sMode==='range'?[Date.parse(hFrom.value),Date.parse(hTo.value)+59000]:[-62135596800000,253402300799000];
        const bValid=(sMode!=='range'||(!hFrom.disabled&&hFrom.validity.valid&&hTo.validity.valid&&hFrom.value<=hTo.value))&&aRange&&aRange.every(Number.isFinite)&&aRange[0]<=aRange[1];
        const oFilter=bValid&&sMode!=='off'?{kind:hKind.value,from:Math.floor(aRange[0]/1000),to:Math.ceil(aRange[1]/1000)}:null;
        const oView=oFilter?fnBounds():null;
        const sFilter=JSON.stringify(oFilter)+sMode;
        const sKey=sFilter+JSON.stringify(oView);
        const nHeading=oOptions.fnHeading?.()??0;
        const bTurned=nLastHeading!==nHeading;
        nLastHeading=nHeading;
        if(sLast===sKey) {
            if(bTurned&&oView) {draw();showCount(bPending||!nExpires);}
            return;
        }
        sLast=sKey;
        if(sSelection!==sFilter) {
            sSelection=sFilter;
            oCoverage=null;
            aPoints=[];
        }
        if(oView&&covered(oView)) {
            draw();
            showCount(bPending);
            return;
        }
        clearTimeout(nTimer);
        oRequest?.abort();
        oCoverage=null;
        bPending=false;
        hNote.textContent='';
        if(!oFilter) {
            aPoints=[];draw();
            if(sMode!=='off') hNote.textContent=fnTr(sMode==='ride'?'Select a timed ride':'Date range');
            return;
        }
        if(reuse(oView,oFilter)) return;
        draw(false);
        oRequest=new AbortController();
        oCoverage=paddedBounds(oView);
        bPending=true;
        showCount(true);
        const oQuery={...oFilter,...oCoverage};
        const bPadded=oCoverage!==oView;
        nTimer=setTimeout(()=>void load(oQuery,oRequest,bPadded),250);
    }

    //** -------------------------------------------------------------------
    /** Podle příznaků zruší staré dotazy, případně zahodí cache a ponechá zvolený interval.
     * Aktualizuje vrstvu a při časovém filtru vyžádá meze archivu. Nic nevrací.
     */
    function refresh(bForce=false,bKeep=false) {
        clearTimeout(nSeek);
        oPeriodRequest?.abort();
        if(bForce||hMode.value==='off') aSnapshots.length=0;
        if(hMode.value==='range') void readPeriod(bForce||bKeep);
        clearStrip();
        sLast='';oCoverage=null;aPoints=[];hPeriod.hidden=hMode.value!=='range';render();
    }

    //** -------------------------------------------------------------------
    /** Otevře průzkumník Nextcloudu. Výběr více cest vrátí až po potvrzení, bez zápisu na server. */
    function chooseFolders(hHost,aInitial,fnAccept) {
        const hDialog=element('dialog'),hTitle=element('h3',fnTr('Select folders'));
        const hBar=element('header'),hCrumbs=element('nav'),hGrid=element('section'),hList=element('div'),hSide=element('aside');
        const hBack=element('button','←'),hNext=element('button','→'),hUp=element('button','↑'),hReload=element('button','↻'),hFind=element('input');
        const hFooter=element('footer'),hChoose=element('button',fnTr('Select folders')),hCancel=element('button',fnTr('Cancel'));
        const hAdd=element('button','＋ '+fnTr('Add current folder')),hInfo=element('output');
        const oSet=new Set(aInitial),aHistory=[''];
        let nPos=0,nToken=0,aNames=[];
        hDialog.className='hc-media-browser';hDialog.setAttribute('aria-label',hTitle.textContent);
        hFind.type='search';hFind.placeholder=fnTr('Search folders');hFind.setAttribute('aria-label',hFind.placeholder);
        for(const [hControl,sTitle] of [[hBack,'Previous'],[hNext,'Next'],[hUp,'Move up'],[hReload,'Refresh status']]){
            hControl.title=fnTr(sTitle);hControl.setAttribute('aria-label',hControl.title);
        }
        hBar.append(hBack,hNext,hUp,hCrumbs,hReload,hFind);
        hGrid.append(hSide,hList);hChoose.className='primary';
        hFooter.append(hAdd,hCancel,hChoose);hDialog.append(hTitle,hBar,hGrid,hInfo,hFooter);
        hHost.append(hDialog);

        //** -------------------------------------------------------------------
        /** Z relativního jména vrátí úplnou cestu v účtu. */
        function full(sName){return [aHistory[nPos],sName].filter(Boolean).join('/');}

        //** -------------------------------------------------------------------
        /** Změní pracovní výběr, potomky již vybrané složky nezahrnuje dvakrát. */
        function toggle(sPath) {
            if(oSet.has(sPath))oSet.delete(sPath);
            else {
                if([...oSet].some(sOther=>sPath.startsWith(sOther+'/')))return;
                for(const sOther of oSet)if(sOther.startsWith(sPath+'/'))oSet.delete(sOther);
                oSet.add(sPath);
            }
            renderList();
        }

        //** -------------------------------------------------------------------
        /** Vykreslí filtrované položky a vybrané cesty bez dalšího požadavku. */
        function renderList(){
            const sFilter=hFind.value.toLocaleLowerCase();
            hSide.replaceChildren(element('strong',fnTr('Selected folders')+' · '+oSet.size));
            for(const sPath of oSet){
                const hRow=element('div'),hGo=element('button','/'+sPath),hRemove=element('button','×');
                hRemove.title=fnTr('Disconnect folder');hGo.onclick=()=>void go(sPath);hRemove.onclick=()=>toggle(sPath);
                hRow.append(hGo,hRemove);hSide.append(hRow);
            }
            const nScroll=hList.scrollTop;
            hList.replaceChildren();
            for(const sName of aNames){
                if(!sName.toLocaleLowerCase().includes(sFilter))continue;
                const sPath=full(sName),hRow=element('div'),hCheck=element('input'),hOpen=element('button','📁  '+sName);
                hCheck.type='checkbox';hCheck.setAttribute('aria-label',sName);
                hCheck.disabled=[...oSet].some(sOther=>sPath.startsWith(sOther+'/'));
                hCheck.checked=hCheck.disabled||oSet.has(sPath);
                hCheck.onchange=()=>toggle(sPath);hOpen.onclick=()=>void go(sPath);
                hRow.append(hCheck,hOpen);hList.append(hRow);
            }
            if(!hList.childElementCount)hList.append(element('p',fnTr('No subfolders')));
            hList.scrollTop=nScroll;
            hChoose.disabled=oSet.size>32;
            hInfo.textContent=oSet.size>32?fnTr('Maximum 32 folders'):'';
            hAdd.disabled=!aHistory[nPos]||[...oSet].some(sOther=>aHistory[nPos]===sOther||aHistory[nPos].startsWith(sOther+'/'));
        }

        //** -------------------------------------------------------------------
        /** Pro zadanou cestu načte čitelné adresáře a přepíše navigaci. Staré odpovědi zahodí. */
        async function go(sPath,bPush=true){
            if(bPush&&sPath!==aHistory[nPos]){aHistory.splice(++nPos);aHistory.push(sPath);}
            const nCurrent=++nToken;
            hBack.disabled=nPos===0;hNext.disabled=nPos===aHistory.length-1;hUp.disabled=!sPath;
            hFind.value='';hFind.disabled=hAdd.disabled=true;
            hCrumbs.replaceChildren();
            let sPrefix='';
            for(const sPart of ['',...sPath.split('/').filter(Boolean)]){
                sPrefix=[sPrefix,sPart].filter(Boolean).join('/');
                const sDest=sPrefix,hPart=element('button',sPart||'Nextcloud');
                hPart.onclick=()=>void go(sDest);
                if(sPart)hCrumbs.append(element('span','›'));
                hCrumbs.append(hPart);
            }
            hCrumbs.scrollLeft=hCrumbs.scrollWidth;
            aNames=[];hList.replaceChildren(element('p',fnTr('Loading…')));
            try {
                const oData=await fnApi('/api/photos/folders?'+new URLSearchParams({path:sPath}));
                if(nCurrent!==nToken||!hDialog.open)return;
                aNames=oData.folders;hFind.disabled=false;renderList();hList.scrollTop=0;
            } catch(oError){if(nCurrent===nToken)hList.replaceChildren(element('p',fnTr('Media request failed')));}
        }
        hFind.oninput=renderList;
        hBack.onclick=()=>void go(aHistory[--nPos],false);hNext.onclick=()=>void go(aHistory[++nPos],false);
        hUp.onclick=()=>void go(aHistory[nPos].split('/').slice(0,-1).join('/'));
        hReload.onclick=()=>void go(aHistory[nPos],false);
        hAdd.onclick=()=>toggle(aHistory[nPos]);
        hCancel.onclick=()=>hDialog.close();
        hChoose.onclick=()=>{fnAccept([...oSet]);hDialog.close();};
        hDialog.onclose=()=>{nToken++;hDialog.remove();};
        hDialog.showModal();renderList();void go('',false);
    }

    //** -------------------------------------------------------------------
    /** Bez vstupu vrátí kartu zdrojů a průběhu. Stav načítá pouze po dobu zobrazení. */
    function settings() {
        const hSection=element('section'),hBody=element('div'),hSources=element('section'),hStats=element('section');
        const hStartup=element('select'),hStartupLabel=element('label',fnTr('Photos at startup'));
        hStartup.name='photoStartup';
        for(const [sValue,sLabel] of [['last','Restore last view'],['hidden','Start hidden']]) {
            const hOption=element('option',fnTr(sLabel));
            hOption.value=sValue;
            hStartup.append(hOption);
        }
        hStartup.value=sStartup;
        hStartupLabel.append(hStartup);
        const hPaths=element('div'),hPick=element('button','＋ '+fnTr('Select folders')),hLimit=element('small');
        const hStatus=element('div'),hOps=element('section'),hError=element('output'),hHistory=element('details');
        let aPaths=[],sSaved='',nSeq=0,bBusy=false,bReady=false;
        let oSummary=null,nSummaryAt=0;
        const sLocale=document.documentElement.lang||undefined;
        const oNumber=new Intl.NumberFormat(sLocale);
        const oPercent=new Intl.NumberFormat(sLocale,{style:'percent',maximumFractionDigits:2});
        hSection.className='hc-app-settings-group';hBody.className='hc-navigation-photo-config';
        hSection.append(element('h3',fnTr('Photos and videos')),hBody);
        hSources.append(element('h3',fnTr('Media folders')),hPaths,hPick,hLimit,hStartupLabel);
        hStats.append(element('h3',fnTr('Indexing progress')),hStatus);
        hOps.hidden=true;hBody.append(hSources,hStats,hOps,hError);
        hPick.disabled=true;

        //** -------------------------------------------------------------------
        /** Aktualizuje rozpracovaný výběr bez přepsání ostatních nastavení. */
        function paths(aNew){
            aPaths=aNew;hPaths.replaceChildren();
            for(const sPath of aPaths){
                const hRow=element('div'),hOpen=element('button','📁 /'+sPath),hRemove=element('button','×');
                hRow.className='hc-source-line';hOpen.onclick=()=>hPick.click();
                hRemove.title=fnTr('Disconnect folder');hRemove.setAttribute('aria-label',hRemove.title+' '+sPath);
                hRemove.onclick=()=>paths(aPaths.filter(sItem=>sItem!==sPath));
                hRow.append(hOpen,hRemove);hPaths.append(hRow);
            }
            hError.textContent=JSON.stringify(aPaths)===sSaved?'':fnTr('Save to apply changes');
        }
        hPick.onclick=()=>chooseFolders(hBody,aPaths,paths);

        //** -------------------------------------------------------------------
        /** Ze souhrnu zdrojů zobrazí fotografie, počet s GPS a jejich procentní podíl.
         * Během indexace označí výsledek jako průběžný. Nic nezapisuje.
         */
        function appendPhotoSummary(oInfo) {
            if(!oSummary||!oInfo.sources.length) return;
            const {total:nTotal,gps:nGps,partial:bPartial}=oSummary;
            const hSummary=element('article');
            hSummary.className='hc-navigation-photo-summary';
            const sPercent=nTotal>0?oPercent.format(nGps/nTotal):'—';
            hSummary.append(element('strong',fnTr('Photo summary')),
                element('span',fnTr('Total photos')+' · '+oNumber.format(nTotal)),
                element('span',fnTr('Photos with GPS')+' · '+oNumber.format(nGps)+' ('+sPercent+')'));
            if(bPartial||oInfo.scanning) hSummary.append(element('small',fnTr('Partial results')));
            hStatus.append(hSummary);
        }

        //** -------------------------------------------------------------------
        /** Z odpovědi serveru vykreslí postup každého průchodu, stav fronty a poslední aktivitu. */
        function progress(oInfo){
            const sMode=fnTr({run:'Running',pause:'Paused',off:'Stopped'}[oInfo.mode]);
            hStatus.replaceChildren(element('strong',sMode+(!oInfo.exif?' · PHP EXIF ×':'')));
            for(const oRow of oInfo.sources){
                const hBlock=element('article'),hBar=element('progress');
                const sKey=oRow.done?'Completed':({1:'Scanning',2:'Folder unavailable',3:'Folder changed',5:'Waiting for next batch'}[oRow.state]||'Waiting for first batch');
                const nPercent=oRow.done?100:oRow.total?Math.min(99,Math.floor(100*oRow.seen/oRow.total)):0;
                hBar.max=100;hBar.value=nPercent;hBar.setAttribute('aria-label',oRow.path);
                const sState=oInfo.mode==='run'||oRow.done?fnTr(sKey):sMode;
                hBlock.append(element('strong','/'+oRow.path),element('span',sState+' · '+nPercent+' %'),hBar,
                    element('span',fnTr('Checked')+' '+oRow.seen+' / '+(oRow.total|| (oRow.done?'0':'…'))+' · GPS '+oRow.gps+' · '+fnTr('Errors')+' '+oRow.errors));
                if(oRow.last)hBlock.append(element('small',fnTr('Last activity')+' '+new Date(oRow.last*1000).toLocaleString()));
                if(!oRow.done&&oInfo.mode==='run'&&(oRow.last||oRow.since)&&Date.now()/1000-(oRow.last||oRow.since)>900)hBlock.append(element('small',fnTr('Check Nextcloud cron')));
                hStatus.append(hBlock);
            }
            if(!oInfo.sources.length)hStatus.append(element('p',fnTr('Select folders')));
            if(oInfo.admin)hStatus.append(element('small',fnTr('Queued changes')+' · '+oInfo.hc_nav_queue),
                element('p',fnTr('Last scheduled batch')+' · '+(oInfo.cron?new Date(oInfo.cron*1000).toLocaleString():'—')));
            appendPhotoSummary(oInfo);
        }

        //** -------------------------------------------------------------------
        /** Načte nebo uloží stav a vrátí úspěch. Automatické obnovení zachová výběr a historii. */
        async function update(sRoute='status',oData=null){
            if(bBusy)return false;
            const nCurrent=++nSeq;
            if(oData){bBusy=true;hBody.inert=true;hStatus.replaceChildren(element('strong',fnTr('Loading…')));}
            try {
                const bSummary=sRoute==='status'&&(!oSummary||Date.now()-nSummaryAt>=30000);
                const oInfo=await fnApi('/api/photos/'+sRoute+(bSummary?'?summary=1':''),oData?{method:'POST',body:JSON.stringify(oData)}:{});
                if(nCurrent!==nSeq)return false;
                if(oData) oSummary=null;
                if(oInfo.photoSummary) {
                    oSummary=oInfo.photoSummary;
                    nSummaryAt=Date.now();
                }
                if(!bReady||oData){
                    const aCurrent=oInfo.sources.map(oRow=>oRow.path);
                    sSaved=JSON.stringify(aCurrent);paths(aCurrent);
                    hLimit.textContent=oInfo.admin?'':fnTr('One change per hour');
                    hPick.disabled=false;
                    if(oInfo.admin){
                        hOps.hidden=false;
                        const hButtons=element('div');
                        for(const [sAction,sKey] of Object.entries(oActions)){
                            const hAction=element('button',fnTr(sKey));
                            hAction.onclick=async()=>{
                                if(['clear','rebuild'].includes(sAction)&&!window.confirm(fnTr(sKey)+'?'))return;
                                if(await hBody.commitFolder())await update('manage',{action:sAction});
                            };
                            hButtons.append(hAction);
                        }
                        hHistory.replaceChildren(element('summary',fnTr('History')));
                        for(const [nTime,sAction,sUid] of oInfo.history||[])hHistory.append(element('p',new Date(nTime*1000).toLocaleString()+' · '+fnTr(oActions[sAction])+' · '+sUid));
                        hOps.replaceChildren(hButtons,hHistory);
                    }
                    bReady=true;
                }
                progress(oInfo);
                if(oData)refresh(true);
                return true;
            } catch(oError){
                if(nCurrent===nSeq)hError.textContent=fnTr(oError.status===429?'One change per hour':'Media request failed');
                return false;
            } finally {if(oData){bBusy=false;hBody.inert=false;}}
        }

        //** -------------------------------------------------------------------
        /** Bez argumentů uloží změněné složky, vrátí úspěch pro společné tlačítko Uložit. */
        hBody.commitFolder=async()=>!bReady||sSaved===JSON.stringify(aPaths)||await update('configure',{folders:aPaths});

        //** -------------------------------------------------------------------
        /** Po dobu otevření karty obnoví průběh bez souběžných požadavků. */
        async function poll(){
            if(!hSection.isConnected||bClosed)return;
            if(!document.hidden&&hSection.getClientRects().length&&!bBusy)await update();
            if(hSection.isConnected&&!bClosed)setTimeout(poll,5000);
        }
        void update().then(()=>setTimeout(poll,5000));
        return hSection;
    }

    //** -------------------------------------------------------------------
    /** Při zavření zruší časovač, dotaz a mapové prvky. Bez návratové hodnoty. */
    function destroy() {
        bClosed=true;
        clearTimeout(nSeek);
        oPeriodRequest?.abort();
        aSnapshots.length=0;
        oThumbObserver.disconnect();
        oMore.disconnect();
        oSize.disconnect();
        hModule?.removeEventListener('toggle',openModule);
        clearStrip();
        hWorkspace.classList.remove('hc-navigation-media-open','hc-navigation-media-narrow');
        hPane.remove();
        hEar.remove();
        clearTimeout(nTimer);oRequest?.abort();oMarkers.clear();hLayer.remove();hHost.replaceChildren();
    }
    restoreView();
    return {render,settings,setStartup,destroy};
};
