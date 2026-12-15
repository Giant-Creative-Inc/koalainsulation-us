const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const path = require('node:path');
const handlers = new Map();
const documentListeners = new Map();
const classes = new Set();
const widget = {step:'contact',addEventListener(type, fn){handlers.set(type,fn);}};
const noop=()=>{};
const dialog={addEventListener:noop,open:false};
const root={dataset:{servMode:"sidebar"},querySelector(selector){return selector==='express-booking-widget'?widget:selector==='[data-serv-dialog]'?dialog:{addEventListener:noop,setAttribute:noop};}};
vm.runInNewContext(fs.readFileSync(path.join(__dirname,'../../wp-content/themes/bricks/beanstalk/assets/location-serv-booking.js'),'utf8'),{
 document:{querySelector:()=>root,addEventListener(type,fn,capture){documentListeners.set(type,{fn,capture});},body:{classList:{toggle(name,active){active?classes.add(name):classes.delete(name);}}}},
 window:{matchMedia:()=>({matches:false,addEventListener:noop})}
});
assert.equal(typeof handlers.get('step-change'),'function','Listen to SERV step changes instead of using a fixed panel width');
const step=(value,target=widget)=>handlers.get('step-change')({target,detail:{step:value}});
step('area');assert.equal(classes.has('koala-serv-expanded'),true,'Calculator expands the desktop panel');
step('contact');assert.equal(classes.has('koala-serv-expanded'),false,'Returning to contact restores the compact panel');
step('schedule');assert.equal(classes.has('koala-serv-expanded'),true,'Scheduling stays expanded');
step('done');assert.equal(classes.has('koala-serv-expanded'),false,'Completion restores compact panel');
step('area',{});assert.equal(classes.has('koala-serv-expanded'),false,'Ignore events from other elements');
step(undefined);assert.equal(classes.has('koala-serv-expanded'),false,'Ignore malformed events');
console.log('SERV step-driven panel regression checks passed');
const css=fs.readFileSync(path.join(__dirname,'../../wp-content/themes/bricks/beanstalk/assets/location-serv-booking.css'),'utf8');
assert.doesNotMatch(css,/\.beanstalk-header|\.koala-location-hero|\.koala-location-layout|--koala-content-gutter/,'SERV styles must not restyle header, hero or page sections');

assert.equal(documentListeners.get("click").capture,true,"Capture SERV quote clicks before legacy Bricks sidebar handlers");
