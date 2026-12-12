/* 2026-12-11 / 1.7.6: volitelný limit pro přibližný náhradní zdroj, historie ponechává 100 m. */
/* 2026-12-08 / 1.5.6: sdílený plánovač opakování čtení po chybě; n číslo, b bool, o objekt. */
/* Čistý návrh plánovače odesílání polohy, žádná GPS ani síť.
 * Předpony n číslo, o objekt, b bool, s text.
 * 2026-12-07 / 1.2.1: nasazení do běhové aplikace.
 * 2026-12-07 / 1.2.0: pevný a dynamický interval, odfiltrování nečerstvých vzorků.
 */
(function(oGlobal){
'use strict';
/** Vzdálenost dvou WGS84 bodů v metrech; vstupy lat/lon, bez změny stavu. */
function distance(oA,oB){const nRad=Math.PI/180,nLat=(oB.lat-oA.lat)*nRad,nLon=(oB.lon-oA.lon)*nRad,nH=Math.sin(nLat/2)**2+Math.cos(oA.lat*nRad)*Math.cos(oB.lat*nRad)*Math.sin(nLon/2)**2;return 6371008.8*2*Math.asin(Math.sqrt(Math.max(0,Math.min(1,nH))));}
/** Rozhodne, zda lze nový vzorek odeslat. oCurrent/oLast: lat,lon,accuracy, time v ms; oOptions: aktivní, viditelný dokument, režim, interval ms. Vrací bool; bez I/O. */
function shouldPublish(oCurrent,oLast,oOptions,nNow){
 if(!oOptions.active||!oOptions.visible||!oCurrent||!['fixed','dynamic'].includes(oOptions.mode))return false;
 const bValid=[oCurrent.lat,oCurrent.lon,oCurrent.accuracy,oCurrent.time].every(Number.isFinite)&&Math.abs(oCurrent.lat)<=90&&Math.abs(oCurrent.lon)<=180&&oCurrent.accuracy>=0&&oCurrent.accuracy<=Math.min(10000,Number(oOptions.maxAccuracy)||100)&&oCurrent.time<=nNow+5000&&oCurrent.time>=nNow-30000;
 if(!bValid)return false;
 if(!oLast)return true;
 const nElapsed=oCurrent.time-oLast.time;
 if(nElapsed<=0)return false;
 if(oOptions.mode==='fixed')return nElapsed>=Math.max(10000,Math.min(60000,Number(oOptions.interval)||30000));
 if(oOptions.mode!=='dynamic')return false;
 if(nElapsed<10000)return false;
 // Posun musí překonat nejistotu měření obou vzorků; nejde o klasifikaci dopravy.
 return nElapsed>=60000||distance(oLast,oCurrent)>Math.max(25,oLast.accuracy+oCurrent.accuracy);
}
/** Časovač opakovaných čtení; další pokus počítá od dokončení požadavku, ne jeho zahájení. Bez I/O. */
function retryClock(){let nFailures=0,nNext=0;return {
 /** Vrátí, zda je povolen automatický požadavek. */
 due(nNow=Date.now()){return nNow>=nNext;},
 /** Úspěch vrátí 10 s; po chybách 30/60/120/300 s. */
 settle(bSuccess,nNow=Date.now()){nFailures=bSuccess?0:Math.min(4,nFailures+1);nNext=nNow+[10000,30000,60000,120000,300000][nFailures];},
 /** Zruší zpoždění při nové explicitní volbě. */
 reset(){nFailures=0;nNext=0;}
};}
const oSampling={shouldPublish,distance,retryClock};
if(typeof module==='object'&&module.exports)module.exports=oSampling;else oGlobal.HcNavigationLiveSampling=oSampling;
})(typeof window==='undefined'?globalThis:window);
