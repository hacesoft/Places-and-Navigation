/* 2026-12-11 / 1.7.6: společný stav účtu a explicitně povolené zdroje, bez práce na pozadí. */
/* 2026-12-10 / 1.7.3: uložení předvoleb ponechá otevřený formulář. */
/* 2026-12-10 / 1.7.1: stavový přepínač, příjemci pod ním, volba skupiny a vazba na vlastní záznam. */
/* 2026-12-08 / 1.6.0: společný panel Lidé a poloha; původní API, potvrzení a stav beze změny. Předpony h DOM, o objekt. */
/* 2026-12-08 / 1.5.6: nezávislé prodlužování intervalů čtení a kompaktní stav. Předpony o objekt, n číslo, b bool, h DOM. */
/* 2026-12-08 / 1.5.3: samostatný rodinný start, výběr vztahů a viditelný stav. Předpony h DOM, o objekt, a pole, s text, n číslo, b bool, fn callback. */
/* 2026-12-07 / 1.2.1: dobrovolné sdílení vlastní aktuální polohy v aktivní kartě.
 * Předpony h DOM, o objekt, a pole, s text, n číslo, b bool, fn callback.
 * Žádný background tracking, historie ani změna cizího nastavení. */
(function(){'use strict';
/** Vytvoří samostatný modul s vlastní relací, nastavením, příchozí mapovou vrstvou a lifecycle. */
window.HcNavigationLiveLocation=function(oOptions){
 const {host:hHost,map:hMap,translate:tr,api:fnApi,project:fnProject,focus:fnFocus,dialog:fnDialog,picker:fnPicker,confirm:fnConfirm,notify:fnNotify}=oOptions;
 let oSettings=null,bSettingsError=false,sToken='',oLast=null,aIncoming=[],nGeneration=0,bBusy=false,bDestroyed=false,bPolling=false,bSampling=false,nDeadline=0,nTimer=null,bStopUnconfirmed=false,nSampleAt=0,bIncomingError=false;
 // Tajný klíč je lokální jen pro tento účet a prohlížeč. ID stránky oddělí souběžné karty.
 const sStorageKey='hc_navigation:location-device:'+String(oOptions.accountId||'');
 /** Vytvoří náhodný hex identifikátor; nepoužívá fingerprint. */
 function randomHex(nBytes){return Array.from(crypto.getRandomValues(new Uint8Array(nBytes)),n=>n.toString(16).padStart(2,'0')).join('');}
 let oDevice={secret:'',id:''};let sPage=randomHex(16);let nOwnUntil=0,oOwnPosition=null;
 try{const oStored=JSON.parse(localStorage.getItem(sStorageKey)||'null');if(oOptions.accountId&&/^[a-f0-9]{64}$/.test(oStored?.secret||'')&&/^[a-f0-9]{64}$/.test(oStored?.id||''))oDevice=oStored;}catch(oError){/* Povoleno jen pro aktuální kartu, pokud úložiště není dostupné. */}
 /** Určí, zda nový server podporuje zdroje účtu. */
 function multiSupported(){return Array.isArray(oSettings?.devices);}
 /** Kontroluje aktuální registraci na serveru, odvolaný zdroj se nesmí automaticky znovu povolit. */
 function deviceAllowed(){return multiSupported()&&!!oDevice.id&&oSettings.devices.some(oItem=>oItem.id===oDevice.id);}
 /** Zdroj smí publikovat jen při potvrzeném serverovém stavu a výslovném místním souhlasu. */
 function deviceReady(){return deviceAllowed()&&!!oSettings.deviceEpoch&&active()&&!bStopUnconfirmed&&!document.hidden;}
 /** Vrátí pouze aktuální serverovou polohu účtu; po expiraci ji nepoužije jako čerstvou. */
 function ownPosition(){return oOwnPosition&&Date.now()<nOwnUntil?oOwnPosition:null;}
 /** Aktualizuje mapu bez publikace souřadnic zpět do serveru. */
 function setOwnPosition(oValue){const oPoint=oValue?.position,nNow=Number(oValue?.serverNow),nReceived=Number(oValue?.positionReceived);const nAge=Math.max(0,nNow-Number(oPoint?.captured));const nLeft=Math.min(nReceived+75-nNow,90-nAge,Number(oValue?.expires)-nNow);oOwnPosition=!bStopUnconfirmed&&oValue?.active&&oValue?.source&&nLeft>0&&[oPoint?.lat,oPoint?.lon,oPoint?.accuracy,oPoint?.captured].every(Number.isFinite)?{...oPoint,locatedAt:Date.now()-nAge*1000,source:oValue.source}:null;nOwnUntil=oOwnPosition?Date.now()+nLeft*1000:0;oOptions.onOwnPosition?.(ownPosition());}
 /** Povolí tento zdroj po místním souhlasu, nezapíná sdílení. */
 async function registerLocal(){if(deviceAllowed())return true;const sKind=/iPad|Tablet/i.test(navigator.userAgent)?'tablet':(/Android|iPhone|Mobile/i.test(navigator.userAgent)?'mobile':'desktop');const sSecret=oDevice.secret||randomHex(32);const oValue=await request('devices/register','POST',{secret:sSecret,kind:sKind,name:tr(sKind==='mobile'?'Mobile phone':sKind==='tablet'?'Tablet':'Computer'),consent:true});if(!/^[a-f0-9]{64}$/.test(oValue.deviceId||''))throw new Error('Location sharing unavailable');oDevice={secret:sSecret,id:oValue.deviceId};try{if(oOptions.accountId)localStorage.setItem(sStorageKey,JSON.stringify(oDevice));}catch(oError){/* Pouze relace této stránky. */}applySettings(oValue);return true;}
 /** Výslovný souhlas při zapojení dalšího zařízení do účtu. */
 async function allowLocal(){if(bBusy||bDestroyed||document.hidden)return;bBusy=true;renderStatus();try{if(!await fnConfirm(tr('Allow this device'),tr('Allow this browser to provide your location while account sharing is active and this page is visible?')))return;if(bDestroyed||document.hidden)return;await registerLocal();nSampleAt=0;void sample();}catch(oError){fnNotify(tr(oError.message));}finally{bBusy=false;renderStatus();}}
 const oIncomingRetry=window.HcNavigationLiveSampling.retryClock(),oSettingsRetry=window.HcNavigationLiveSampling.retryClock();
 /** Vytvoří prvek bezpečně, bez interpretace uživatelského textu. */
 function node(sTag,sText=''){const hNode=document.createElement(sTag);hNode.textContent=sText;return hNode;}
 /** Vytvoří tlačítko s explicitní akcí. */
 function button(sLabel,fnAction){const hButton=node('button',tr(sLabel));hButton.type='button';hButton.onclick=fnAction;return hButton;}
 const hStatus=node('p'),hToggle=button('Start location sharing',()=>void toggle()),hFamily=button('Start family location sharing',()=>void openFamily()),hScope=node('small'),hDevice=button('Allow this device',()=>void allowLocal()),hSource=node('small'),hList=node('div'),hMarkerLayer=node('div'),hVisibility=node('input'),hLabel=node('label');
 hStatus.setAttribute('role','status');hStatus.className='hc-navigation-live-status';hList.className='hc-navigation-live-list';hMarkerLayer.className='hc-navigation-live-markers';hVisibility.type='checkbox';hVisibility.checked=oOptions.showShared!==false;hLabel.append(hVisibility,document.createTextNode(' '+tr('Show shared locations on map')));hVisibility.onchange=()=>renderMarkers();
 hToggle.className='hc-navigation-switch';hToggle.setAttribute('role','switch');(oOptions.quickHost||hHost).append(hToggle,hStatus,hScope,hDevice,hSource);hDevice.hidden=true;hSource.hidden=true;hHost.append(hList);hMap.append(hMarkerLayer);
 /** Získá odpověď z vlastního API; omezuje čekání. keepalive pouze u ukončení. */
 function request(sPath,sMethod='GET',oData=null,bKeep=false){return fnApi('/api/live/'+sPath,{method:sMethod,signal:AbortSignal.timeout(12000),...(bKeep?{keepalive:true}:{}),...(oData===null?{}:{body:JSON.stringify(oData)})});}
 /** Určí, zda server naposledy potvrdil aktivní relaci; token může patřit jen této kartě. */
 function active(){return !!oSettings?.active&&Date.now()<nDeadline;}
 /** Stavové indikátory mimo panel jsou viditelné i na mobilu. */
 function renderStatus(){const bActive=active()||!!sToken||bStopUnconfirmed;const sLabel=bStopUnconfirmed?'Location sharing status unknown':bActive?(sToken&&!oLast?'Waiting for fresh GPS location':'Location sharing active'):oSettings?'Location sharing off':'Location sharing unavailable';hStatus.textContent=tr(sLabel);hToggle.textContent=tr(bActive?'Stop location sharing':'Start location sharing');hToggle.disabled=bBusy||!oSettings;hFamily.hidden=bActive;hFamily.disabled=bBusy||!oSettings;const aRecipients=bActive&&oSettings?.familyOnly?(oSettings.familyRecipients||[]):(oSettings?.recipients||[]);const aGroups=bActive&&oSettings?.familyOnly?(oSettings.familyGroups||[]):[];hScope.hidden=!oSettings;hScope.textContent=tr(bActive?'Location recipients':'Sharing recipients configured')+': '+(aRecipients.join(', ')||'—')+(aGroups.length?' · '+tr('Groups')+': '+aGroups.join(', '):'');hToggle.title=hScope.textContent;hDevice.hidden=!multiSupported()||deviceAllowed();hDevice.disabled=bBusy||bDestroyed;hSource.hidden=!multiSupported();const oPosition=ownPosition();hSource.textContent=oPosition?tr('Location source')+': '+oPosition.source.name+' · ±'+Math.round(oPosition.accuracy)+' m':(active()?tr('Waiting for fresh GPS location'):'');hToggle.setAttribute('aria-checked',String(bActive));hToggle.setAttribute('aria-label',hToggle.textContent);for(const hIndicator of oOptions.indicators||[]){hIndicator.hidden=false;hIndicator.textContent='◎';hIndicator.dataset.state=bStopUnconfirmed||bSettingsError||!oSettings||(sToken&&!oLast)||(multiSupported()&&bActive&&!ownPosition())?'warning':bActive?'active':'off';hIndicator.title=tr('Location sharing settings')+': '+tr(bSettingsError?'Location sharing status unknown':sLabel);hIndicator.setAttribute('aria-label',hIndicator.title);}}
 /** Aktualizuje potvrzený serverový stav; krátká lhůta používá zbývající čas ze serveru. */
 function applySettings(oValue){if(!oValue||!Array.isArray(oValue.recipients))throw new Error('Invalid location sharing settings.');const sOldEpoch=oSettings?.deviceEpoch||'';oSettings=oValue;if(sOldEpoch!==(oValue.deviceEpoch||'')){oLast=null;nSampleAt=0;nGeneration++;}bSettingsError=false;nDeadline=Date.now()+Math.max(0,Math.min(90,Number(oValue.expires)-(Number(oValue.serverNow)||Math.floor(Date.now()/1000))))*1000;if(!oValue.active){clearLocal();bStopUnconfirmed=false;}if(multiSupported())setOwnPosition(oValue);renderStatus();}
 /** Vyčistí lokální relaci okamžitě; staré GPS callbacky zneplatní generace. */
 function clearLocal(){const sOld=sToken;sToken='';oLast=null;nGeneration++;if(sOld)oOptions.onStopped?.();return sOld;}
 /** Ukončí vlastní sdílení; při výpadku zůstane zřetelný stav nejistoty a serverová expirace. */
 async function stop(bExplicit=true){if(!bExplicit&&multiSupported()&&oSettings.deviceEpoch){const sEpoch=oSettings.deviceEpoch;clearLocal();nSampleAt=0;setOwnPosition(null);if(deviceAllowed())await request('devices/detach','POST',{secret:oDevice.secret,epoch:sEpoch,page:sPage},true).catch(()=>{});return;}const sOld=clearLocal();if(!bExplicit&&!sOld){renderStatus();return;}bStopUnconfirmed=true;setOwnPosition(null);renderStatus();try{const oValue=await request('stop','POST',{token:bExplicit?'':sOld},true);if(!bDestroyed)applySettings(oValue);}catch(oError){if(!bDestroyed&&bExplicit)fnNotify(tr('Location sharing status unknown'));}finally{renderStatus();}}
 /** Otevře výslovný souhlas a spustí vlastní relaci; neobnovuje se automaticky. */
 async function toggle(){if(bBusy||bDestroyed||!oSettings)return;bBusy=true;renderStatus();try{
  if(active()||sToken||bStopUnconfirmed){await stop();return;}
  if(!oSettings.recipients.length){bBusy=false;renderStatus();openSettings();return;}
  const aConfirmed=[...oSettings.recipients];const bConsent=await fnConfirm(tr('Start location sharing'),tr(multiSupported()?'Share your location with these users from authorized visible devices? This also allows this browser.':'Share your current location with these users only while this page is visible?')+'\n'+aConfirmed.join(', '));
  if(!bConsent||bDestroyed||document.hidden)return;
  if(multiSupported())await registerLocal();if(bDestroyed||document.hidden)return;const nStartGeneration=++nGeneration;const oValue=await request('start','POST',{consent:true,recipients:aConfirmed,...(multiSupported()?{device:oDevice.secret}:{})});
  if(bDestroyed||document.hidden||nStartGeneration!==nGeneration){if(oValue.token)await request('stop','POST',{token:oValue.token},true).catch(()=>{});return;}
  sToken=oValue.deviceEpoch?'':oValue.token;applySettings(oValue);void sample();const sStarted=sToken;if(!oValue.deviceEpoch)void oOptions.onStarted?.(()=>!!sStarted&&sToken===sStarted&&active()&&!document.hidden);
 }catch(oError){fnNotify(tr(oError.message));}finally{bBusy=false;renderStatus();}}
 /** Zobrazí pouze potvrzené vztahy, kde je tento účet subjektem; volba platí pro tuto jedinou relaci. */
 async function openFamily(sGroupId=null){if(bBusy||bDestroyed||!oSettings||active()||sToken||bStopUnconfirmed)return;bBusy=true;renderStatus();try{
  const oReply=await fnApi('/api/family',{method:'GET',cache:'no-store',signal:AbortSignal.timeout(12000)});if(bDestroyed||document.hidden)return;
  const hForm=node('div'),hError=node('p'),aChoices=[];hForm.className='hc-navigation-form hc-navigation-live-settings';hError.setAttribute('role','alert');
  hForm.append(node('p',tr('Choose confirmed family recipients for this session. Ordinary recipients will not receive your location.')));
  for(const oGroup of oReply.items||[]){if(oGroup.status!=='accepted'||(sGroupId&&oGroup.id!==sGroupId))continue;for(const oRelation of oGroup.relations||[]){if(oRelation.status!=='accepted'||oRelation.child!==oGroup.self)continue;const hCheck=node('input'),hLabel=node('label');hCheck.type='checkbox';hLabel.append(hCheck,document.createTextNode(' '+oRelation.adult+' · '+oGroup.name));hForm.append(hLabel);aChoices.push({hCheck,id:oGroup.id,adult:oRelation.adult});}}
  if(!aChoices.length)hForm.append(node('p',tr('No confirmed family recipients.')));
  const hStart=button('Start family location sharing',async()=>{if(bBusy||bDestroyed||document.hidden||active()||sToken||bStopUnconfirmed)return;const aRelations=aChoices.filter(oChoice=>oChoice.hCheck.checked).map(oChoice=>({id:oChoice.id,adult:oChoice.adult}));if(!aRelations.length||aRelations.length>32){hError.textContent=tr('Choose location recipients first.');return;}bBusy=true;hStart.disabled=true;renderStatus();try{
   if(multiSupported()){if(!deviceAllowed()&&!await fnConfirm(tr('Allow this device'),tr('Allow this browser to provide your location while account sharing is active and this page is visible?')))return;if(bDestroyed||document.hidden)return;await registerLocal();}if(bDestroyed||document.hidden)return;const nStartGeneration=++nGeneration;const oValue=await request('start-family','POST',{consent:true,relations:aRelations,...(multiSupported()?{device:oDevice.secret}:{})});
   if(bDestroyed||document.hidden||nStartGeneration!==nGeneration||!hForm.isConnected){if(oValue.token)await request('stop','POST',{token:oValue.token},true).catch(()=>{});return;}
   sToken=oValue.deviceEpoch?'':oValue.token;applySettings(oValue);oOptions.closeDialog();void sample();const sStarted=sToken;if(!oValue.deviceEpoch)void oOptions.onStarted?.(()=>!!sStarted&&sToken===sStarted&&active()&&!document.hidden);
  }catch(oError){hError.textContent=tr(oError.message);}finally{bBusy=false;hStart.disabled=false;renderStatus();}});hStart.className='primary';hStart.disabled=!aChoices.length;
  hForm.append(node('small',tr('Location sharing works only while the page is visible.')),hError,hStart);fnDialog(tr('Family location sharing'),hForm);
 }catch(oError){fnNotify(tr(oError.message));}finally{bBusy=false;renderStatus();}}
 /** Získá skutečně nový GPS vzorek, nikoliv souřadnice uložené v předvolbách nebo střed mapy. */
 async function sample(){const bDevice=deviceReady();if((!sToken&&!bDevice)||bSampling||(bDevice&&bPolling)||bDestroyed||document.hidden||Date.now()-nSampleAt<9000)return;if(!active()){clearLocal();renderStatus();return;}if(oSettings.mode==='fixed'&&oLast&&Date.now()-oLast.time<oSettings.interval*1000)return;nSampleAt=Date.now();bSampling=true;const nCurrentGeneration=nGeneration,sCurrentToken=sToken,sEpoch=oSettings?.deviceEpoch;try{
  if(!navigator.geolocation)throw new Error('GPS is not available');
  const oPosition=await new Promise((fnResolve,fnReject)=>navigator.geolocation.getCurrentPosition(fnResolve,fnReject,{enableHighAccuracy:true,maximumAge:0,timeout:8000}));
  if(bDestroyed||document.hidden||nCurrentGeneration!==nGeneration||sCurrentToken!==sToken||(bDevice&&(!deviceReady()||sEpoch!==oSettings.deviceEpoch)))return;
  const oPoint={lat:oPosition.coords.latitude,lon:oPosition.coords.longitude,accuracy:oPosition.coords.accuracy,time:oPosition.timestamp};
  if(!window.HcNavigationLiveSampling.shouldPublish(oPoint,oLast,{active:true,visible:true,mode:oSettings.mode,interval:oSettings.interval*1000,maxAccuracy:bDevice?10000:100},Date.now()))return;
  const nPublishStart=Date.now(),oSample={lat:oPoint.lat,lon:oPoint.lon,accuracy:oPoint.accuracy,captured:oPoint.time/1000};const oReply=await request(bDevice?'devices/position':'position','PUT',bDevice?{secret:oDevice.secret,epoch:sEpoch,page:sPage,point:oSample}:{token:sCurrentToken,point:oSample});
  if(nCurrentGeneration!==nGeneration||sCurrentToken!==sToken||document.hidden)return;
  oLast=oPoint;if(bDevice){applySettings(oReply);return;}nDeadline=nPublishStart+90000;oSettings.expires=oReply.expires;oSettings.received=oReply.received;renderStatus();
 }catch(oError){if(oError.status===403&&nCurrentGeneration===nGeneration){clearLocal();oSettingsRetry.reset();renderStatus();}/* Neobnovuje relaci při chybě; serverová lhůta doběhne. */}finally{bSampling=false;}}
 /** Vrátí pouze položky dosud platné i při ztrátě spojení. */
 function visibleItems(){return aIncoming.filter(oItem=>oItem.localExpiry>Date.now());}
 /** Překreslí jen vlastní značky; bez stažení dlaždic. */
 function renderMarkers(){hMarkerLayer.replaceChildren();if(!hVisibility.checked||document.hidden)return;for(const oItem of visibleItems()){
  const oPixel=fnProject(oItem.position);if(!Number.isFinite(oPixel.x)||!Number.isFinite(oPixel.y)||oPixel.x<-50||oPixel.x>hMap.clientWidth+50||oPixel.y<-50||oPixel.y>hMap.clientHeight+50)continue;
  const hMarker=button('Current location',()=>fnFocus(oItem.position));hMarker.className='hc-navigation-live-marker';hMarker.textContent='● '+oItem.label;hMarker.title=oItem.label+' · '+new Date(oItem.position.captured*1000).toLocaleTimeString();hMarker.style.left=oPixel.x+'px';hMarker.style.top=oPixel.y+'px';hMarkerLayer.append(hMarker);
 }}
 /** Seznam příchozích poloh; kliknutí vystředí mapu. */
 function renderIncoming(){hList.replaceChildren();const aItems=visibleItems();if(!aItems.length){hList.append(node('small',tr(bIncomingError?'Location sharing unavailable':'No active shared locations.')));}for(const oItem of aItems){const hButton=button('Current location',()=>{fnFocus(oItem.position);});hButton.textContent=oItem.label+' · '+new Date(oItem.position.captured*1000).toLocaleTimeString()+' · ±'+Math.round(oItem.position.accuracy)+' m';hButton.title=oItem.owner;hList.append(hButton);}renderMarkers();}
 /** Načte vlastní stav a povolené příchozí polohy; chyba čtení ihned skryje data. */
 async function poll(){if(bPolling||bDestroyed||document.hidden)return;bPolling=true;try{
 if(oIncomingRetry.due()){
  let bSuccess=false;
  try{const nRequestStart=Date.now();const oReply=await request('incoming');if(bDestroyed||document.hidden)return;
   if(!Array.isArray(oReply.items))throw new Error('Invalid location response');const nNow=Number(oReply.serverNow)||Math.floor(Date.now()/1000);
   aIncoming=oReply.items.filter(oItem=>oItem&&typeof oItem.owner==='string'&&typeof oItem.label==='string'&&[oItem.position?.lat,oItem.position?.lon,oItem.position?.captured,oItem.expires].every(Number.isFinite)&&oItem.expires>nNow).map(oItem=>({...oItem,localExpiry:nRequestStart+Math.min(90,oItem.expires-nNow)*1000}));bIncomingError=false;renderIncoming();bSuccess=true;
  }catch(oError){bIncomingError=true;aIncoming=[];renderIncoming();}finally{oIncomingRetry.settle(bSuccess);}
 }
 // Samostatný stav nepřepisuje probíhající akci ani potvrzený novější vzorek.
 if(oSettingsRetry.due()&&!bBusy&&!bSampling&&!bDestroyed&&!document.hidden){const nGenerationAtPoll=nGeneration;let bSuccess=false;try{const oValue=await request('settings');if(!bBusy&&!bSampling&&!bDestroyed&&!document.hidden&&nGeneration===nGenerationAtPoll)applySettings(oValue);bSuccess=true;}catch(oError){bSettingsError=true;setOwnPosition(null);renderStatus();}finally{oSettingsRetry.settle(bSuccess);}}
 }finally{bPolling=false;}}
 /** Uloží vlastní nastavení stejnou cestou z obou dialogů. Ověří případný předchozí snímek před změnou.
  * Změna ukončuje vlastní relaci; nikdy sama nezapíná sdílení. Vrací serverový stav nebo výjimku. */
 async function savePreferences(oData,oExpected=null){if(bBusy||bDestroyed)throw new Error('Location sharing is busy. Try again.');bBusy=true;let sOld='';renderStatus();try{
  if(oExpected){const oFresh=await request('settings');if(bDestroyed||document.hidden||!Array.isArray(oFresh.recipients)||JSON.stringify([...oFresh.recipients].sort())!==JSON.stringify([...oExpected.recipients].sort())||oFresh.mode!==oExpected.mode||Number(oFresh.interval)!==Number(oExpected.interval))throw new Error('Location recipients changed. Confirm again.');}
  if(bDestroyed||document.hidden)throw new Error('Location sharing unavailable');sOld=clearLocal();if(sOld)bStopUnconfirmed=true;renderStatus();const oNew=await request('settings','PUT',oData);if(!bDestroyed)applySettings(oNew);return oNew;
 }catch(oError){if(sOld)await request('stop','POST',{token:sOld},true).catch(()=>{});throw oError;}finally{bBusy=false;renderStatus();}}
 /** Změní pouze běžné příjemce, nikoli rodinné vztahy ani režim vzorkování. */
 function saveRecipients(aRecipients,oExpected){return savePreferences({recipients:aRecipients,mode:oExpected.mode,interval:Number(oExpected.interval)},oExpected);}
 /** Nastavení příjemců používá Core picker; změna pravidel ukončí současné sdílení. */
 async function openSettings(sGroupId=null){if(bDestroyed)return;let oValue;try{oValue=await request('settings');}catch(oError){fnNotify(tr(oError.message));return;}if(bDestroyed)return;
  const hForm=node('div');hForm.className='hc-navigation-form hc-navigation-live-settings';const hInfo=node('p',tr('Saving location sharing settings stops the current session.'));const hRecipients=node('div'),hPicker=node('div'),hMode=node('select'),hInterval=node('select'),hError=node('p'),aRecipients=[...oValue.recipients];hError.setAttribute('role','alert');
  const hRecipientTitle=node('strong',tr('Location recipients'));const hAdd=button('Add sharing',()=>{const oSelected=oPicker.selected()[0];if(oSelected?.type==='user'&&!aRecipients.includes(oSelected.id)&&aRecipients.length<32){aRecipients.push(oSelected.id);renderRecipients();oPicker.clear();}});
  /** Zobrazuje pouze vlastní výslovně zvolené příjemce; odebírání platí až po uložení. */
  function renderRecipients(){hRecipients.replaceChildren();for(const sUid of aRecipients){const hRow=node('div'),hName=node('span',sUid),hRemove=button('Delete',()=>{aRecipients.splice(aRecipients.indexOf(sUid),1);renderRecipients();});hRow.className='hc-navigation-live-recipient';hRow.append(hName,hRemove);hRecipients.append(hRow);}}
  for(const [sValue,sLabel] of [['fixed','Fixed interval'],['dynamic','Dynamic by movement']]){const hOption=node('option',tr(sLabel));hOption.value=sValue;hMode.append(hOption);}hMode.value=oValue.mode;
  for(const nSeconds of [10,15,30,60]){const hOption=node('option',nSeconds+' s');hOption.value=String(nSeconds);hInterval.append(hOption);}hInterval.value=String(oValue.interval);
  const hModeLabel=node('label',tr('Location update mode')),hIntervalLabel=node('label',tr('Update interval'));hModeLabel.append(hMode);hIntervalLabel.append(hInterval);hMode.onchange=()=>{hIntervalLabel.hidden=hMode.value!=='fixed';};hMode.onchange();
  const hSave=button('Save',async()=>{if(bBusy)return;hSave.disabled=true;try{await savePreferences({recipients:aRecipients,mode:hMode.value,interval:Number(hInterval.value)});if(hForm.isConnected)hError.textContent=tr('Saved.');}catch(oError){hError.textContent=tr(oError.message);}finally{hSave.disabled=false;}});hSave.className='primary';
  const hGroup=node('select'),hGroupLabel=node('label',tr('Groups')),hGroupBox=node('div');hGroupBox.hidden=true;hGroupLabel.append(hGroup);const aGroups=[];
  /** Přidá pouze konkrétní, aktuálně potvrzené členy do návrhu ACL; neuděluje oprávnění ani nespouští GPS. */
  const hGroupAdd=button('Add current group members',()=>{const oGroup=aGroups.find(oItem=>oItem.id===hGroup.value);if(!oGroup)return;const aUsers=oGroup.members.filter(oMember=>oMember.status==='accepted'&&oMember.user!==oGroup.self).map(oMember=>oMember.user);const aNext=[...new Set([...aRecipients,...aUsers])];if(aNext.length>32){hError.textContent=tr('Invalid location sharing settings.');return;}aRecipients.splice(0,aRecipients.length,...aNext);renderRecipients();});
  hGroupBox.append(hGroupLabel,hGroupAdd,node('small',tr('Group selection adds individual recipients. Later membership changes do not change these permissions.')));
  hForm.append(hInfo,hRecipientTitle,hRecipients,hPicker,hAdd,hGroupBox,hModeLabel,hIntervalLabel,node('small',tr('Location sharing works only while the page is visible.')),hError,hSave);fnDialog(tr('Location sharing settings'),hForm);const oPicker=fnPicker(hPicker);renderRecipients();
  try{const oReply=await fnApi('/api/family',{method:'GET',cache:'no-store',signal:AbortSignal.timeout(12000)});if(!hForm.isConnected||bDestroyed)return;for(const oGroup of oReply.items||[]){if(oGroup.status!=='accepted'||!Array.isArray(oGroup.members)||!oGroup.members.some(oMember=>oMember.status==='accepted'&&oMember.user!==oGroup.self))continue;aGroups.push(oGroup);const hOption=node('option',oGroup.name);hOption.value=oGroup.id;hGroup.append(hOption);}if(sGroupId&&aGroups.some(oGroup=>oGroup.id===sGroupId))hGroup.value=sGroupId;hGroupBox.hidden=!aGroups.length;}catch(oError){/* Běžné individuální nastavení zůstává dostupné. */}
 }
 /** Správa vlastních autorizovaných zdrojů; žádná oprávnění jiným účtům. */
 async function openDevices(){if(bDestroyed)return;let oValue;try{oValue=await request('settings');}catch(oError){fnNotify(tr(oError.message));return;}if(!Array.isArray(oValue.devices)||bDestroyed)return;applySettings(oValue);
  const hForm=node('div'),hRows=node('div'),hError=node('p');hForm.className='hc-navigation-form hc-navigation-live-settings';hError.setAttribute('role','alert');
  /** Zobrazí online stav, přesnost a bezpečné odvolání. */
  function renderDevices(){hRows.replaceChildren();for(const oItem of oSettings.devices){const hRow=node('div'),hDetails=node('div',oItem.name+(oItem.id===oDevice.id?' · '+tr('This device'):''));hDetails.append(node('small',tr(oItem.online?'Online':'Offline')+(Number.isFinite(oItem.accuracy)?' · ±'+Math.round(oItem.accuracy)+' m':'')));const hRemove=button('Revoke access',async()=>{if(bBusy)return;bBusy=true;hRemove.disabled=true;try{applySettings(await request('devices/revoke','POST',{id:oItem.id}));renderDevices();}catch(oError){hError.textContent=tr(oError.message);}finally{bBusy=false;hRemove.disabled=false;renderStatus();}});hRow.className='hc-navigation-live-recipient';hRow.append(hDetails,hRemove);hRows.append(hRow);}if(!oSettings.devices.length)hRows.append(node('small',tr('No authorized devices.')));}
  const hAllow=button('Allow this device',async()=>{await allowLocal();renderDevices();hAllow.disabled=deviceAllowed();});hAllow.disabled=deviceAllowed();const hRefresh=button('Refresh',async()=>{if(bBusy)return;try{applySettings(await request('settings'));renderDevices();hAllow.disabled=deviceAllowed();}catch(oError){hError.textContent=tr(oError.message);}});hForm.append(node('p',tr('Only authorized visible devices provide location. The most accurate fresh sample is used.')),hRows,hAllow,hRefresh,hError);fnDialog(tr('My devices'),hForm);renderDevices();
 }
 /** Čerstvý vlastní stav pro akci Moje poloha. Při souběhu čtení použije poslední neexpirovaný výsledek. */
 async function refreshOwn(){if(bDestroyed||document.hidden||bBusy||bPolling||bSampling)return ownPosition();const nBefore=nGeneration;bPolling=true;try{const oValue=await request('settings');if(!bDestroyed&&!document.hidden&&!bBusy&&!bSampling&&nBefore===nGeneration)applySettings(oValue);}catch(oError){setOwnPosition(null);}finally{bPolling=false;}return ownPosition();}
 /** Při skrytí stránky vypne odesílání a odstraní příchozí značky; bez tichého obnovení. */
 function visibility(){if(document.hidden){aIncoming=[];renderIncoming();void stop(false);}else{sPage=randomHex(16);oSettingsRetry.reset();void poll();}}
 /** Při zavření stránky zneplatní tuto relaci; expirace je záložní ochrana. */
 function onPageHide(){void stop(false);}
 document.addEventListener('visibilitychange',visibility);window.addEventListener('pagehide',onPageHide);
 nTimer=setInterval(()=>{if(bDestroyed||document.hidden)return;if(oOwnPosition&&!ownPosition()){setOwnPosition(null);renderStatus();}if(active()||sToken)void sample();if(oIncomingRetry.due()||oSettingsRetry.due())void poll();if(!active()&&!sToken)renderStatus();if(aIncoming.some(oItem=>oItem.localExpiry<=Date.now())){aIncoming=visibleItems();renderIncoming();}},1000);
 renderStatus();renderIncoming();void poll();
 return {toggle,openFamily,openSettings,openDevices,ownPosition,refreshOwn,saveRecipients,renderMarkers,setVisibility(bVisible){hVisibility.checked=!!bVisible;renderMarkers();},active:()=>active()||!!sToken||bStopUnconfirmed,destroy(){bDestroyed=true;clearInterval(nTimer);document.removeEventListener('visibilitychange',visibility);window.removeEventListener('pagehide',onPageHide);void stop(false);hMarkerLayer.remove();}};
};})();
