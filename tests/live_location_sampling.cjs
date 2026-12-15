/* Izolované testy plánovače; 2026-12-07 / 1.2.0. Předpony o objekt, n číslo. */
'use strict';
const assert=require('node:assert/strict'),{shouldPublish}=require('../src/js/live-sampling.js');
const nNow=100000,oBase={lat:49.2,lon:16.6,accuracy:10,time:nNow},oOptions={active:true,visible:true,mode:'dynamic'};
assert.equal(shouldPublish(oBase,null,oOptions,nNow),true);
assert.equal(shouldPublish(oBase,null,{...oOptions,active:false},nNow),false);
assert.equal(shouldPublish(oBase,null,{...oOptions,visible:false},nNow),false);
assert.equal(shouldPublish({...oBase,time:nNow-31000},null,oOptions,nNow),false);
assert.equal(shouldPublish({...oBase,accuracy:400},null,oOptions,nNow),false);
assert.equal(shouldPublish({...oBase,lat:49.20001,time:nNow+15000},oBase,oOptions,nNow+15000),false);
assert.equal(shouldPublish({...oBase,lat:49.21,time:nNow+5000},oBase,oOptions,nNow+5000),false);
assert.equal(shouldPublish({...oBase,lat:49.21,time:nNow+15000},oBase,oOptions,nNow+15000),true);
assert.equal(shouldPublish({...oBase,time:nNow+60000},oBase,oOptions,nNow+60000),true);
assert.equal(shouldPublish({...oBase,time:nNow+29000},oBase,{...oOptions,mode:'fixed',interval:30000},nNow+29000),false);
assert.equal(shouldPublish({...oBase,time:nNow+30000},oBase,{...oOptions,mode:'fixed',interval:30000},nNow+30000),true);
console.log('PASS: 11 sampling checks');
/* 2026-12-08 / 1.5.6: prodlužování po chybách a nezávislost jednotlivých API. */
const {retryClock}=require('../src/js/live-sampling.js');
const oClock=retryClock(),oOther=retryClock();let nAt=100000;
assert.equal(oClock.due(nAt),true);
for(const nDelay of [30000,60000,120000,300000,300000]){
 oClock.settle(false,nAt);assert.equal(oClock.due(nAt+nDelay-1),false);assert.equal(oClock.due(nAt+nDelay),true);assert.equal(oOther.due(nAt),true);nAt+=nDelay;
}
oClock.settle(true,nAt);assert.equal(oClock.due(nAt+9999),false);assert.equal(oClock.due(nAt+10000),true);
oClock.settle(false,nAt);oClock.reset();assert.equal(oClock.due(nAt),true);
console.log('PASS: retry clock, cap, success/reset and independent endpoints');
