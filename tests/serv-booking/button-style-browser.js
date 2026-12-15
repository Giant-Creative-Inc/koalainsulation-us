async page=>{
 // Centred flex layout and text-align:center give equivalent label alignment.
 const css=null,rows=[];
 for(const slug of ['dallas','greater-fort-worth'])for(const kind of ['service','sidebar-service','lime-banner','hero','mobile-bar','map','footer','mobile-hero','mobile-footer']){
  await page.setViewportSize({width:kind.startsWith('mobile-')?390:1562,height:1000});const path='/'+slug+(kind==='service'?'/services/batt-insulation-installation':['sidebar-service','lime-banner'].includes(kind)?'/services/spray-foam-insulation':'');const states={};
  for(const host of ['koalainsulation.com','staging.koalainsulation.com']){
   await page.goto('https://'+host+path);await page.mouse.click(8,500);await page.waitForTimeout(1500);if(css&&host.startsWith('staging.'))await page.addStyleTag({content:css});
   const selector=kind==='service'?'#brxe-auhoyj':kind==='sidebar-service'?'#brxe-lingns':kind==='lime-banner'?'#brxe-sgjfrz':kind==='map'?'.zip-shape-map-placeholder':['footer','mobile-footer'].includes(kind)?(host.startsWith('staging.')?'#brxe-vwkulf':'.koala-location-hero__quote'):['hero','mobile-hero'].includes(kind)?(host.startsWith('staging.')?'#brxe-gxvefv':'.koala-location-hero__quote'):'[data-sidebar-open]';
   states[host]=await (['footer','mobile-footer'].includes(kind)&&!host.startsWith('staging.')?page.locator(selector).last():page.locator(selector).first()).evaluate(e=>{const s=getComputedStyle(e);return Object.fromEntries(['color','backgroundColor','borderTopColor','borderTopWidth','borderTopStyle','borderRadius','paddingTop','paddingRight','paddingBottom','paddingLeft','fontFamily','fontSize','fontWeight','lineHeight','letterSpacing','textTransform','textAlign'].map(k=>[k,k==='textAlign'&&/flex/.test(s.display)&&s.justifyContent==='center'?'center':s[k]]));});
  }
  const a=states['koalainsulation.com'],b=states['staging.koalainsulation.com'];rows.push({slug,kind,differences:Object.fromEntries(Object.keys(a).filter(k=>a[k]!==b[k]).map(k=>[k,{live:a[k],staging:b[k]}])),states});
 }
 if(rows.some(r=>Object.keys(r.differences).length))throw Error(JSON.stringify(rows));return rows;
}
