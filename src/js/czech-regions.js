/* 2026-12-26 / 1.9.14: společné kreslení hranic zemí a atribuční údaje. */
/* 2026-12-25 / 1.9.12: načítání přes rozhraní aplikace namísto adresy skriptu. */
/* 2026-12-25 / 1.9.10: volitelná vrstva hranic krajů Česka z RÚIAN.
 * Předpony a pole, b příznak, fn funkce, h DOM prvek, n číslo, o objekt, p příslib.
 */
'use strict';

//** -------------------------------------------------------------------
/** Připojí nereaktivní kreslicí plátno s lokálními hranicemi krajů. */
window.HcNavigationRegionalBoundaries = ({hMap, fnProject, fnRead, sCountry}) => {
    const hCanvas = document.createElement('canvas');
    hCanvas.className = 'hc-navigation-czech-regions';
    hCanvas.hidden = true;
    hCanvas.dataset.boundaryCountry=sCountry;
    hCanvas.setAttribute('aria-hidden', 'true');
    hMap.prepend(hCanvas);
    const oCtx = hCanvas.getContext('2d');
    let oData = null, pLoad = null;

    //** -------------------------------------------------------------------
    /** Připraví hranice jednotlivých úseků k rychlému výběru při posunu mapy. */
    function prepare(aLines) {
        return aLines.map(aLine => {
            const aPoints = aLine.map(([nLon, nLat]) => ({lon:nLon, lat:nLat}));
            const aLons = aPoints.map(oPoint => oPoint.lon);
            const aLats = aPoints.map(oPoint => oPoint.lat);
            return {points:aPoints, west:Math.min(...aLons), south:Math.min(...aLats), east:Math.max(...aLons), north:Math.max(...aLats)};
        });
    }

    //** -------------------------------------------------------------------
    /** Sdílí načtená data po dobu otevření aplikace a umožní zopakovat neúspěšné načtení. */
    function load() {
        if (oData) return Promise.resolve();
        pLoad ??= fnRead().then(oResult => {
            if (!oCtx || !oResult.regions?.length || !oResult.overview?.length || !oResult.detail?.length) {
                throw new Error();
            }
            oData = {credit:oResult.credit,overview:prepare(oResult.overview),detail:prepare(oResult.detail)};
        }).finally(() => pLoad = null);
        return pLoad;
    }

    //** -------------------------------------------------------------------
    /** Vrátí pouze úseky ve výřezu. Západní a východní okraj mohou ležet ve vedlejší kopii mapy. */
    function visibleLines(aLines, {south:nSouth, north:nNorth, west:nWest, east:nEast}) {
        const nSpan = nEast < nWest ? nEast - nWest + 360 : nEast - nWest;
        const nWrappedWest = ((nWest + 180) % 360 + 360) % 360 - 180;
        const nWrappedEast = nWrappedWest + nSpan;
        return aLines.filter(oLine => nSouth <= oLine.north && nNorth >= oLine.south
            && ((nWrappedWest <= oLine.east && nWrappedEast >= oLine.west)
                || (nWrappedEast >= oLine.west + 360 && nWrappedWest <= oLine.east + 360)));
    }

    //** -------------------------------------------------------------------
    /** Vykreslí hranice v projekci zbytku mapy. Vrátí, zda se má uvést atribuce. */
    function render(bVisible, oBounds, nZoom) {
        if (!bVisible || !oData || !hMap.clientWidth || !hMap.clientHeight) {
            hCanvas.hidden = true;
            return false;
        }
        const aLines = visibleLines(nZoom < 11 ? oData.overview : oData.detail, oBounds);
        hCanvas.hidden = aLines.length === 0;
        if (hCanvas.hidden) return false;
        const nRatio = Math.min(2, window.devicePixelRatio || 1);
        const nWidth = Math.round(hMap.clientWidth * nRatio), nHeight = Math.round(hMap.clientHeight * nRatio);
        if (hCanvas.width !== nWidth) hCanvas.width = nWidth;
        if (hCanvas.height !== nHeight) hCanvas.height = nHeight;
        oCtx.setTransform(nRatio, 0, 0, nRatio, 0, 0);
        oCtx.clearRect(0, 0, nWidth / nRatio, nHeight / nRatio);
        oCtx.beginPath();
        const nHalfWorld = 128 * 2 ** nZoom;
        for (const {points:aPoints} of aLines) {
            let oPrevious = null;
            for (const oPoint of aPoints) {
                const oPixel = fnProject(oPoint);
                if (!oPrevious || Math.hypot(oPixel.x - oPrevious.x, oPixel.y - oPrevious.y) > nHalfWorld) {
                    oCtx.moveTo(oPixel.x, oPixel.y);
                } else {
                    oCtx.lineTo(oPixel.x, oPixel.y);
                }
                oPrevious = oPixel;
            }
        }
        oCtx.lineJoin = oCtx.lineCap = 'round';
        oCtx.strokeStyle = '#fffc';
        oCtx.lineWidth = 4;
        oCtx.stroke();
        oCtx.strokeStyle = '#612aa1';
        oCtx.lineWidth = 2;
        oCtx.stroke();
        return true;
    }

    return {load,render,credit:()=>oData?.credit||'',destroy:()=>hCanvas.remove()};
};
