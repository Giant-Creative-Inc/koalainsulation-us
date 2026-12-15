// Playwright CLI run-code callback; run against the isolated staging QA browser.
async page=>{
 const rows=[];
 await page.route('**/*',r=>{const q=r.request(),u=q.url();if((u.includes('dfwbook.koalainsulation.com')&&!['GET','HEAD','OPTIONS'].includes(q.method()))||/google-analytics\.com|googletagmanager\.com|facebook\.com\/tr/.test(u))return r.abort();return r.continue();});
 for(const slug of ['dallas','greater-fort-worth']){
  await page.setViewportSize({width:1651,height:1000});
  await page.goto('https://staging.koalainsulation.com/'+slug,{waitUntil:'domcontentloaded'});
  const reject=page.getByRole('button',{name:'Reject All',exact:true});await reject.waitFor({state:'visible',timeout:3000}).catch(()=>{});if(await reject.isVisible())await reject.click();
  await page.locator('express-booking-widget input[name=firstName]').waitFor({timeout:30000});
  for(const label of ['Resources','Services']){
   const toggle=page.locator('#brx-header .brx-submenu-toggle').filter({hasText:label}).first();await toggle.hover();
   await toggle.locator('..').locator('.brx-dropdown-content a:visible').first().waitFor({timeout:7000});
   const state=await toggle.evaluate(el=>{
    const menu=el.parentElement.querySelector('.brx-dropdown-content');const panel=document.querySelector('[data-serv-dialog]').getBoundingClientRect();
    const links=[...menu.querySelectorAll('a')].filter(a=>a.getClientRects().length&&getComputedStyle(a).visibility!=='hidden');
    return {links:links.map(a=>{const r=a.getBoundingClientRect();const x=Math.min(innerWidth-8,r.right-8),y=r.top+r.height/2;const hit=document.elementFromPoint(x,y);return {text:a.textContent.trim(),overlapsSidebar:x>panel.left,visible:a===hit||a.contains(hit)};}),sidebarZ:getComputedStyle(document.querySelector('[data-serv-dialog]')).zIndex,headerZ:getComputedStyle(document.querySelector('#brx-header')).zIndex};
   });
   if(!state.links.length||state.links.some(a=>!a.visible))throw Error('Dropdown still covered '+JSON.stringify({slug,label,...state}));
   if(label==='Resources')await page.screenshot({path:'output/playwright/serv-dropdown-'+slug+'.png'});
   rows.push({slug,label,...state});await page.mouse.move(10,800);
   await toggle.locator('..').locator('.brx-dropdown-content').waitFor({state:'hidden',timeout:7000}).catch(()=>{});
  }
  await page.locator('express-booking-widget input[name=firstName]').click();
  await page.locator('#brx-content [data-serv-open]:visible').first().click();
  await page.waitForFunction(()=>document.querySelector('[data-serv-dialog]')?.matches(':modal'));
  await page.locator('[data-estimate-close]').click();
  await page.setViewportSize({width:390,height:1000});await page.locator('[data-sidebar-open]').click();
  await page.waitForFunction(()=>document.querySelector('[data-serv-dialog]')?.matches(':modal'));
  await page.locator('express-booking-widget input[name=firstName]').waitFor({state:'visible'});
  await page.locator('[data-estimate-close]').click();
  rows.push({slug,desktopPopup:true,mobilePopup:true});
 }
 return rows;
}
