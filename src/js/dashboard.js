/** 2026-12-14 / 1.8.3: odkazy Dashboardu bez načítání souřadnic. Předpony h prvek, s text, a pole, o objekt. */
/** Do předaného hostitele vloží čtyři odkazy v osobním pořadí. Bez návratové hodnoty. */
OCA.Dashboard.register('hc_navigation',async function (hHost) {
    const sApp='hc_navigation',sRoot=OC.generateUrl('/apps/'+sApp);
    const oItems={places:['📍','Places'],tracks:['🛣️','GPS tracks'],photos:['📷','Photos and videos'],people:['👥','People and location']};
    const hGrid=document.createElement('div');
    hGrid.className='hc-navigation-widget';
    hHost.replaceChildren(hGrid);
    for(const [sKey,[sIcon,sTitle]] of Object.entries(oItems)){
        const hLink=document.createElement('a');
        hLink.href=sRoot+'?section='+sKey;
        hLink.textContent=sIcon+'  '+t(sApp,sTitle);
        hLink.dataset.section=sKey;
        hGrid.append(hLink);
    }
    try {
        const oResponse=await fetch(sRoot+'/api/settings/order',{cache:'no-store',headers:{requesttoken:OC.requestToken}});
        if(!oResponse.ok)return;
        const {order:aOrder}=await oResponse.json();
        for(const sKey of aOrder)if(Object.hasOwn(oItems,sKey))hGrid.append(hGrid.querySelector('[data-section="'+sKey+'"]'));
    } catch(oError){/* Při nedostupnosti předvoleb zůstane výchozí pořadí. */}
});
