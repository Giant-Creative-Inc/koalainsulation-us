async page=>{
 const css=null,rows=[];
 for(const slug of ['dallas','greater-fort-worth'])for(const view of [{width:1562,height:1800},{width:390,height:1000},{width:390,height:667}]){
 const c=await page.context().browser().newContext({viewport:view,isMobile:view.width<500,hasTouch:view.width<500});const p=await c.newPage();await c.route('**/*',r=>{const q=r.request(),u=q.url();if(u.includes('dfwbook.koalainsulation.com')&&!['GET','HEAD','OPTIONS'].includes(q.method()))return r.abort();if(/google-analytics\.com|googletagmanager\.com|facebook\.com\/tr/.test(u))return r.abort();return r.continue();});
 try{await p.goto('https://staging.koalainsulation.com/'+slug+'/services/batt-insulation-installation');await p.mouse.click(8,500);const reject=p.getByRole('button',{name:'Reject All',exact:true});await reject.waitFor({state:'visible',timeout:2500}).catch(()=>{});if(await reject.isVisible())await reject.click();if(css)await p.addStyleTag({content:css});
 const b=p.locator('#brxe-auhoyj').first();await b.scrollIntoViewIfNeeded();if(view.width<500)await b.tap();else await b.click();await p.locator('express-booking-widget input[name=firstName]').waitFor({timeout:45000});
 const state=await p.locator('[data-serv-dialog]').evaluate(e=>{const r=e.getBoundingClientRect(),w=e.querySelector('express-booking-widget'),card=w.shadowRoot.querySelector('[part=card]');return {height:r.height,width:r.width,top:r.top,bottom:r.bottom,scrollHeight:e.scrollHeight,widgetHeight:w.getBoundingClientRect().height,cardHeight:card.getBoundingClientRect().height,modal:e.matches(':modal'),minHeight:getComputedStyle(card).minHeight};});
 const failures=[];if(view.height===1800&&state.height>=1000)failures.push('Tall viewport popup stretches beyond widget contact content');if(state.width>=view.width||state.top<10||state.bottom>view.height-10)failures.push('Popup needs viewport margins');if(!state.modal)failures.push('Popup not open');await p.locator('[data-estimate-close]').click();rows.push({slug,view,state,failures});
 }catch(e){rows.push({slug,view,error:e.message});}finally{await c.close();}
 }if(rows.some(r=>r.error||r.failures.length))throw Error(JSON.stringify(rows));return rows;
}
