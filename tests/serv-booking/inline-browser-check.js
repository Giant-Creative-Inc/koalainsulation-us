// Playwright CLI callback: actual hero, content and footer estimate controls.
async page=>{
 const results=[];
 for(const mobile of [false,true]){
  const c=await page.context().browser().newContext({viewport:{width:mobile?390:1562,height:1000},isMobile:mobile,hasTouch:mobile});
  try{
   await c.route('**/*',r=>{const q=r.request(),u=q.url();if((u.includes('dfwbook.koalainsulation.com')&&!['GET','HEAD','OPTIONS'].includes(q.method()))||/google-analytics\.com|googletagmanager\.com|facebook\.com\/tr/.test(u))return r.abort();return r.continue();});
   const p=await c.newPage();p.setDefaultTimeout(12000);let consentChecked=false;
   for(const path of ['/greater-fort-worth/services/batt-insulation-installation','/dallas/services/batt-insulation-installation','/greater-fort-worth/services/air-sealing-service','/dallas/services/air-sealing-service']){
    await p.goto('https://staging.koalainsulation.com'+path,{waitUntil:'domcontentloaded'});await p.mouse.click(10,500);
    const reject=p.getByRole('button',{name:'Reject All',exact:true});if(!consentChecked){await reject.waitFor({state:'visible',timeout:3500}).catch(()=>{});consentChecked=true;}if(await reject.isVisible())await reject.click();
    const candidates=await p.locator('#brx-content [data-interactions],#brx-content [data-serv-open],#brx-content #get-estimate-btn1,#brx-content #get-estimate-btn2,#brx-content #service-detail-est-btn').elementHandles();
    let checked=0;
    for(const button of candidates){
     const relevant=await button.evaluate(e=>{let raw=false;try{raw=JSON.parse(e.getAttribute('data-interactions')||'[]').some(a=>a.trigger==='click'&&a.action==='show'&&a.target==='popup'&&String(a.templateId)==='4865');}catch{}return (raw||e.hasAttribute('data-serv-open')||['get-estimate-btn1','get-estimate-btn2','service-detail-est-btn'].includes(e.id))&&!!e.getClientRects().length&&getComputedStyle(e).visibility!=='hidden';});
     if(!relevant)continue;
     await button.evaluate(e=>e.scrollIntoView({block:'center'}));if(mobile)await button.tap();else await button.click();
     try {await p.waitForFunction(()=>document.querySelector('[data-serv-dialog]')?.matches(':modal'));} catch(e) {throw Error('Inline control failed '+path+' mobile='+mobile+' button='+await button.evaluate(e=>e.outerHTML.slice(0,450))+' '+e.message);}
     await p.locator('express-booking-widget input[name=firstName]').waitFor({timeout:20000});
     if(await p.locator('#gform_13').count())throw Error('Old form found '+path);
     const fits=await p.locator('express-booking-widget').evaluate(e=>[...e.shadowRoot.querySelectorAll('input')].every(i=>{const r=i.getBoundingClientRect();return r.left>=0&&r.right<=innerWidth+1}));
     if(!fits)throw Error('Fields overflow '+path);
     checked++;
     if(path==='/greater-fort-worth/services/batt-insulation-installation'&&checked===2)await p.screenshot({path:'output/playwright/serv-inline-batt-'+(mobile?'mobile':'desktop')+'.png'});
     await p.locator('[data-estimate-close]').click();if(await p.locator('[data-serv-dialog]').evaluate(e=>e.matches(':modal')))throw Error('Close failed');
    }
    if(!checked)throw Error('No in-page controls checked '+path);
    results.push({path,mobile,inlineButtonsChecked:checked,serv:true,oldForm:false});
   }
  }finally{await c.close();}
 }
 return results;
}
