const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path'),vm=require('node:vm');
const source=fs.readFileSync(path.join(__dirname,'../../wp-content/themes/bricks/beanstalk/assets/location-serv-booking.js'),'utf8');
function trial(mode,desktop){
 const events={},rootClasses=new Set(),bodyClasses=new Set(),attributes={};let modalCalls=0,focus=0;const noop=()=>{};
 const classes=set=>({add:k=>set.add(k),remove:k=>set.delete(k),toggle(k,on){on?set.add(k):set.delete(k);}});
 const insideNode={closest:()=>null};
 const dialog={contains:n=>n===insideNode,open:false,classList:classes(new Set()),addEventListener:noop,show(){this.open=true;},showModal(){this.open=true;modalCalls++;},close(){this.open=false;}};
 const widget={addEventListener:noop,shadowRoot:{querySelector:()=>({focus:noop})}};
 const trigger={setAttribute:(k,v)=>attributes[k]=v};const close={addEventListener:(t,fn)=>events.close=fn};
 const root={dataset:{servMode:mode},classList:classes(rootClasses),querySelector(s){return s==='express-booking-widget'?widget:s==='[data-serv-dialog]'?dialog:s==='[data-sidebar-open]'?trigger:s==='[data-estimate-close]'?close:{};}};
 const media={matches:desktop,addEventListener:(t,fn)=>events.resize=fn};const target={closest:()=>target,isConnected:true,focus(){focus++;}};
 vm.runInNewContext(source,{window:{matchMedia:()=>media},document:{querySelector:()=>root,addEventListener:(t,fn)=>events[t]=fn,body:{classList:classes(bodyClasses)},createElement:()=>({dataset:{}}),head:{append:noop}}});
 return {click:()=>events.click({target,preventDefault:noop,stopPropagation:noop}),outsideClick(inside=false){let prevented=false,stopped=false;events.click({target:inside?insideNode:{closest:()=>null},preventDefault(){prevented=true;},stopPropagation(){stopped=true;}});return {prevented,stopped};},close:()=>events.close(),escape:()=>events.keydown?.({key:'Escape',preventDefault:noop}),resize(value){media.matches=value;events.resize();},rootClasses,bodyClasses,dialog,attributes,get modals(){return modalCalls;},get focus(){return focus;}};
}
let t=trial('sidebar',true);t.click();assert.equal(t.modals,0,'A visible desktop sidebar must expand without opening a modal');assert(t.rootClasses.has('is-expanded'));assert(t.dialog.open);assert(!t.bodyClasses.has('koala-serv-modal-open'));t.close();assert(!t.rootClasses.has('is-expanded'));assert(t.dialog.open,'Closing expansion keeps the original rail visible');assert.equal(t.focus,1);
t.click();t.escape();assert(!t.rootClasses.has('is-expanded'),'Escape collapses expanded sidebar');t.click();t.resize(false);assert(!t.rootClasses.has('is-expanded'));assert(!t.dialog.open);t.click();assert.equal(t.modals,1,'Mobile still uses a popup');
t=trial('popup',true);t.click();assert.equal(t.modals,1,'Desktop pages without a sidebar still use the popup');
t=trial('sidebar',true);t.click();t.outsideClick(true);assert(t.rootClasses.has('is-expanded'),'Clicks within the widget must keep it expanded');assert.deepEqual(t.outsideClick(),{prevented:false,stopped:false},'Outside clicks must keep their normal page action');assert(!t.rootClasses.has('is-expanded'),'Outside click must collapse the rail');assert(t.dialog.open);assert.equal(t.focus,0,'Outside click must not steal focus back to the quote trigger');
console.log('Desktop sidebar expansion regression checks passed');
