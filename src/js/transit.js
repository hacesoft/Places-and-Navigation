/* 2026-12-26 / 1.9.14: skupiny zemí a celkový stav dopravních zdrojů účtu. */
/* 2026-12-26 / 1.9.13: stav přípravy dopravy, zprávy Overpassu a společná karta Česka. */
/* 2026-12-25 / 1.9.12: hlavní tlačítko Uložit používá stejný koncept dopravy jako karta. */
/* 2026-12-25 / 1.9.11: mapa se znovu podívá na výřez po zahájení přípravy dat. */
/* 2026-12-25 / 1.9.9: stav výřezu rozlišuje čerstvou chybu, uloženou chybu a starší data. */
/* 2026-12-25 / 1.9.8: příčina výpadku přímo na mapě a oddělená atribuce. */
/* 2026-12-24 / 1.9.7: volba kreslení linek, vyvážené zastávky a názvy nedostupných zdrojů. */
/* 2026-12-24 / 1.9.6: rozložení názvů zastávek a odlišení shodných barev linek. */
/* 2026-12-24 / 1.9.5: barvy podle linky a souběžné vedení společných úseků. */
/* 2026-12-24 / 1.9.4: připnuté popisky a stav výpadku doplňkových zdrojů. */
/* 2026-12-23 / 1.9.3: dílčí načítání vrstev, popisky linek a jednotné značky zastávek. */
/* 2026-12-23 / 1.9.1: volitelná vrstva veřejné dopravy a nastavení regionálních zdrojů.
 * Předpony a pole, b příznak, fn funkce, h DOM, n číslo, o objekt, s text.
 */
'use strict';

