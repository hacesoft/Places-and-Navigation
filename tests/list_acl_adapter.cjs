/* 2026-12-06 / 1.1.18: test ochrany cíle; Předpony: a pole, o objekt, s text, fn funkce. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const oWindow = {};
vm.runInNewContext(fs.readFileSync(path.join(__dirname,'../src/js/core-lists-adapter.js'),'utf8'),{window:oWindow});
const aLists=[{id:'x',owner:'kytka',permission:'read',title:'X'},{id:'mine',owner:'admin',permission:'owner',title:'No list'},{id:'edit',owner:'kytka',permission:'edit',title:'Editable'},{id:'unknown',owner:'kytka',title:'Unknown'}];
const aCalls=[];
const oState={lists:aLists.map(oList=>({...oList,_access:'edit'})),places:[{id:'p',_coreListId:'mine',_access:'owner',position:0},{id:'q',_coreListId:'x',list_id:'x',_access:'edit',_shared:true,position:0}]};
const oCore={lists:{list:async()=>aLists,addPlace:async(...aArgs)=>{aCalls.push(['add',...aArgs]);return {id:'new'};},movePlace:async(...aArgs)=>{aCalls.push(['move',...aArgs]);},updatePlace:async(...aArgs)=>{aCalls.push(['update',...aArgs]);}}};
const oAdapter=oWindow.HcNavigationListsAdapter(oCore,()=>oState,()=> 'admin');
/** Odešle testovací požadavek s cílem; vrací promise adaptéru. */
const fnWrite=(sMethod,sPath,sTarget)=>oAdapter.handle(sPath,{method:sMethod,body:JSON.stringify({name:'Test',latitude:49,longitude:16,listId:sTarget})});
/** Ověří explicitní READ, neznámé právo, změnu ACL a povolené zápisy; bez skutečného serveru. */
async function run(){
 for(const sTarget of ['x','unknown','missing'])await assert.rejects(fnWrite('POST','/api/places',sTarget),/Access denied/);
 await assert.rejects(fnWrite('PUT','/api/places/p','x'),/Access denied/);
 assert.equal(aCalls.length,0);
 await fnWrite('POST','/api/places','edit'); await fnWrite('POST','/api/places',null);
 assert.deepEqual(aCalls.map(aCall=>aCall[2]),['edit','mine']);
 aLists[2].permission='read';await assert.rejects(fnWrite('POST','/api/places','edit'),/Access denied/);
 assert.equal(aCalls.length,2);
 // Individuálně sdílené EDIT místo lze upravit bez změny rodičovského READ seznamu.
 await fnWrite('PUT','/api/places/q','x');assert.equal(aCalls[2][0],'update');
 console.log('PASS: READ/unknown/missing destinations, move denial, revoked EDIT, owner/EDIT add, individual place edit');
}
run().catch(oError=>{console.error(oError);process.exitCode=1;});
