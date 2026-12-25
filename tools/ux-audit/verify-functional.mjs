// Mutating browser checks use their own disposable audit namespace. Capture remains read-only.
import fs from 'node:fs';
import path from 'node:path';
import {createHash} from 'node:crypto';
import {execFileSync} from 'node:child_process';
import {browser,sleep} from './cdp.mjs';import {deliveryFiles,freshGuestCode} from './delivery.mjs';
const root=process.cwd(),arg=process.argv.find(a=>a.startsWith('--output='));if(!arg)throw Error('--output required');
const output=path.resolve(arg.slice(9));if(!output.startsWith(path.join(root,'UX-Reviews')+path.sep))throw Error('Ignored review output required');fs.mkdirSync(output,{recursive:true});
const php=(...args)=>execFileSync('php',['-d','xdebug.mode=off','tools/ux-audit/fixture.php',...args],{encoding:'utf8',windowsHide:true});
const context=JSON.parse(php('context'));
if(!['ux-audit-m7-5b-functional','ux-audit-m7-5efg'].some(n=>context.privateRoot.replaceAll('\\','/').endsWith('/'+n)))throw Error('Use the separate ux-audit-m7-5b-functional private namespace for mutating checks');
const routing=JSON.parse(fs.readFileSync(path.join(context.privateRoot,'routing-state.private.json')));
const assertRouting=()=>{if(createHash('sha256').update(fs.readFileSync(path.join(process.env.LOCALAPPDATA,'HorseLane/application.php'))).digest('hex')!==routing.activeHash)throw Error('Isolated routing changed');};
let checks=0;const outcomes=[];const check=(value,label)=>{checks++;if(!value)throw Error(label);};
const b=await browser({actions:['confirm','book','cancel','withdraw','notes','save']});
async function navigate(p,url){assertRouting();await p.navigate(url);check(p.state.environment==='test','Expected isolated HTTPS test environment');}
async function settled(p,previous){for(let i=0;i<150;i++){if(p.state.documents>previous&&await p.evaluate('document.readyState==="complete"')){await sleep(120);return;}await sleep(80);}throw Error('Form response did not finish');}
async function submit(p,action,values={}){
 assertRouting();const previous=p.state.documents;
 const submitted=await p.evaluate(`(()=>{const f=document.querySelector('main input[name="action"][value="${action}"]')?.form||(${JSON.stringify(action)}==='login'?document.querySelector('form'):null);if(!f)return false;for(const [name,value]of Object.entries(${JSON.stringify(values)})){const cs=[...f.elements].filter(c=>c.name===name);if(!cs.length)throw Error('Missing form control');for(const c of cs){if(['checkbox','radio'].includes(c.type))c.checked=Array.isArray(value)?value.includes(c.value):!!value;else c.value=String(value);c.dispatchEvent(new Event('change',{bubbles:true}));}}f.requestSubmit();return true})()`);
 check(submitted,'Actual '+action+' form exists');await settled(p,previous);check(p.state.errors===0,'No application JavaScript exception after '+action);
}
async function login(p,surface,role){const a=context.accounts[role];await navigate(p,'https://'+surface+'.horselane.test/index.php/account/login');await submit(p,'login',{email:a.email,password:a.password});check(!await p.evaluate('location.pathname.endsWith("/login")'),'Synthetic sign-in completed');}
async function verifyGuest(p,email){const directory=path.join(context.privateRoot,'delivery'),beforeDelivery=deliveryFiles(directory);await submit(p,'guest-request',{...context.guest,email,responsible:true});check(p.state.status===200&&await p.evaluate('!!document.querySelector("main [name=code]")'),'Normal verification redirect rendered');await submit(p,'guest-verify',{code:freshGuestCode(directory,beforeDelivery,email)});check(p.state.status===200&&!await p.evaluate('!!document.querySelector("main [name=code]")'),'Normal guest verification completed');}
const url=(surface,route,values)=>'https://'+surface+'.horselane.test/index.php/'+route+'?'+new URLSearchParams(values);
async function saveScreenshot(p,name){const text=await p.evaluate('document.body.innerText');check(!/\b[a-f0-9]{48,}\b/i.test(text),'No visible secret in functional evidence');await p.evaluate('document.fonts.ready.then(()=>true)');const im=await p.send('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});fs.writeFileSync(path.join(output,name+'.png'),Buffer.from(im.data,'base64'));}
try{
 for(const [device,width,height]of [['desktop',1440,900],['mobile',390,844]]){
  const guest=await b.page(await b.context());await guest.send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:device==='mobile'});
  await navigate(guest,url('book','events',{organisation:context.refs.club,section:'events',view:'detail',id:context.refs.event}));check(guest.state.status===200,'Published show opens anonymously');
  const enter=await guest.evaluate('[...document.querySelectorAll("main a")].find(a=>a.href.includes("view=enter"))?.href');check(enter,'Actual show entry link exists');await navigate(guest,enter);
  await verifyGuest(guest,context.guest.email.replace('-guest@','-event-'+device+'@'));
  await submit(guest,'quote',{'selections[0][selected]':true,'selections[0][horse_name]':device==='mobile'?'Pippin':'Clover',responsible:true});check(guest.state.status===200&&await guest.evaluate('document.body.innerText.includes("Review entries")'),'Populated event review');await saveScreenshot(guest,'event-'+device+'-review');
  await submit(guest,'confirm',{terms:true});check(guest.state.status===200&&await guest.evaluate('location.search.includes("section=order")'),'Valid isolated guest entry submitted');const orderUrl=await guest.evaluate('location.href');
  const participation=await guest.evaluate('[...document.querySelectorAll("main a")].find(a=>a.href.includes("section=participation"))?.href');check(participation,'Own participation link exists');await navigate(guest,participation);check(guest.state.status===200&&await guest.evaluate('document.body.innerText.includes("Your entry")'),'Own participation details render');
  await navigate(guest,url('book','events',{organisation:context.refs.club,section:'items',view:'new',event:context.refs.event}));check(guest.state.status===403,'Verified guest has no management access');
  await navigate(guest,orderUrl);await submit(guest,'withdraw');check(guest.state.status===200&&await guest.evaluate('document.body.innerText.includes("Cancelled")'),'Synthetic event withdrawal retained');await guest.close();
  for(const surface of ['my','app','book']){
   const p=await b.page(await b.context());await p.send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:device==='mobile'});
   if(surface!=='book')await login(p,surface,surface==='app'?'owner':'personal');
   const route=surface==='book'?'hire':'account/bookings';const values={organisation:context.refs.yard,facility:context.refs.facility,date:context.refs.date,view:'availability'};if(surface==='app')values.contact=context.refs.contact;
   await navigate(p,url(surface,route,values));const keys=await p.evaluate('[...document.querySelectorAll("main input[name=\\"slots[]\\"]:not(:disabled)")].slice(0,2).map(c=>c.value)');check(keys.length===2,'Two actual available periods');await submit(p,'quote',{'slots[]':keys});
   if(surface==='book'){await verifyGuest(p,context.guest.email.replace('-guest@','-hire-'+device+'@'));check(await p.evaluate('document.querySelectorAll("main input[name=\\"slots[]\\"]:checked").length===2'),'Chosen periods survive guest verification');await submit(p,'quote',{'slots[]':keys});}
   check(p.state.status===200&&await p.evaluate('document.body.innerText.includes("Review your booking")'),'Booking review reached');check(await p.evaluate('document.body.innerText.includes("Total £36.00")&&document.body.innerText.includes("120 minutes")'),'Correct periods and £36 total');check(!await p.evaluate('/Maximum riders:\\s*$/m.test(document.querySelector("main").innerText)'),'No blank maximum-riders label');check(await p.evaluate('document.body.innerText.includes("first booking here")'),'Approval requirements shown');await saveScreenshot(p,surface+'-'+device+'-booking-review');
   const cancel=await p.evaluate('[...document.querySelectorAll("main input[name=action][value=book]")][0].form.querySelector("a").href');await navigate(p,cancel);check(p.state.status===200,'Review Cancel returns to availability');await submit(p,'quote',{'slots[]':keys});
   const original=await p.evaluate('(()=>{const f=document.querySelector("main input[name=action][value=book]").form;return {url:f.getAttribute("action"),values:[...new FormData(f)]}})()');original.values=original.values.map(([k,v])=>[k,k==='notes'?'M7.5B isolated browser verification':v]);
   const invalid=await p.evaluate(`fetch(${JSON.stringify(original.url)},{method:'POST',body:new URLSearchParams(${JSON.stringify(original.values.map(([k,v])=>[k,k==='quote_hash'?'invalid':v]))})}).then(async r=>({status:r.status,text:await r.text()}))`);check(invalid.status===422,'Server rejects an invalid quote');
   await submit(p,'book',{notes:'M7.5B isolated browser verification'});check(p.state.status===200&&await p.evaluate('document.body.innerText.includes("Awaiting approval")'),'Booking submitted with required pending approval');const detailUrl=await p.evaluate('location.href');
   const duplicate=await p.evaluate(`fetch(${JSON.stringify(original.url)},{method:'POST',body:new URLSearchParams(${JSON.stringify(original.values)})}).then(r=>({status:r.status,url:r.url}))`);check(duplicate.status===200&&duplicate.url===detailUrl,'Repeated operation returns the same booking');
   const edit=await p.evaluate('[...document.querySelectorAll("main a")].find(a=>a.href.includes("view=edit"))?.href');await navigate(p,edit);await submit(p,'notes',{notes:'Updated synthetic booking note'});check(p.state.status===200&&await p.evaluate('document.body.innerText.includes("Updated synthetic booking note")'),'Booking note saved');
   await submit(p,'cancel');check(p.state.status===200&&await p.evaluate('document.body.innerText.includes("Cancelled")'),'Booking cancelled');check(p.state.errors===0,'No relevant uncaught JavaScript exceptions');await p.close();
  }
  for(const surface of ['my','app']){
   const p=await b.page(await b.context());await p.send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:device==='mobile'});await login(p,surface,surface==='app'?'owner':'personal');const query={section:'appointments',kind:'appointment',view:'edit',id:context.refs[surface==='app'?'yard-appointment':'appointment'],horse:context.refs[surface==='app'?'yardHorse':'horse']};if(surface==='app'){query.organisation=context.refs.yard;query.location=context.refs.site;}await navigate(p,url(surface,'account/care',query));check(p.state.status===200,'Populated appointment edit renders');await submit(p,'save',{notes:'Synthetic M7.5B edit verification',participants:'Maya and Jamie'});check(p.state.status===200&&await p.evaluate('document.body.innerText.includes("Maya and Jamie")'),'Actual appointment save retains participant text');await p.close();
  }
  outcomes.push({device,width,height,passed:true});
 }
 fs.writeFileSync(path.join(output,'functional-verification.json'),JSON.stringify({success:true,checks,outcomes,verifiedAt:new Date().toISOString(),method:'Actual local HTTPS headless normal forms, verification redirect, isolated entry/booking writes and negative checks. Separate disposable namespace; no manual UAT records.'},null,2));console.log(JSON.stringify({functionalVerified:true,checks,outcomes}));
}catch(error){fs.writeFileSync(path.join(output,'functional-verification.json'),JSON.stringify({success:false,checks,outcomes,error:String(error.message).replace(/[a-f0-9]{32,}/gi,'[redacted]')},null,2));throw error;}finally{await b.close();}