//** -------------------------------------------------------------------
/** Vytvoří vrstvu nad stávající mapou a panel předvoleb. Vrací obsluhu vrstvy. */
window.HcNavigationTransit=({hMap,fnApi,fnTr,fnEsc,fnBounds,fnZoom,fnProject,fnOpenStop,fnBindRegionBoundaries})=>{
    const aModes=['bus','train','tram','subway','trolleybus','light_rail','ferry'];
    const oColors={bus:'#236cb6',train:'#353e52',tram:'#ad1460',subway:'#c43e0d',trolleybus:'#008166',light_rail:'#704bb2',ferry:'#1c6481'};
    const sSingleRouteColor='#236cb6';
    const aRouteStyles=['colored','single','hidden'];
    const aLinePalette=['#bc2b36','#057c9b','#7041b4','#b96705','#21783c','#1541a0','#ae2672','#147963',
        '#9c4127','#6350a0','#126288','#4d680e','#824e23','#316b70','#932f50','#30569b'];
    const oModeNames={bus:fnTr('Bus'),train:fnTr('Train'),tram:fnTr('Tram'),subway:fnTr('Metro'),trolleybus:fnTr('Trolleybus'),light_rail:fnTr('Light rail'),ferry:fnTr('Ferry')};
    const hLayer=document.createElement('div'),hCanvas=document.createElement('canvas'),hStops=document.createElement('div');
    const hInfo=document.createElement('div'),hNotice=document.createElement('div');
    const hStatus=document.createElement('span'),hCredits=document.createElement('span');
    hLayer.className='hc-navigation-transit-layer';
    hStops.className='hc-navigation-transit-stops';
    hCanvas.setAttribute('aria-hidden','true');
    hInfo.className='hc-navigation-transit-info';
    hNotice.className='hc-navigation-transit-notice';
    hCredits.className='hc-navigation-transit-credit';
    hInfo.hidden=true;
    hStatus.setAttribute('role','status');
    const hProgress=document.createElement('ul');
    hProgress.className='hc-navigation-transit-progress';
    hProgress.setAttribute('role','status');
    hNotice.append(hProgress,hStatus);
    hInfo.append(hNotice,hCredits);
    for(const sEvent of ['pointerdown','wheel','dblclick']) hInfo.addEventListener(sEvent,oEvent=>oEvent.stopPropagation());
    hLayer.append(hCanvas,hStops);
    const hRouteTip=document.createElement('div');
    hRouteTip.className='hc-navigation-transit-route-tip';
    hRouteTip.hidden=true;
    hRouteTip.setAttribute('role','tooltip');
    const hRouteLabels=document.createElement('div'),hCloseTip=document.createElement('button');
    hRouteLabels.className='hc-navigation-transit-route-labels';
    hCloseTip.type='button';
    hCloseTip.className='hc-navigation-transit-route-close';
    hCloseTip.setAttribute('aria-label',fnTr('Close'));
    hCloseTip.textContent='×';
    hCloseTip.hidden=true;
    hRouteTip.append(hRouteLabels,hCloseTip);
    hCloseTip.onclick=()=>hideRouteTip(true);
    hMap.append(hLayer,hInfo,hRouteTip);
    const oHitContext=document.createElement('canvas').getContext('2d');
    oHitContext.lineWidth=14;
    oHitContext.lineCap=oHitContext.lineJoin='round';
    let aRoutePaths=[],nPointerFrame=0,bTipPinned=false;
    let oSettings=null,oSettingsRequest=null,oRequest=null,sRequested='',aFeatures=[],nTimer=null,bDestroyed=false;
    const oViewCache=new Map();
    const oMarkers=new Map();
    const hRetry=document.createElement('button');
    hRetry.type='button';
    hRetry.textContent=fnTr('Retry'); 
    hRetry.hidden=true;
    const hDetails=document.createElement('details'),hSummary=document.createElement('summary'),hIssues=document.createElement('ul');
    hDetails.hidden=true;
    hDetails.append(hSummary,hIssues);
    hDetails.addEventListener('toggle',draw);
    hNotice.append(hDetails,hRetry);
    hRetry.onclick=()=>{
        const oView=viewport();
        const oCached=oViewCache.get(oView.key);
        if(oCached) {
            clearTimeout(nTimer);
            oRequest?.abort();
            void fetchViewport(oView,oCached.results,true);
        } else {
            sRequested='';
            render();
        }
    };
    const oFilters=new Set(aModes);

    //** -------------------------------------------------------------------
    /** Prázdné pole z PHP převede na mapu regionů pro zápis klíčů pojmenovaných ID. */
    function normalizeSettings(oResult) {
        oResult.preferences.sources=Object.fromEntries(Object.entries(oResult.preferences.sources));
        return oResult;
    }

    //** -------------------------------------------------------------------
    /** Pro načítání konfigurace sdílí jeden požadavek mezi mapou a nastavením. */
    async function load() {
        if(oSettings) return oSettings;
        oSettingsRequest??=fnApi('/api/transit/settings').then(oResult=>oSettings=normalizeSettings(oResult)).finally(()=>oSettingsRequest=null);
        return oSettingsRequest;
    }

    //** -------------------------------------------------------------------
    /** Z předvoleb určí zaokrouhlený dotaz nebo stav, kdy data nemá smysl načítat. */
    function viewport() {
        const {south:nS,west:nW,north:nN,east:nE}=fnBounds();
        if(fnZoom()<13||nN-nS>0.26||nE-nW>0.41) return {message:fnTr('Public transport is not loaded at this zoom. Zoom in to see it.')};
        const aCurrent=sRequested.split(',').map(Number);
        let aBounds=aCurrent.length===4&&nS>=aCurrent[0]&&nW>=aCurrent[1]&&nN<=aCurrent[2]&&nE<=aCurrent[3]?aCurrent:[
            Math.max(-90,Math.floor((nS-0.006)*50)/50),Math.max(-180,Math.floor((nW-0.006)*50)/50),
            Math.min(90,Math.ceil((nN+0.006)*50)/50),Math.min(180,Math.ceil((nE+0.006)*50)/50),
        ];
        if(aBounds[2]-aBounds[0]>0.299||aBounds[3]-aBounds[1]>0.449) {
            aBounds=[Math.max(-90,Math.floor(nS*100)/100),Math.max(-180,Math.floor(nW*100)/100),
                Math.min(90,Math.ceil(nN*100)/100),Math.min(180,Math.ceil(nE*100)/100)];
        }
        const {catalog:aCatalog,preferences:oPreferences}=oSettings;
        const oParts=new Set(),aFeedSources=[];
        for(const oRegion of [...aCatalog,...oPreferences.custom]) {
            const oSource=oPreferences.sources[oRegion.id];
            const [nSouth,nWest,nNorth,nEast]=oRegion.bounds;
            if(nSouth<aBounds[2]&&nNorth>aBounds[0]&&nWest<aBounds[3]&&nEast>aBounds[1]) {
                if(oSource?.fileEnabled) {
                    oParts.add('feeds');
                    aFeedSources.push(oRegion.name);
                }
                if(oSource?.osm) oParts.add('osm');
            }
        }
        return oParts.size?{key:aBounds.map(nValue=>nValue.toFixed(2)).join(','),parts:['feeds','osm'].filter(sPart=>oParts.has(sPart)),feedSources:aFeedSources}
            :{message:fnTr('No enabled transport source in this area.')};
    }

    //** -------------------------------------------------------------------
    /** Zruší zastaralý výřez a vymaže jeho vrstvy i atribuci. */
    function reset() {
        clearTimeout(nTimer);
        oRequest?.abort();
        oRequest=null;
        sRequested='';
        hideRouteTip(true);
        aFeatures=[];
        hCredits.replaceChildren();
        hProgress.replaceChildren();
        hDetails.hidden=true;
        hDetails.open=false;
        hNotice.append(hRetry);
        hRetry.hidden=true;
    }

    //** -------------------------------------------------------------------
    /** Přeloží bezpečný kód serveru na konkrétní důvod bez interních detailů nebo URL. */
    function issueText(oIssue) {
        switch(oIssue.code) {
            case 'transit_local_policy': return fnTr('This custom URL is blocked by server settings. Download the file and import it here.');
            case 'transit_osm_http':
                return oIssue.status===504
                    ?fnTr('Overpass did not respond in time (HTTP 504).')
                    :fnTr('Overpass returned HTTP {status}.',{status:oIssue.status});
            case 'transit_osm_rate_limit': return fnTr('Overpass is temporarily limiting requests (HTTP 429).');
            case 'transit_osm_incomplete': return fnTr('Overpass did not finish processing this area.');
            case 'transit_client_timeout': return fnTr('The request for public transport data timed out.');
            case 'transit_http': return fnTr('Provider returned HTTP {status}. Check the download link or import the file.',{status:oIssue.status});
            case 'transit_size': return fnTr('The transport file exceeds the size limit.');
            case 'transit_invalid_feed': return fnTr('The file is not a supported GTFS ZIP or GeoJSON.');
            case 'transit_missing_file': return fnTr('The transport file was not found in Nextcloud Files.');
            case 'transit_key': return fnTr('The transport source is missing a valid API key.');
            case 'transit_downloading': return fnTr('The transport file is already being downloaded. Try again shortly.');
            case 'transit_limit': return fnTr('Only three additional sources can be loaded in one map view.');
            case 'transit_connection': return oIssue.source==='OpenStreetMap'
                ?fnTr('The server could not connect to Overpass.')
                :fnTr('The server could not connect to the transport provider.');
            default: return fnTr('The transport file could not be read.');
        }
    }

    //** -------------------------------------------------------------------
    /** Popíše aktuální fázi a připojí procento jen u fáze s měřitelným rozsahem. */
    function preparationText(oProgress) {
        const oStages={
            queued:()=>fnTr('Waiting for the Nextcloud background job'),
            download:()=>fnTr('Downloading transport data'),
            reading:()=>fnTr('Reading the transport file'),
            indexing:()=>fnTr('Preparing the local index'),
            stops:()=>fnTr('Processing stops'),
            routes:()=>fnTr('Processing routes'),
            publishing:()=>fnTr('Saving map tiles'),
        };
        if(oProgress.stage==='ready') return oProgress.source+' · '+fnTr('Ready');
        if(oProgress.stage==='failed') {
            const sReason=issueText({...oProgress.issue,source:oProgress.source});
            return oProgress.source+' · '+(oProgress.stale?fnTr('Showing saved public transport data. {reason}',{reason:sReason}):sReason);
        }
        const sStage=(oStages[oProgress.stage]||oStages.indexing)();
        const sPercent=Number.isInteger(oProgress.percent)?' · '+fnTr('{percent}%',{percent:oProgress.percent}):'';
        return oProgress.source+' · '+sStage+sPercent;
    }

    //** -------------------------------------------------------------------
    /** Zobrazí průběh, chyby a atribuci odděleně a ponechá použitelné vrstvy na mapě. */
    function showViewport(aResults,bPending) {
        const aLayers=aResults.flatMap(oResult=>oResult.layers);
        for(const hMarker of oMarkers.values()) hMarker.remove();
        oMarkers.clear();
        aFeatures=aLayers.flatMap(oLayer=>oLayer.features);
        hCredits.replaceChildren();
        const oCredits=new Set();
        for(const oLayer of aLayers) {
            if(!oLayer.credit||oCredits.has(oLayer.credit)) continue;
            oCredits.add(oLayer.credit);
            const hCredit=document.createElement(oLayer.url?'a':'span');
            hCredit.textContent=oLayer.stale?oLayer.credit+' · '+fnTr('Cached data'):oLayer.credit;
            if(oLayer.url) {
                hCredit.href=oLayer.url;
                hCredit.target='_blank';
                hCredit.rel='noopener noreferrer';
            }
            hCredits.append(hCredit);
        }
        const aProgress=aResults.flatMap(oResult=>oResult.progress||[]);
        const aProgressTexts=aProgress.map(preparationText);
        if(hProgress.children.length!==aProgressTexts.length
            || aProgressTexts.some((sText,nIndex)=>hProgress.children[nIndex].textContent!==sText)) {
            hProgress.replaceChildren(...aProgressTexts.map(sText=>{
                const hItem=document.createElement('li');
                hItem.textContent=sText;
                return hItem;
            }));
        }
        const aIssues=aResults.flatMap(oResult=>oResult.issues?.length
            ?oResult.issues:oResult.failed.map(sSource=>({source:sSource})));
        const bPartial=aFeatures.length>0&&aIssues.length>0;
        const bOnlyOverpass=aIssues.length>0&&aIssues.every(oIssue=>oIssue.source==='OpenStreetMap');
        hDetails.hidden=!bPartial;
        if(!bPartial) hDetails.open=false;
        const aReasons=aIssues.map(oIssue=>{
            const sSource=oIssue.source==='OpenStreetMap'?fnTr('OpenStreetMap transport (Overpass)'):oIssue.source;
            let sReason=oIssue.code?sSource+' · '+issueText(oIssue):fnTr('Transport source unavailable: {source}',{source:sSource});
            if(oIssue.cached) sReason=fnTr('Previous failure for this area: {reason}',{reason:sReason});
            return oIssue.stale?fnTr('Showing saved public transport data. {reason}',{reason:sReason}):sReason;
        });
        const aSources=[...new Set(aIssues.map(oIssue=>oIssue.source==='OpenStreetMap'?fnTr('OpenStreetMap transport (Overpass)'):oIssue.source))];
        hSummary.textContent=!bPartial?'':bOnlyOverpass?fnTr('Overpass transport details')
            :aReasons.length===1?aReasons[0]:fnTr('Unavailable transport sources: {sources}',{sources:aSources.join(', ')});
        hIssues.replaceChildren(...(bPartial&&(bOnlyOverpass||aReasons.length>1)?aReasons.map(sReason=>{
            const hItem=document.createElement('li');
            hItem.textContent=sReason;
            return hItem;
        }):[]));
        (bPartial?hDetails:hNotice).append(hRetry);
        hStatus.textContent=aFeatures.length?'' : aIssues.length?aReasons.join(' / ')
            :aProgress.length?'':bPending?fnTr('Loading public transport…'):fnTr('No transport features in this area.');
        hRetry.hidden=bPending||!aIssues.length;
        draw();
    }

    //** -------------------------------------------------------------------
    /** Během první přípravy se pravidelně dotáže na hotový index, jedině pro zobrazený výřez. */
    function checkPreparation(oView,aResults) {
        if(!aResults.some(oResult=>oResult.progress?.length)) return;
        nTimer=setTimeout(()=>{
            if(!bDestroyed&&oSettings?.preferences.visible&&sRequested===oView.key) {
                void fetchViewport(oView,aResults,false,true);
            }
        },18000);
    }

    //** -------------------------------------------------------------------
    /** Načte každý druh zdroje samostatně a ruší pouze výsledky opuštěného nebo příliš pomalého výřezu. */
    async function fetchViewport(oView,aPrevious=[],bRetry=false,bPreparationOnly=false) {
        const oCurrent=new AbortController();
        oRequest=oCurrent;
        if(!aPrevious.length) hStatus.textContent=fnTr('Loading public transport…');
        hRetry.hidden=true;
        // Probíhající práce má jiný interval obnovy než nezávislý dotaz na Overpass.
        const aResults=oView.parts.map((sPart,nIndex)=>aPrevious[nIndex]);
        await Promise.all(oView.parts.map(async(sPart,nIndex)=>{
            const oPrevious=aPrevious[nIndex];
            if(oPrevious && (bPreparationOnly?!oPrevious.progress?.length:!oPrevious.failed.length&&!oPrevious.progress?.length)) return;
            const oPart=new AbortController();
            const fnCancel=()=>oPart.abort();
            oCurrent.signal.addEventListener('abort',fnCancel,{once:true});
            const nDeadline=setTimeout(fnCancel,sPart==='osm'?21000:45000);
            try {
                const sRetry=bRetry&&sPart==='osm'?'&retry=1':'';
                aResults[nIndex]=await fnApi('/api/transit/viewport?bounds='+encodeURIComponent(oView.key)+'&layer='+sPart+sRetry,
                    {signal:oPart.signal});
            } catch {
                const aFailed=sPart==='osm'?['OpenStreetMap']:oView.feedSources;
                const sCode=oPart.signal.aborted?'transit_client_timeout':'transit_connection';
                aResults[nIndex]={layers:[],failed:aFailed,issues:aFailed.map(sSource=>({source:sSource,code:sCode}))};
            } finally {
                clearTimeout(nDeadline);
                oCurrent.signal.removeEventListener('abort',fnCancel);
            }
            if(oCurrent.signal.aborted||sRequested!==oView.key) return;
            const aReady=aResults.filter(Boolean);
            showViewport(aReady,aReady.length!==oView.parts.length);
        }));
        if(oRequest===oCurrent) oRequest=null;
        if(oCurrent.signal.aborted||sRequested!==oView.key) return;
        oViewCache.set(oView.key,{results:aResults,expires:Date.now()+(aResults.some(oResult=>oResult.failed.length||oResult.progress?.length)?15000:120000)});
        if(oViewCache.size>12) oViewCache.delete(oViewCache.keys().next().value);
        checkPreparation(oView,aResults);
    }

    //** -------------------------------------------------------------------
    /** Skryje plovoucí popisek, případně na výslovný pokyn zavře i připnutý popisek. */
    function hideRouteTip(bForce=false) {
        cancelAnimationFrame(nPointerFrame);
        if(bTipPinned&&bForce!==true) return;
        bTipPinned=false;
        hRouteTip.hidden=true;
    }

    //** -------------------------------------------------------------------
    /** Zobrazí označení linek pod bodem včetně překryvů stejné trasy. */
    function pickRoute(nX,nY,bPin=false) {
        hideRouteTip(true);
        if(hLayer.hidden||!oHitContext) return false;
        const oMatches=new Map();
        for(const {path:oPath,bounds:aBounds,label:sLabel,color:sColor} of aRoutePaths) {
            if(nX<aBounds[0]-7||nX>aBounds[2]+7||nY<aBounds[1]-7||nY>aBounds[3]+7||oMatches.has(sLabel)) continue;
            if(oHitContext.isPointInStroke(oPath,nX,nY)) oMatches.set(sLabel,sColor);
        }
        if(!oMatches.size) return false;
        hRouteLabels.replaceChildren();
        for(const [sLabel,sColor] of [...oMatches].slice(0,8)) {
            const hLine=document.createElement('div');
            hLine.style.setProperty('--hc-transit-line-color',sColor);
            hLine.textContent=sLabel;
            hRouteLabels.append(hLine);
        }
        if(oMatches.size>8) {
            const hMore=document.createElement('div');
            hMore.textContent='+'+(oMatches.size-8);
            hRouteLabels.append(hMore);
        }
        bTipPinned=bPin;
        hRouteTip.classList.toggle('is-pinned',bPin);
        hRouteTip.setAttribute('role',bPin?'region':'tooltip');
        hRouteTip.setAttribute('aria-label',fnTr('Public transport'));
        hCloseTip.hidden=!bPin;
        hRouteTip.hidden=false;
        hRouteTip.style.left=Math.max(4,Math.min(nX+12,hMap.clientWidth-hRouteTip.offsetWidth-4))+'px';
        const nBelow=nY+12;
        hRouteTip.style.top=(nBelow+hRouteTip.offsetHeight<hMap.clientHeight?nBelow:Math.max(4,nY-hRouteTip.offsetHeight-10))+'px';
        return true;
    }

    //** -------------------------------------------------------------------
    /** Vyhledá trasu nejvýše jednou za snímek při pohybu myši po mapě. */
    function hoverRoute(oEvent) {
        if(bTipPinned) {
            if(oEvent.buttons) hideRouteTip(true);
            return;
        }
        hideRouteTip();
        if(oEvent.pointerType==='touch'||oEvent.buttons||hLayer.hidden||oEvent.target.closest('button,a,.hc-navigation-transit-info')) return;
        const oRect=hMap.getBoundingClientRect();
        nPointerFrame=requestAnimationFrame(()=>pickRoute(oEvent.clientX-oRect.left,oEvent.clientY-oRect.top));
    }

    //** -------------------------------------------------------------------
    /** Zachová připnutý popisek při opuštění okna. Esc slouží k jeho výslovnému zavření. */
    function closeRouteOnEscape(oEvent) {
        if(oEvent.key==='Escape') hideRouteTip(true);
    }

    hMap.ownerDocument.addEventListener('keydown',closeRouteOnEscape);
    hMap.addEventListener('pointermove',hoverRoute);
    hMap.addEventListener('pointerleave',hideRouteTip);
    hMap.addEventListener('pointerdown',hideRouteTip);

    //** -------------------------------------------------------------------
    /** Zachová unikátní barvy zdroje a přidělí ostatním viditelným linkám rozdílné barvy. */
    function routeColors(oRoutes) {
        const oByColor=new Map(),oAssigned=new Map(),oUsed=new Set();
        for(const oRoute of oRoutes.values()) {
            if(!oRoute.label||!oRoute.color) continue;
            oByColor.set(oRoute.color,(oByColor.get(oRoute.color)||0)+1);
        }
        for(const [sKey,oRoute] of oRoutes) {
            if(oRoute.label&&oRoute.color&&!oRoute.sharedColor&&oByColor.get(oRoute.color)===1) {
                oAssigned.set(sKey,oRoute.color);
                oUsed.add(oRoute.color);
            }
        }
        for(const sKey of [...oRoutes.keys()].sort()) {
            if(oAssigned.has(sKey)) continue;
            const oRoute=oRoutes.get(sKey);
            if(!oRoute.label) {
                oAssigned.set(sKey,oRoute.color||oRoute.fallback);
                continue;
            }
            let nHash=0;
            for(const sChar of sKey) nHash=(nHash*31+sChar.codePointAt(0))>>>0;
            const nStart=nHash%aLinePalette.length;
            const aChoices=aLinePalette.slice(nStart).concat(aLinePalette.slice(0,nStart));
            let sColor=aChoices.find(sChoice=>!oUsed.has(sChoice));
            for(let nStep=0;!sColor;nStep++) {
                const nHue=((nHash%36000)/100+nStep*137.51)%360;
                const sChoice='hsl('+nHue.toFixed(2)+' 68% '+(36+4*(nHash%4))+'%)';
                if(!oUsed.has(sChoice)) sColor=sChoice;
            }
            oUsed.add(sColor);
            oAssigned.set(sKey,sColor);
        }
        return oAssigned;
    }

    //** -------------------------------------------------------------------
    /** Srovná směry a shodný mapový úsek sdruží podle jednotlivých linek. */
    function collectSegments(oSegments,aLines,oProperties,sFallback) {
        const sRouteRef=oProperties.ref||oProperties.name||'';
        const sRouteKey=(oProperties.mode||'')+'|'+sRouteRef;
        const sLabel=[oModeNames[oProperties.mode],oProperties.ref,oProperties.name]
            .filter((sValue,nPart,aNames)=>sValue&&aNames.indexOf(sValue)===nPart).join(' · ');
        const sColor=typeof oProperties.color==='string'&&/^#?[0-9a-f]{6}$/i.test(oProperties.color)
            ?'#'+oProperties.color.replace(/^#/,'').toLowerCase():'';
        const oRoute={label:sRouteRef?sLabel:'',color:sColor,fallback:sFallback,sharedColor:oProperties.sharedColor===true};
        for(const aLine of aLines) {
            let oLast=null;
            for(const [nLon,nLat] of aLine) {
                const sVertex=Math.round(nLon*100000)+','+Math.round(nLat*100000);
                const oPoint=fnProject({lat:+nLat,lon:+nLon});
                const oVertex={key:sVertex,point:oPoint};
                if(oLast&&oLast.key!==sVertex) {
                    const [oStart,oEnd]=oLast.key<sVertex?[oLast,oVertex]:[oVertex,oLast];
                    const sSegmentKey=oStart.key+'/'+oEnd.key;
                    let oSegment=oSegments.get(sSegmentKey);
                    if(!oSegment) {
                        oSegment={start:oStart.point,end:oEnd.point,routes:new Map()};
                        oSegments.set(sSegmentKey,oSegment);
                    }
                    if(!oSegment.routes.has(sRouteKey)) oSegment.routes.set(sRouteKey,oRoute);
                }
                oLast=oVertex;
            }
        }
    }

    //** -------------------------------------------------------------------
    /** Vykreslí nastavitelné pruhy a zachová výběr všech linek vedených společným úsekem. */
    function drawSegments(oCtx,oSegments,bSingle) {
        const oPaths=new Map();
        const oKnownRoutes=new Map(),oSinglePath=bSingle?new Path2D():null;
        for(const {routes:oRoutes} of oSegments.values()) {
            for(const [sKey,oRoute] of oRoutes) {
                if(!oKnownRoutes.has(sKey)||(!oKnownRoutes.get(sKey).color&&oRoute.color)) oKnownRoutes.set(sKey,oRoute);
            }
        }
        const oRouteColors=bSingle?null:routeColors(oKnownRoutes);
        for(const {start:oStart,end:oEnd,routes:oRoutes} of oSegments.values()) {
            const nDx=oEnd.x-oStart.x,nDy=oEnd.y-oStart.y,nLength=Math.hypot(nDx,nDy);
            if(!nLength) continue;
            const aRoutes=[...oRoutes].sort(([sFirst],[sSecond])=>sFirst<sSecond?-1:1);
            const nGap=bSingle?0:Math.min(3.1,14/Math.max(1,aRoutes.length-1));
            if(oSinglePath) {
                oSinglePath.moveTo(oStart.x,oStart.y);
                oSinglePath.lineTo(oEnd.x,oEnd.y);
            }
            for(const [nIndex,[sKey,oRoute]] of aRoutes.entries()) {
                const nOffset=(nIndex-(aRoutes.length-1)/2)*nGap;
                const nX=-nDy/nLength*nOffset,nY=nDx/nLength*nOffset;
                let oPath=oPaths.get(sKey);
                if(!oPath) {
                    oPath={...oRoute,color:bSingle?sSingleRouteColor:oRouteColors.get(sKey),path:new Path2D(),bounds:[Infinity,Infinity,-Infinity,-Infinity]};
                    oPaths.set(sKey,oPath);
                }
                const aBounds=oPath.bounds;
                oPath.path.moveTo(oStart.x+nX,oStart.y+nY);
                oPath.path.lineTo(oEnd.x+nX,oEnd.y+nY);
                aBounds[0]=Math.min(aBounds[0],oStart.x+nX,oEnd.x+nX);
                aBounds[1]=Math.min(aBounds[1],oStart.y+nY,oEnd.y+nY);
                aBounds[2]=Math.max(aBounds[2],oStart.x+nX,oEnd.x+nX);
                aBounds[3]=Math.max(aBounds[3],oStart.y+nY,oEnd.y+nY);
            }
        }
        oCtx.lineJoin=oCtx.lineCap='round';
        oCtx.globalAlpha=0.76;
        oCtx.strokeStyle='#343b49';
        oCtx.lineWidth=3.8;
        const aPainted=oSinglePath?[{path:oSinglePath,color:sSingleRouteColor}]:[...oPaths.values()];
        for(const oPath of aPainted) oCtx.stroke(oPath.path);
        oCtx.globalAlpha=1;
        oCtx.lineWidth=2.6;
        for(const oPath of aPainted) {
            oCtx.strokeStyle=oPath.color;
            oCtx.stroke(oPath.path);
        }
        aRoutePaths=[...oPaths.values()].filter(oPath=>oPath.label);
    }

    //** -------------------------------------------------------------------
    /** Porovná obdélníky ve stejných souřadnicích mapy. */
    function intersects(aFirst,aSecond) {
        return aFirst[0]<aSecond[2]&&aFirst[2]>aSecond[0]&&aFirst[1]<aSecond[3]&&aFirst[3]>aSecond[1];
    }

    //** -------------------------------------------------------------------
    /** Rozloží názvy bez překryvu se značkami, dalšími názvy nebo ovládáním u spodního okraje. */
    function layoutStopNames(oCtx,aStops,aBlocked,nW,nH) {
        if(!aStops.length||fnZoom()<16) return;
        const sFamily=getComputedStyle(aStops[0].marker.lastElementChild).fontFamily;
        oCtx.font='600 11px '+sFamily;
        const oLabeledNames=new Map();
        for(const {marker:hMarker,point:oPoint,name:sName} of aStops) {
            const sKey=sName.trim().toLowerCase();
            if(!sKey) continue;
            const {x:nX,y:nY}=oPoint;
            const aPrevious=oLabeledNames.get(sKey)||[];
            if(aPrevious.some(oOther=>Math.abs(nX-oOther.x)<146&&Math.abs(nY-oOther.y)<112)) continue;
            const nWidth=Math.min(120,Math.ceil(oCtx.measureText(sName).width)+12);
            const aOffsets=[[17,-9],[-17-nWidth,-9],[-nWidth/2,17],[-nWidth/2,-35]];
            for(const [nLeft,nTop] of aOffsets) {
                const aRect=[nX+nLeft-2,nY+nTop-2,nX+nLeft+nWidth+2,nY+nTop+20];
                if(aRect[0]<0||aRect[1]<0||aRect[2]>nW||aRect[3]>nH||aBlocked.some(aBox=>intersects(aRect,aBox))) continue;
                hMarker.style.setProperty('--hc-transit-label-x',nLeft+'px');
                hMarker.style.setProperty('--hc-transit-label-y',nTop+'px');
                hMarker.style.setProperty('--hc-transit-label-width',nWidth+'px');
                hMarker.classList.add('has-stop-label');
                aBlocked.push(aRect);
                aPrevious.push(oPoint);
                oLabeledNames.set(sKey,aPrevious);
                break;
            }
        }
    }

    //** -------------------------------------------------------------------
    /** Projde buňky na obrazovce po kolech a zachová rozestupy mezi značkami. */
    function selectStops(oCells) {
        const aSelected=[],aRects=[];
        for(let nRow=0;oCells.size;nRow++) {
            for(const [sCell,aStops] of oCells) {
                const oStop=aStops[nRow];
                if(!oStop) {
                    oCells.delete(sCell);
                    continue;
                }
                if(aRects.some(aRect=>intersects(aRect,oStop.rect))) continue;
                aSelected.push(oStop);
                aRects.push(oStop.rect);
                if(aSelected.length===160) return aSelected;
            }
        }
        return aSelected;
    }

    //** -------------------------------------------------------------------
    /** Zachová ovládání jednotlivých zastávek a aktualizuje popisky vybraných značek. */
    function drawStops(oCtx,aSelected,nW,nH) {
        const oKeep=new Set(),aStops=[];
        const oMapRect=hMap.getBoundingClientRect();
        const aControlRects=[hInfo,...hMap.querySelectorAll('.hc-navigation-scale,.hc-navigation-attribution,.hc-navigation-map-status,.hc-navigation-location-status')]
            .map(hControl=>hControl.getBoundingClientRect()).filter(oRect=>oRect.width&&oRect.height)
            .map(oRect=>[oRect.left-oMapRect.left,oRect.top-oMapRect.top,oRect.right-oMapRect.left,oRect.bottom-oMapRect.top]);
        for(const {index:nIndex,point:oPoint} of aSelected) {
            const {geometry:oGeometry,properties:oProperties}=aFeatures[nIndex];
            const [nLon,nLat]=oGeometry.coordinates;
            oKeep.add(nIndex);
            let hMarker=oMarkers.get(nIndex);
            if(!hMarker) {
                hMarker=document.createElement('button');
                hMarker.type='button';
                const hIcon=document.createElement('span'),hName=document.createElement('span');
                hIcon.className='hc-navigation-transit-stop-icon';
                hIcon.setAttribute('aria-hidden','true');
                hName.className='hc-navigation-transit-stop-name';
                hName.setAttribute('aria-hidden','true');
                hMarker.append(hIcon,hName);
                const sName=oProperties.name||fnTr('Transport stop');
                const aRoutes=oProperties.routes||[];
                hMarker.title=[sName,aRoutes.slice(0,12).join(', ')].filter(Boolean).join(' · ');
                hName.textContent=sName;
                hMarker.setAttribute('aria-label',sName);
                hMarker.addEventListener('pointerdown',oEvent=>oEvent.stopPropagation());
                hMarker.onclick=oEvent=>{
                    oEvent.stopPropagation();
                    fnOpenStop({name:sName,latitude:+nLat,longitude:+nLon,mode:oModeNames[oProperties.mode]||'',ref:oProperties.ref,routes:aRoutes});
                };
                oMarkers.set(nIndex,hMarker);
                hStops.append(hMarker);
            }
            hMarker.style.left=oPoint.x+'px';
            hMarker.style.top=oPoint.y+'px';
            hMarker.style.setProperty('--hc-transit-stop-color',oColors[oProperties.mode]||'#365b7b');
            hMarker.classList.remove('has-stop-label');
            aStops.push({marker:hMarker,point:oPoint,name:oProperties.name||''});
        }
        layoutStopNames(oCtx,aStops,aControlRects.concat(aSelected.map(oStop=>oStop.rect)),nW,nH);
        for(const [nIndex,hMarker] of oMarkers) {
            if(!oKeep.has(nIndex)) {
                hMarker.remove();
                oMarkers.delete(nIndex);
            }
        }
    }

    //** -------------------------------------------------------------------
    /** Promítne zastávky a volitelné linky, včetně otáčení mapy. */
    function draw() {
        const nW=hMap.clientWidth,nH=hMap.clientHeight;
        if(!nW||!nH) return;
        const nRatio=Math.min(2,window.devicePixelRatio||1);
        const nWidth=Math.round(nW*nRatio),nHeight=Math.round(nH*nRatio);
        if(hCanvas.width!==nWidth) hCanvas.width=nWidth;
        if(hCanvas.height!==nHeight) hCanvas.height=nHeight;
        const oCtx=hCanvas.getContext('2d');
        oCtx.setTransform(nRatio,0,0,nRatio,0,0);
        oCtx.clearRect(0,0,nW,nH);
        aRoutePaths=[];
        const oSegments=new Map(),oCells=new Map();
        const sRouteStyle=oSettings?.preferences.routeStyle;
        for(const [nIndex,oFeature] of aFeatures.entries()) {
            const {type:sType,coordinates:aPoints}=oFeature.geometry;
            const oProperties=oFeature.properties;
            if(oProperties.mode&&!oFilters.has(oProperties.mode)) continue;
            if(sType==='Point') {
                const [nLon,nLat]=aPoints;
                const oPoint=fnProject({lat:+nLat,lon:+nLon});
                const aRect=[oPoint.x-14,oPoint.y-14,oPoint.x+14,oPoint.y+14];
                if(aRect[0]<0||aRect[1]<0||aRect[2]>nW||aRect[3]>nH) continue;
                const sCell=Math.floor(oPoint.x/160)+':'+Math.floor(oPoint.y/160);
                if(!oCells.has(sCell)) oCells.set(sCell,[]);
                oCells.get(sCell).push({index:nIndex,point:oPoint,rect:aRect});
            } else if(sRouteStyle!=='hidden') {
                const sColor=oColors[oProperties.mode]||'#365b7b';
                collectSegments(oSegments,sType==='MultiLineString'?aPoints:[aPoints],oProperties,sColor);
            }
        }
        drawStops(oCtx,selectStops(oCells),nW,nH);
        if(oSegments.size) drawSegments(oCtx,oSegments,sRouteStyle==='single');
    }

    //** -------------------------------------------------------------------
    /** Obnoví polohu vrstvy; požadavky odloží, dokud uživatel přestane posouvat mapu. */
    function render() {
        if(bDestroyed||!oSettings) return;
        const bVisible=oSettings.preferences.visible;
        oFilters.clear();
        for(const sMode of oSettings.preferences.modes||aModes) oFilters.add(sMode);
        hLayer.hidden=hInfo.hidden=!bVisible;
        if(!bVisible) return;
        const oView=viewport();
        if(!oView.key) {
            reset();
            hStatus.textContent=oView.message;
        } else if(oView.key!==sRequested) {
            clearTimeout(nTimer);
            oRequest?.abort();
            sRequested=oView.key;
            const oCached=oViewCache.get(oView.key);
            if(oCached?.expires>Date.now()) {
                showViewport(oCached.results,false);
                checkPreparation(oView,oCached.results);
            }
            else {
                hDetails.open=false;
                showViewport([],true);
                nTimer=setTimeout(()=>void fetchViewport(oView),600);
            }
        }
        draw();
    }

    //** -------------------------------------------------------------------
    /** Uloží konfiguraci účtu a načte jiné výřezy pouze při změně zdrojů. */
    async function save(oPreferences,oKeys={}) {
        const oPrevious=oSettings?.preferences;
        oSettings=normalizeSettings(await fnApi('/api/transit/settings',{method:'PUT',body:JSON.stringify({preferences:oPreferences,keys:oKeys})}));
        const oNext=oSettings.preferences;
        if(oPrevious&&JSON.stringify(oPrevious.sources)===JSON.stringify(oNext.sources)
            &&JSON.stringify(oPrevious.custom)===JSON.stringify(oNext.custom)&&!Object.keys(oKeys).length) {
            hideRouteTip(true);
            render();
            return oSettings;
        }
        reset();
        oViewCache.clear();
        for(const hMarker of oMarkers.values()) hMarker.remove();
        oMarkers.clear();
        render();
        return oSettings;
    }

    //** -------------------------------------------------------------------
    /** Přepne viditelnost společné vrstvy a uloží ji pro aktuální účet. */
    async function toggle() {
        const oCurrent=await load();
        const bVisible=!oCurrent.preferences.visible;
        await save({...oCurrent.preferences,visible:bVisible});
        return bVisible;
    }

    //** -------------------------------------------------------------------
    /** Vytvoří nastavení se samostatnou kartou každého regionu a interním JSON záznamem účtu. */
    function settings() {
        const hRoot=document.createElement('section');
        hRoot.className='hc-app-settings-group hc-navigation-transit-settings';
        hRoot.innerHTML=`<h3>${fnEsc(fnTr('Public transport'))}</h3>
            <label class="hc-navigation-check"><input type="checkbox" data-visible>${fnEsc(fnTr('Show public transport on the map'))}</label>
            <label class="hc-navigation-transit-style">${fnEsc(fnTr('Transit routes on the map'))}
                <select data-route-style>
                    <option value="colored">${fnEsc(fnTr('Different colors by route'))}</option>
                    <option value="single">${fnEsc(fnTr('One color for all routes'))}</option>
                    <option value="hidden">${fnEsc(fnTr('Hide routes and show stops'))}</option>
                </select>
            </label>
            <details class="hc-navigation-transit-filters"><summary>${fnEsc(fnTr('Transport modes'))}</summary>
                ${aModes.map(sMode=>`<label class="hc-navigation-check"><input type="checkbox" data-mode="${sMode}">${fnEsc(oModeNames[sMode])}</label>`).join('')}
            </details>
            <div class="hc-navigation-transit-tabs" role="tablist" aria-label="${fnEsc(fnTr('Regions'))}"></div>
            <details class="hc-navigation-transit-preparation">
                <summary>${fnEsc(fnTr('Transport data preparation'))}</summary>
                <ul role="status" data-preparation></ul>
            </details>
            <section class="hc-navigation-transit-country" hidden>
                <label class="hc-navigation-check" data-boundary-label><input type="checkbox" disabled><span></span></label>
                <div class="hc-navigation-transit-tabs" data-country-tabs role="tablist"></div>
            </section>
            <div class="hc-navigation-transit-region" role="tabpanel"></div>
            <div class="hc-navigation-transit-actions">
                <button type="button" data-add>${fnEsc(fnTr('Add region'))}</button>
                <button type="button" data-export>${fnEsc(fnTr('Export transport JSON'))}</button>
                <button type="button" data-import>${fnEsc(fnTr('Load transport JSON'))}</button>
                <input type="file" accept=".json,application/json" data-json hidden>
                <button type="button" data-save class="primary">${fnEsc(fnTr('Save transport settings'))}</button>
            </div><p role="status"></p>`;
        const hTabs=hRoot.querySelector('[role=tablist]'),hRegion=hRoot.querySelector('[role=tabpanel]');
        const hCountry=hRoot.querySelector('.hc-navigation-transit-country'),hCountryTabs=hRoot.querySelector('[data-country-tabs]');
        const hBoundaryLabel=hCountry.querySelector('[data-boundary-label]');
        const hBoundary=hBoundaryLabel.querySelector('input'),hBoundaryText=hBoundaryLabel.querySelector('span');
        const oCountryNames={CZ:fnTr('Czech Republic'),SK:fnTr('Slovakia'),AT:fnTr('Austria'),DE:fnTr('Germany'),
            NL:fnTr('Netherlands'),GR:fnTr('Greece'),HR:fnTr('Croatia'),HU:fnTr('Hungary'),GB:fnTr('United Kingdom')};
        const hPreparation=hRoot.querySelector('.hc-navigation-transit-preparation'),hProcessList=hRoot.querySelector('[data-preparation]');
        const hFeedback=hRoot.querySelector('p[role=status]'),hVisible=hRoot.querySelector('[data-visible]');
        const hRouteStyle=hRoot.querySelector('[data-route-style]');
        const hAdd=hRoot.querySelector('[data-add]'),hSave=hRoot.querySelector('[data-save]');
        const hExport=hRoot.querySelector('[data-export]'),hImport=hRoot.querySelector('[data-import]'),hJson=hRoot.querySelector('[data-json]');
        hAdd.disabled=hSave.disabled=hVisible.disabled=hExport.disabled=hImport.disabled=hRouteStyle.disabled=true;
        hFeedback.textContent=fnTr('Loading public transport…');
        const oKeys=Object.create(null);
        const aModeFields=[...hRoot.querySelectorAll('[data-mode]')];
        let oDraft=null,aCatalog=[],sSelected='',bChanged=false,pCommit=null;
        const oCountrySelection=new Map();
        let nPreparationTimer=null,pPreparation=null;

        //** -------------------------------------------------------------------
        /** Zobrazí stav zapnutých zdrojů účtu; po zavření dialogu přestane dotazovat API. */
        function refreshPreparation() {
            if(pPreparation) return pPreparation;
            clearTimeout(nPreparationTimer);
            pPreparation=fnApi('/api/transit/preparation').then(oResult=>{
                if(!hRoot.isConnected||!Array.isArray(oResult.sources)) return;
                const bWorking=oResult.sources.some(oItem=>!['ready','failed'].includes(oItem.stage));
                const aLabels=oResult.sources.map(preparationText);
                if(!aLabels.length) aLabels.push(fnTr('No file-based transport sources are enabled.'));
                if(hProcessList.children.length!==aLabels.length
                    ||aLabels.some((sText,nIndex)=>hProcessList.children[nIndex].textContent!==sText)) {
                    hProcessList.replaceChildren(...aLabels.map(sText=>{
                        const hItem=document.createElement('li');
                        hItem.textContent=sText;
                        return hItem;
                    }));
                }
                hPreparation.querySelector('summary').textContent=fnTr('Transport data preparation')
                    +(bWorking?' · '+fnTr('In progress'):'');
                nPreparationTimer=setTimeout(()=>{
                    if(!bDestroyed&&hRoot.isConnected) void refreshPreparation();
                },bWorking?8000:25000);
            }).catch(()=>{
                if(!hRoot.isConnected) return;
                const hItem=document.createElement('li');
                hItem.textContent=fnTr('Transport preparation status is unavailable.');
                hProcessList.replaceChildren(hItem);
                nPreparationTimer=setTimeout(()=>{
                    if(!bDestroyed&&hRoot.isConnected) void refreshPreparation();
                },25000);
            }).finally(()=>pPreparation=null);
            return pPreparation;
        }

        //** -------------------------------------------------------------------
        /** Zachytí aktuální stav před opuštěním karty nebo uložením. */
        function syncRegionChecks() {
            const oSource=oDraft?.sources[sSelected];
            if(!oSource) return;
            for(const hCheck of hRegion.querySelectorAll('input[type=checkbox][data-source]')) {
                const sField=hCheck.dataset.source;
                if(hCheck.checked===!!oSource[sField]) continue;
                oSource[sField]=hCheck.checked;
                bChanged=true;
            }
        }

        //** -------------------------------------------------------------------
        /** Sestaví přístupové informace pro aktuálního poskytovatele v místním jazyce. */
        function accessInfo(oRegion) {
            const oTexts={
                public:fnTr('Public download. Limits depend on the provider.'),
                account:fnTr('Create an account on the provider website, sign in, and download the GTFS ZIP. Upload it to Nextcloud Files and enter its path here.'),
                key:fnTr('Register in the provider portal and create an application key. Check your plan limits and the required API format in the portal.'),
                verify:fnTr('Check access and download conditions for the selected dataset.'),
                reference:fnTr('Reference information. Enable OpenStreetMap or configure a separate compatible data feed.'),
            };
            return oTexts[oRegion.access]||'';
        }

        //** -------------------------------------------------------------------
        /** Vykreslí kartu regionu a naváže aktualizace konceptu bez okamžitého síťového zápisu. */
        function showRegion(oRegion,bCustom) {
            const oSource=Object.hasOwn(oDraft.sources,oRegion.id)?oDraft.sources[oRegion.id]:(oDraft.sources[oRegion.id]={});
            if(oRegion.dataUrl&&!oSource.dataUrl&&!oSource.file) {
                Object.assign(oSource,{format:'gtfs',dataUrl:oRegion.dataUrl,credit:oSource.credit||oRegion.credit});
            }
            const sDownload=oRegion.downloadPage?`<a href="${fnEsc(oRegion.downloadPage)}" target="_blank" rel="noopener noreferrer">${fnEsc(fnTr('Provider downloads'))}${oRegion.downloadFormat?' · '+fnEsc(oRegion.downloadFormat):''}</a>`:'';
            const sZip=oRegion.dataUrl?`<a href="${fnEsc(oRegion.dataUrl)}" target="_blank" rel="noopener noreferrer">${fnEsc(fnTr('Download GTFS ZIP'))}</a>`:'';
            const sInfo=oRegion.url?`<a href="${fnEsc(oRegion.url)}" target="_blank" rel="noopener noreferrer">${fnEsc(oRegion.provider||oRegion.url)}</a>`:'';
            const sRegistration=oRegion.registrationUrl?`<a href="${fnEsc(oRegion.registrationUrl)}" target="_blank" rel="noopener noreferrer">${fnEsc(fnTr('Registration and access'))}</a>`:'';
            const sSecondary=oRegion.secondaryUrl?`<a href="${fnEsc(oRegion.secondaryUrl)}" target="_blank" rel="noopener noreferrer">${fnEsc(oRegion.secondary)}</a>`:'';
            hRegion.innerHTML=`
                ${bCustom?`<label>${fnEsc(fnTr('Region name'))}<input data-meta="name" maxlength="160" value="${fnEsc(oRegion.name)}"></label>
                <label>${fnEsc(fnTr('Bounds (south, west, north, east)'))}<input data-meta="bounds" value="${fnEsc(oRegion.bounds.join(', '))}"></label>
                <label>${fnEsc(fnTr('Provider name'))}<input data-meta="provider" value="${fnEsc(oRegion.provider||'')}"></label>
                <label>${fnEsc(fnTr('Provider information URL'))}<input type="url" data-meta="url" value="${fnEsc(oRegion.url||'')}"></label>
                <label>${fnEsc(fnTr('Registration URL'))}<input type="url" data-meta="registrationUrl" value="${fnEsc(oRegion.registrationUrl||'')}"></label>
                <label>${fnEsc(fnTr('Notes and usage limits'))}<textarea data-meta="notes" rows="2" maxlength="1000">${fnEsc(oRegion.notes||'')}</textarea></label>`
                :`<div class="hc-navigation-transit-links">${sInfo}${sDownload}${sZip}${sSecondary}${sRegistration}</div><p>${fnEsc(accessInfo(oRegion))}</p>
                ${oRegion.noteKey?`<p>${fnEsc(fnTr(oRegion.noteKey))}</p>`:''}
                ${oRegion.scheduleMayBeExpired?`<p>${fnEsc(fnTr('The published timetable may be out of date. Map data remains available.'))}</p>`:''}
                ${Object.hasOwn(oRegion,'stopMode')?`<p>${fnEsc(fnTr('Stops are downloaded and indexed by Nextcloud background jobs.'))}</p>`:''}`}
                <label class="hc-navigation-check"><input type="checkbox" data-source="osm"${oSource.osm?' checked':''}>${fnEsc(fnTr('Enable OpenStreetMap'))}</label>
                <small>${fnEsc(fnTr('Overpass adds OpenStreetMap stops, stations and route shapes for the visible area. The data are cached and optional when other sources cover the area.'))}
                    <a href="https://overpass.private.coffee/" target="_blank" rel="noopener noreferrer">Private.coffee Overpass</a></small>
                <label class="hc-navigation-check"><input type="checkbox" data-source="fileEnabled"${oSource.fileEnabled?' checked':''}>${fnEsc(fnTr('Enable additional data source'))}</label>
                ${oRegion.dataUrl?`<button type="button" data-preset>${fnEsc(fnTr('Use published GTFS download'))}</button>`:''}
                <label>${fnEsc(fnTr('Data format'))}<select data-source="format"><option value="geojson">GeoJSON</option><option value="gtfs">GTFS Schedule (ZIP)</option></select></label>
                <label>${fnEsc(fnTr('Data download URL'))}<input type="url" data-source="dataUrl" value="${fnEsc(oSource.dataUrl||'')}"></label>
                <div class="hc-navigation-transit-actions"><button type="button" data-import-feed>${fnEsc(fnTr('Import GTFS ZIP or GeoJSON'))}</button>
                    <input type="file" accept=".zip,.geojson,.json" data-feed hidden></div>
                <label>${fnEsc(fnTr('Or file path in Nextcloud Files'))}<input data-source="file" value="${fnEsc(oSource.file||'')}"></label>
                <label>${fnEsc(fnTr('Map attribution'))}<input data-source="credit" value="${fnEsc(oSource.credit||'')}"></label>
                <label>${fnEsc(fnTr('API authentication'))}<select data-source="auth"><option value="none">${fnEsc(fnTr('None'))}</option><option value="bearer">Authorization: Bearer</option><option value="x-api-key">X-API-Key</option></select></label>
                <label>${fnEsc(fnTr('API key'))}<input type="password" data-key autocomplete="new-password" value="" placeholder="${fnEsc(oSource.hasKey&&!oSource.clearKey?fnTr('Key saved'):'')}"></label>
                <button type="button" data-clear-key>${fnEsc(fnTr('Remove API key'))}</button>
                ${bCustom?`<button type="button" data-remove>${fnEsc(fnTr('Remove region'))}</button>`:''}`;
            const hFeed=hRegion.querySelector('[data-feed]'),hImportFeed=hRegion.querySelector('[data-import-feed]');
            hImportFeed.onclick=()=>hFeed.click();
            hFeed.onchange=async()=>{
                const oFile=hFeed.files[0];
                hFeed.value='';
                if(!oFile) return;
                const oBody=new FormData();
                oBody.append('feed',oFile);
                hImportFeed.disabled=hSave.disabled=true;
                hFeedback.textContent=fnTr('Importing transport file…');
                try {
                    const oImported=await fnApi('/api/transit/import',{method:'POST',body:oBody});
                    Object.assign(oSource,{format:oImported.format,file:oImported.file,dataUrl:'',fileEnabled:true,
                        credit:oSource.credit||oRegion.credit||oRegion.provider||oRegion.name,auth:'none',clearKey:true});
                    bChanged=true;
                    delete oKeys[oRegion.id];
                    if(sSelected===oRegion.id) showRegion(oRegion,bCustom);
                    hFeedback.textContent=fnTr('File imported. Save transport settings to use it.');
                } catch(oError) {
                    const bKnown=['transit_invalid_feed','transit_size'].includes(oError.message);
                    hFeedback.textContent=bKnown?issueText({code:oError.message}):fnTr('The transport file could not be uploaded to Nextcloud.');
                } finally {
                    hImportFeed.disabled=hSave.disabled=false;
                }
            };
            const hPreset=hRegion.querySelector('[data-preset]');
            if(hPreset) hPreset.onclick=()=>{
                Object.assign(oSource,{format:'gtfs',dataUrl:oRegion.dataUrl,credit:oRegion.credit,file:'',auth:'none',clearKey:true,fileEnabled:true});
                bChanged=true;
                delete oKeys[oRegion.id];
                showRegion(oRegion,bCustom);
            };
            hRegion.querySelector('[data-source=format]').value=oSource.format||'geojson';
            hRegion.querySelector('[data-source=auth]').value=oSource.auth||'none';
            hRegion.querySelector('[data-key]').value=oKeys[oRegion.id]||'';
            hRegion.oninput=hRegion.onchange=oEvent=>{
                const hField=oEvent.target;
                const sSource=hField.dataset.source;
                const sMeta=hField.dataset.meta;
                if(sSource||sMeta||hField.hasAttribute('data-key')) bChanged=true;
                if(sSource) oSource[sSource]=hField.type==='checkbox'?hField.checked:hField.value;
                if((sSource==='file'||sSource==='dataUrl')&&hField.value.trim()) {
                    const sOther=sSource==='file'?'dataUrl':'file';
                    oSource[sOther]='';
                    hRegion.querySelector('[data-source='+sOther+']').value='';
                }
                if(sMeta) oRegion[sMeta]=sMeta==='bounds'?hField.value.split(',').map(sValue=>sValue.trim()):hField.value;
                if(sMeta==='name') hTabs.querySelector('[aria-selected=true]').textContent=oRegion.name||oRegion.id;
                if(hField.hasAttribute('data-key')) oKeys[oRegion.id]=hField.value;
            };
            hRegion.querySelector('[data-clear-key]').onclick=()=>{
                bChanged=true;
                delete oKeys[oRegion.id];
                oSource.clearKey=true;
                const hInput=hRegion.querySelector('[data-key]');
                hInput.value=hInput.placeholder='';
            };
            const hRemove=hRegion.querySelector('[data-remove]');
            if(hRemove) hRemove.onclick=()=>{
                bChanged=true;
                oDraft.custom=oDraft.custom.filter(oItem=>oItem.id!==oRegion.id);
                delete oDraft.sources[oRegion.id];
                delete oKeys[oRegion.id];
                drawTabs(aCatalog[0].id);
            };
        }

        //** -------------------------------------------------------------------
        /** Vytvoří přepínač skupiny země nebo zdroje ve stejném pořadí podle katalogu. */
        function addTab(hList,sName,bSelected,sTarget) {
            const hTab=document.createElement('button');
            hTab.type='button';
            hTab.setAttribute('role','tab');
            hTab.setAttribute('aria-selected',String(bSelected));
            hTab.textContent=sName;
            hTab.onclick=()=>{
                const nTab=[...hList.children].indexOf(hTab);
                syncRegionChecks();
                drawTabs(sTarget);
                hList.children[nTab]?.focus();
            };
            hList.append(hTab);
        }

        //** -------------------------------------------------------------------
        /** Seskupí katalog podle zemí a při přepnutí zachová rozepsané hodnoty. */
        function drawTabs(sTarget) {
            const aRegions=[...aCatalog,...oDraft.custom];
            const oSelected=aRegions.find(oRegion=>oRegion.id===sTarget)||aRegions[0];
            const sCountry=oSelected.country;
            sSelected=oSelected.id;
            if(sCountry) oCountrySelection.set(sCountry,sSelected);
            hTabs.replaceChildren();
            hCountryTabs.replaceChildren();
            hCountry.hidden=!sCountry;
            const oListed=new Set();
            for(const oRegion of aRegions) {
                if(!oRegion.country) {
                    addTab(hTabs,oRegion.name,oRegion.id===sSelected,oRegion.id);
                } else if(!oListed.has(oRegion.country)) {
                    oListed.add(oRegion.country);
                    addTab(hTabs,oCountryNames[oRegion.country],oRegion.country===sCountry,oCountrySelection.get(oRegion.country)||oRegion.id);
                }
            }
            if(sCountry) {
                const sName=oCountryNames[sCountry];
                hCountry.setAttribute('aria-label',sName);
                hCountryTabs.setAttribute('aria-label',sCountry==='CZ'?fnTr('Czech transport sources'):fnTr('Transport sources'));
                for(const oRegion of aRegions.filter(oRegion=>oRegion.country===sCountry)) {
                    addTab(hCountryTabs,oRegion.name,oRegion.id===sSelected,oRegion.id);
                }
                hBoundaryLabel.hidden=sCountry==='GB';
                hBoundary.dataset.regionBoundary=sCountry.toLowerCase();
                hBoundary.toggleAttribute('data-czech-regions',sCountry==='CZ');
                hBoundaryText.textContent=sCountry==='CZ'?fnTr('Czech region boundaries'):fnTr('Show regional boundaries');
                if(!hBoundaryLabel.hidden) fnBindRegionBoundaries?.(hBoundary);
            }
            showRegion(oSelected,!aCatalog.includes(oSelected));
        }

        void load().then(oResult=>{
            if(bDestroyed) return;
            aCatalog=oResult.catalog;
            oDraft=structuredClone(oResult.preferences);
            hVisible.checked=oDraft.visible;
            hRouteStyle.value=aRouteStyles.includes(oDraft.routeStyle)?oDraft.routeStyle:'colored';
            for(const hMode of aModeFields) {
                hMode.checked=(oDraft.modes||aModes).includes(hMode.dataset.mode);
                hMode.onchange=()=>{
                    bChanged=true;
                    oDraft.modes=aModeFields.filter(hField=>hField.checked).map(hField=>hField.dataset.mode);
                };
            }
            hAdd.disabled=hSave.disabled=hVisible.disabled=hExport.disabled=hImport.disabled=hRouteStyle.disabled=false;
            hFeedback.textContent='';
            drawTabs(aCatalog[0].id);
            void refreshPreparation();
        }).catch(()=>hFeedback.textContent=fnTr('Public transport data could not be loaded.'));
        hVisible.onchange=()=>{
            bChanged=true;
            oDraft.visible=hVisible.checked;
        };
        hRouteStyle.onchange=()=>{
            bChanged=true;
            oDraft.routeStyle=hRouteStyle.value;
        };
        hAdd.onclick=()=>{
            if(oDraft.custom.length>=24) {
                hFeedback.textContent=fnTr('Up to 24 custom regions are supported.');
                return;
            }
            const {south:nS,west:nW,north:nN,east:nE}=fnBounds();
            const sId='region-'+[...crypto.getRandomValues(new Uint8Array(8))].map(nByte=>nByte.toString(16).padStart(2,'0')).join('');
            syncRegionChecks();
            bChanged=true;
            oDraft.custom.push({id:sId,name:fnTr('New region'),bounds:[nS,nW,nN,nE].map(nValue=>+nValue.toFixed(4))});
            drawTabs(sId);
            hRegion.querySelector('[data-meta=name]').focus();
        };
        //** -------------------------------------------------------------------
        /** Stáhne jediný přenositelný JSON s konfigurací bez tajných hodnot. */
        hExport.onclick=()=>{
            const oExport=structuredClone(oDraft);
            for(const oSource of Object.values(oExport.sources)) {
                delete oSource.hasKey;
                delete oSource.clearKey;
            }
            const oBlob=new Blob([JSON.stringify({version:1,...oExport},null,2)],{type:'application/json'});
            const sUrl=URL.createObjectURL(oBlob);
            const hLink=document.createElement('a');
            hLink.href=sUrl;
            hLink.download='transit-regions.json';
            hRoot.append(hLink);
            hLink.click();
            hLink.remove();
            setTimeout(()=>URL.revokeObjectURL(sUrl),1000);
        };
        hImport.onclick=()=>hJson.click();

        //** -------------------------------------------------------------------
        /** Načte strukturu JSON do konceptu. Stávající uložený stav mění až tlačítko Uložit. */
        hJson.onchange=async()=>{
            const oFile=hJson.files[0];
            hJson.value='';
            if(!oFile) return;
            try {
                if(oFile.size>80000) throw new Error();
                const oImport=JSON.parse(await oFile.text());
                const aIds=new Set(aCatalog.map(oRegion=>oRegion.id));
                if(oImport.version!==1||!Array.isArray(oImport.custom)||oImport.custom.length>24||typeof oImport.sources!=='object'||!oImport.sources) throw new Error();
                for(const oRegion of oImport.custom) {
                    if(!/^[a-z][a-z0-9-]{0,39}$/.test(oRegion.id)||aIds.has(oRegion.id)||typeof oRegion.name!=='string'
                        ||!Array.isArray(oRegion.bounds)||oRegion.bounds.length!==4) throw new Error();
                    aIds.add(oRegion.id);
                }
                const oSources=Object.fromEntries(Object.entries(oImport.sources).filter(([sId,oValue])=>aIds.has(sId)&&oValue&&typeof oValue==='object'));
                for(const [sId,oSource] of Object.entries(oSources)) {
                    const oPrevious=oDraft.sources[sId];
                    delete oSource.clearKey;
                    oSource.hasKey=!!(oPrevious?.hasKey&&oPrevious.dataUrl===oSource.dataUrl&&oPrevious.auth===oSource.auth);
                }
                for(const sKey of Object.keys(oKeys)) delete oKeys[sKey];
                oDraft={custom:oImport.custom,sources:oSources,visible:oImport.visible===true,
                    routeStyle:aRouteStyles.includes(oImport.routeStyle)?oImport.routeStyle:'colored',
                    modes:Array.isArray(oImport.modes)?aModes.filter(sMode=>oImport.modes.includes(sMode)):aModes};
                bChanged=true;
                hVisible.checked=oDraft.visible;
                hRouteStyle.value=oDraft.routeStyle;
                for(const hMode of aModeFields) hMode.checked=oDraft.modes.includes(hMode.dataset.mode);
                drawTabs(aCatalog[0].id);
                hFeedback.textContent=fnTr('JSON loaded. Save to apply the transport settings.');
            } catch {
                hFeedback.textContent=fnTr('The transport JSON is invalid.');
            }
        };
        //** -------------------------------------------------------------------
        /** Uloží tentýž koncept z hlavního tlačítka i z karty veřejné dopravy. */
        function commitDraft() {
            syncRegionChecks();
            if(pCommit) return pCommit;
            if(!bChanged) return Promise.resolve(true);
            if(hSave.disabled) return Promise.resolve(false);
            hSave.disabled=true;
            hRoot.inert=true;
            hFeedback.textContent='';
            const oExpected=structuredClone(oDraft);
            pCommit=save(oExpected,oKeys).then(oResult=>{
                const oStored=oResult.preferences;
                const bSameChoices=oStored.visible===oExpected.visible&&Object.entries(oExpected.sources).every(([sId,oSource])=>
                    ['fileEnabled','osm'].every(sField=>!!oStored.sources[sId]?.[sField]===!!oSource[sField]));
                if(!bSameChoices) throw new Error('transit_save_mismatch');
                oDraft=structuredClone(oResult.preferences);
                bChanged=false;
                for(const sKey of Object.keys(oKeys)) delete oKeys[sKey];
                drawTabs(sSelected);
                hFeedback.textContent=fnTr('Transport settings saved.');
                void Promise.resolve(pPreparation).then(()=>{
                    if(hRoot.isConnected&&!bDestroyed) void refreshPreparation();
                });
                return true;
            }).catch(oError=>{
                hFeedback.textContent=oError.message==='transit_credit_required'
                    ?fnTr('Enter map attribution for every configured data source.')
                    :fnTr('Transport settings could not be saved. Check the region bounds, file paths and URLs.');
                return false;
            }).finally(()=>{
                pCommit=null;
                hRoot.inert=false;
                hSave.disabled=false;
            });
            return pCommit;
        }
        hRoot.commitDraft=commitDraft;
        hSave.onclick=()=>{
            void commitDraft().then(bSaved=>{if(bSaved) hFeedback.textContent=fnTr('Transport settings saved.');});
        };
        return hRoot;
    }

    //** -------------------------------------------------------------------
    /** Odpojí vrstvu a zruší její síťové aktivity při opuštění aplikace. */
    function destroy() {
        bDestroyed=true;
        reset();
        hMap.ownerDocument.removeEventListener('keydown',closeRouteOnEscape);
        hMap.removeEventListener('pointermove',hoverRoute);
        hMap.removeEventListener('pointerleave',hideRouteTip);
        hMap.removeEventListener('pointerdown',hideRouteTip);
        hRouteTip.remove();
        hLayer.remove();
        hInfo.remove();
    }

    hLayer.hidden=true;
    void load().then(render).catch(()=>{});
    return {render,settings,toggle,destroy,pickRoute,visible:()=>!!oSettings?.preferences.visible};
};
