/* 2026-12-17 / 1.8.17: postup po trase z místních GPS vzorků.
 * Předpony n číslo, a pole, o objekt, s text, b příznak.
 */
(() => {
    'use strict';
    const nRad=Math.PI/180,nRadius=6371000;

    //** -------------------------------------------------------------------
    /** Z rozdílu délek vrátí nejkratší úhlový rozdíl ve stupních. Stav nemění. */
    function wrapLongitude(nDegrees) {
        return ((nDegrees+540)%360+360)%360-180;
    }

    //** -------------------------------------------------------------------
    /** Ze dvou bodů WGS84 vrátí vzdálenost v metrech. Nic nemění. */
    function distance(oA,oB) {
        const nLatitude=(oB.lat-oA.lat)*nRad;
        const nLongitude=wrapLongitude(oB.lon-oA.lon)*nRad;
        const nH=Math.sin(nLatitude/2)**2+Math.cos(oA.lat*nRad)*Math.cos(oB.lat*nRad)*Math.sin(nLongitude/2)**2;
        return 2*nRadius*Math.asin(Math.sqrt(Math.min(1,Math.max(0,nH))));
    }

    //** -------------------------------------------------------------------
    /** Z GPS segmentů připraví postupné vzdálenosti. Mezery mezi segmenty
     * nepřidává do trasy. Vrátí vlastní stav relace nebo null pro prázdnou trasu.
     */
    function create(aSegments) {
        const aEdges=[];
        let nTotal=0;
        for(const aSegment of aSegments) {
            for(let nIndex=1;nIndex<aSegment.length;nIndex++) {
                const oStart=aSegment[nIndex-1],oEnd=aSegment[nIndex];
                const nLength=distance(oStart,oEnd);
                if(!Number.isFinite(nLength)||nLength<0.01) continue;
                aEdges.push({oStart,oEnd,nLength,nOffset:nTotal,
                    nDx:wrapLongitude(oEnd.lon-oStart.lon),nDy:oEnd.lat-oStart.lat});
                nTotal+=nLength;
            }
        }
        if(!aEdges.length) return null;
        return {aEdges,nTotal,nProgress:null,oAccepted:null,nSeen:null,nMisses:0,nFirstMiss:null,
            nArrival:0,nFirstArrival:null,nInitial:null,bDeparted:false,bArrived:false};
    }

    //** -------------------------------------------------------------------
    /** Pro GPS bod a úsečku vrátí vzdálenost od ní a postup v metrech. Stav nemění. */
    function project(oPoint,oEdge,nLonScale) {
        const nLatScale=nRadius*nRad;
        const nX=wrapLongitude(oPoint.lon-oEdge.oStart.lon)*nLonScale;
        const nY=(oPoint.lat-oEdge.oStart.lat)*nLatScale;
        const nDx=oEdge.nDx*nLonScale,nDy=oEdge.nDy*nLatScale;
        const nSquared=nDx*nDx+nDy*nDy;
        const nFraction=nSquared?Math.max(0,Math.min(1,(nX*nDx+nY*nDy)/nSquared)):0;
        return {nDistance:Math.hypot(nX-nDx*nFraction,nY-nDy*nFraction),
            nProgress:oEdge.nOffset+nFraction*oEdge.nLength};
    }

    //** -------------------------------------------------------------------
    /** Z bodu a dosavadního postupu vybere blízkou úsečku. Na křížení dává přednost
     * návaznosti na předchozí měření. Po potvrzeném sjetí umožní vrátit se jinde.
     */
    function match(oSession,oPoint,nTolerance) {
        const nPrevious=oSession.nProgress;
        const nWindow=oSession.oAccepted
            ? Math.max(75,2*distance(oSession.oAccepted,oPoint)+2*nTolerance)
            : Infinity;
        const nLonScale=nRadius*nRad*Math.cos(oPoint.lat*nRad);
        const nMoveX=oSession.oAccepted?wrapLongitude(oPoint.lon-oSession.oAccepted.lon)*nLonScale:0;
        const nMoveY=oSession.oAccepted?(oPoint.lat-oSession.oAccepted.lat)*nRadius*nRad:0;
        const nMove=Math.hypot(nMoveX,nMoveY);
        const bUseDirection=nMove>Math.max(8,oPoint.accuracy,oSession.oAccepted?.accuracy||0);
        let oBest=null,nBest=Infinity;
        for(const oEdge of oSession.aEdges) {
            if(nPrevious!==null&&!oSession.bDeparted&&
                (oEdge.nOffset>nPrevious+nWindow||oEdge.nOffset+oEdge.nLength<nPrevious-nWindow)) continue;
            const oHit=project(oPoint,oEdge,nLonScale);
            if(oHit.nDistance>nTolerance) continue;
            const nWeight=nPrevious===null?Math.min(8,oHit.nProgress/20):
                Math.min(20,Math.abs(nPrevious-oHit.nProgress)/8);
            const nEdgeX=oEdge.nDx*nLonScale,nEdgeY=oEdge.nDy*nRadius*nRad;
            const nEdgeLength=Math.hypot(nEdgeX,nEdgeY);
            const nAgainst=bUseDirection&&nEdgeLength
                ? Math.max(0,-(nMoveX*nEdgeX+nMoveY*nEdgeY)/(nMove*nEdgeLength))*32
                : 0;
            const nScore=oHit.nDistance+nWeight+nAgainst;
            if(nScore<nBest) {oBest=oHit;nBest=nScore;}
        }
        return oBest;
    }

    //** -------------------------------------------------------------------
    /** Z postupu najde bod o 25 metrů vpředu pro šipku. Vrátí bod a referenci
     * k jeho směru ve stejné úsečce, bez překreslení mapy.
     */
    function ahead(oSession) {
        const nTarget=Math.min(oSession.nTotal,oSession.nProgress+25);
        let nLow=0,nHigh=oSession.aEdges.length-1;
        while(nLow<nHigh) {
            const nMid=(nLow+nHigh)>>1,oEdge=oSession.aEdges[nMid];
            if(oEdge.nOffset+oEdge.nLength<nTarget) nLow=nMid+1;
            else nHigh=nMid;
        }
        const oEdge=oSession.aEdges[nLow];
        const nFraction=(nTarget-oEdge.nOffset)/oEdge.nLength;
        return {point:{lat:oEdge.oStart.lat+oEdge.nDy*nFraction,
            lon:wrapLongitude(oEdge.oStart.lon+oEdge.nDx*nFraction)},start:oEdge.oStart,end:oEdge.oEnd};
    }

    //** -------------------------------------------------------------------
    /** Pro aktuální GPS vzorek a čas vrátí stav, zbývající metry a případnou šipku.
     * Počítadla mění pouze u nových a dostatečně přesných vzorků.
     */
    function update(oSession,oPoint,nNow) {
        const nRemaining=oSession.nProgress===null?null:Math.max(0,oSession.nTotal-oSession.nProgress);
        if(oSession.bArrived) return {state:'arrived',remaining:0};
        if(!oPoint||![oPoint.lat,oPoint.lon,oPoint.accuracy,oPoint.timestamp].every(Number.isFinite)||
            Math.abs(oPoint.lat)>90||Math.abs(oPoint.lon)>180||oPoint.accuracy<0||oPoint.accuracy>65||
            nNow-oPoint.timestamp>20000||oPoint.timestamp>nNow+2000) {
            oSession.nMisses=oSession.nArrival=0;
            oSession.nFirstMiss=oSession.nFirstArrival=null;
            return {state:'waiting',remaining:nRemaining};
        }
        if(oSession.nSeen!==null&&oPoint.timestamp<=oSession.nSeen) return null;
        oSession.nSeen=oPoint.timestamp;
        const oHit=match(oSession,oPoint,Math.max(28,2*oPoint.accuracy));
        if(!oHit) {
            oSession.nArrival=0;
            oSession.nFirstArrival=null;
            oSession.nFirstMiss??=oPoint.timestamp;
            oSession.nMisses++;
            if(oSession.nMisses>=3&&oPoint.timestamp-oSession.nFirstMiss>=3000) oSession.bDeparted=true;
            return {state:oSession.bDeparted?'off':'checking',remaining:nRemaining};
        }

        oSession.nMisses=0;
        oSession.nFirstMiss=null;
        oSession.bDeparted=false;
        oSession.nInitial??=oHit.nProgress;
        oSession.nProgress=oHit.nProgress;
        oSession.oAccepted=oPoint;
        const nLeft=Math.max(0,oSession.nTotal-oHit.nProgress);
        const oEnd=oSession.aEdges.at(-1).oEnd;
        const bNearEnd=nLeft<=20&&oPoint.accuracy<=25&&distance(oEnd,oPoint)<=25;
        if(bNearEnd&&oHit.nProgress-oSession.nInitial>=Math.min(10,oSession.nTotal/3)) {
            oSession.nFirstArrival??=oPoint.timestamp;
            oSession.nArrival++;
            if(oSession.nArrival>=2&&oPoint.timestamp-oSession.nFirstArrival>=1000) {
                oSession.bArrived=true;
                return {state:'arrived',remaining:0};
            }
        } else {
            oSession.nArrival=0;
            oSession.nFirstArrival=null;
        }
        return {state:'on',remaining:nLeft,ahead:ahead(oSession)};
    }

    window.HcNavigationRouteFollow={create,update};
})();
