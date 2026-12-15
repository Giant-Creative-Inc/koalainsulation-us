const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const vm=require('node:vm');
const source=fs.readFileSync(path.join(__dirname,'../../wp-content/themes/bricks/beanstalk/assets/location-serv-booking.js'),'utf8');
function click(actions,{parentActions,rootPresent=true,nativeId,legacyClass=false,sidebarChild=false}={}){
 const listeners={};let opened=0,prevented=false,stopped=false;
 const noop=()=>{};
 const node=value=>({getAttribute:()=>typeof value==='string'?value:JSON.stringify(value),parentElement:null});
 const action=node(actions);action.querySelector=()=>sidebarChild?action:null;
 if(parentActions){const parent=node(parentActions);action.parentElement={closest:()=>parent};}
 const target={closest(selector){if(legacyClass&&selector.split(',').map(s=>s.trim()).includes('.location-quote-btn'))return action;if(nativeId&&selector.split(',').map(s=>s.trim()).includes('#'+nativeId))return action;if(sidebarChild&&selector.split(',').map(s=>s.trim()).includes('.btn-white'))return action;return selector==='[data-interactions]'?action:null;}};
 const dialog={open:false,classList:{add:noop,remove:noop},addEventListener:noop,showModal(){this.open=true;opened++;},close(){this.open=false;}};
 const widget={addEventListener:noop};
 const root={dataset:{servMode:'popup'},querySelector(s){return s==='express-booking-widget'?widget:s==='[data-serv-dialog]'?dialog:{addEventListener:noop,setAttribute:noop};}};
 vm.runInNewContext(source,{window:{matchMedia:()=>({matches:false,addEventListener:noop})},document:{querySelector:()=>rootPresent?root:null,addEventListener(t,fn){listeners[t]=fn;},body:{classList:{add:noop,remove:noop,toggle:noop}},createElement:()=>({dataset:{},remove:noop}),head:{append:noop}}});
 listeners.click?.({target,preventDefault(){prevented=true;},stopPropagation(){stopped=true;}});
 return {opened,prevented,stopped};
}
const quote={trigger:'click',action:'show',target:'popup',templateId:'4865'};
assert.deepEqual(click([quote]),{opened:1,prevented:true,stopped:true},'Hardcoded PHP-template quote controls must open SERV');
assert.equal(click([{...quote,templateId:4865}]).opened,1,'Accept numeric Bricks template IDs');
assert.equal(click([{trigger:'load',action:'startAnimation'}],{parentActions:[quote]}).opened,1,'Find a quote interaction on an ancestor of the clicked element');
assert.deepEqual(click([{...quote,templateId:'62511'}]),{opened:0,prevented:false,stopped:false},'Do not intercept another popup');
assert.equal(click([{...quote,action:'hide'}]).opened,0,'Do not treat close actions as quote openers');
assert.equal(click('not json').opened,0,'Ignore malformed interactions');
assert.equal(click([quote],{rootPresent:false}).opened,0,'Do not intercept anything without the scoped SERV shell');

for(const nativeId of ['get-estimate-btn','get-estimate-btn1','get-estimate-btn2','service-detail-est-btn'])assert.equal(click([],{nativeId}).opened,1,'Route known local estimate controls to SERV: '+nativeId);
assert.equal(click([],{nativeId:'find-location'}).opened,0,'Keep location-changing controls unchanged');

assert.equal(click([],{legacyClass:true}).opened,1,'Legacy location estimate links must open SERV');
assert.equal(click([],{legacyClass:true,rootPresent:false}).opened,0,'Legacy links must remain untouched outside the scoped staging integration');

assert.equal(click([],{sidebarChild:true}).opened,1,'Clicking legacy quote button padding must open SERV');
assert.equal(click([{trigger:'load',action:'startAnimation'}],{sidebarChild:true}).opened,1,'Animation interactions must not block a sidebar quote button');
assert.equal(click([{...quote,templateId:'62511'}],{sidebarChild:true}).opened,0,'Preserve another popup even when it contains a sidebar-styled label');

console.log('Inline estimate trigger regression checks passed');
