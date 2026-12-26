import {presentationSample,requirementsFor} from './presentation.mjs';
import fs from 'node:fs';
import path from 'node:path';
import {fileURLToPath} from 'node:url';
import {execFileSync} from 'node:child_process';
import {createHash} from 'node:crypto';
import {browser,sleep} from './cdp.mjs';
import {deliveryFiles,freshGuestCode} from './delivery.mjs';
import {inventory,viewports} from './inventory.mjs';
import {catalogue} from './report.mjs';
import {compare} from './compare.mjs';
import {contrastSample,functionalSample,captureSelector} from './metrics.mjs';
const root=path.resolve(path.dirname(fileURLToPath(import.meta.url)),'../..');
const args=Object.fromEntries(process.argv.slice(2).map(s=>{const i=s.indexOf('=');return i<0?[s.replace(/^--/,''),true]:[s.slice(0,i).replace(/^--/,''),s.slice(i+1)];}));
const sha=b=>createHash('sha256').update(b).digest('hex');
const output=path.resolve(String(args.output||path.join(root,'UX-Reviews','review-'+new Date().toISOString().replace(/[:.]/g,'-'))));
if(output.toLowerCase().includes(path.sep+'public'+path.sep)||!path.isAbsolute(output))throw Error('Non-public absolute output required');
if(output===root||output.startsWith(root+path.sep)&&!output.startsWith(path.join(root,'UX-Reviews')+path.sep))throw Error('Inside the checkout, output must be in ignored UX-Reviews subdirectories');
if(fs.existsSync(output)&&fs.readdirSync(output).length&&!fs.existsSync(path.join(output,'manifest.json')))throw Error('Refuse to write into an unrelated nonempty directory');
if(fs.existsSync(path.join(output,'accepted-baseline.json')))throw Error('Accepted baseline is immutable; choose a fresh output directory');
fs.mkdirSync(output,{recursive:true});
const json=(file,value)=>fs.writeFileSync(path.join(output,file),JSON.stringify(value,null,2));
const php=(...commands)=>execFileSync('php',['-d','xdebug.mode=off',path.join(root,'tools/ux-audit/fixture.php'),...commands],{cwd:root,encoding:'utf8',windowsHide:true,env:{...process.env,XDEBUG_MODE:'off'}});
const media=(...commands)=>JSON.parse(execFileSync('php',['-d','xdebug.mode=off',path.join(root,'tools/ux-audit/media.php'),...commands],{cwd:root,encoding:'utf8',windowsHide:true,env:{...process.env,XDEBUG_MODE:'off'}}));
const all=inventory();
// Further significant design variations; each is a scenario, not another database-record screen.
all.find(s=>s.id==='my.horses.list').variants=[{id:'many'},{id:'single',role:'single'},{id:'empty',role:'empty'}];
all.find(s=>s.id==='my.horses.detail').variants=[{id:'landscape'},{id:'portrait',replace:{horse:'personal-horse-1'}},{id:'missing-photo',replace:{horse:'personal-horse-2'}},{id:'long-name',role:'owner',replace:{horse:'owner-horse-2'}}];
all.find(s=>s.id==='app.dashboard').variants.find(v=>v.id==='restricted-staff').expectedStatus=200;
all.find(s=>s.id==='my.horses.shared').variants=[{id:'default'},{id:'authorised-carer',role:'carer'}];
all.find(s=>s.id==='app.livery.horses').variants=[{id:'default'},{id:'empty-yard',role:'new-yard',path:'/index.php/account/livery?organisation={new-yard}&view=horses'}];
for(const s of all){if(s.portal==='app'&&s.path.includes('kind=provider'))s.path=s.path.replace('{provider}','{app-provider}');if(s.portal==='app'&&s.path.includes('participant='))s.path=s.path.replace('{participant}','{yard-participant}');}
if(!args.catalogue)json('inventory.json',{schemaVersion:1,screens:all});
const sourceFiles=execFileSync('git',['ls-files','src/Http','src/Core/Application.php','views','tests/Http','tests/Integration'],{cwd:root,encoding:'utf8',windowsHide:true}).trim().split(/\r?\n/).filter(Boolean);
const ledger=sourceFiles.map(file=>({file,sha256:sha(fs.readFileSync(path.join(root,file)))}));
const contracts=[];for(const file of sourceFiles.filter(f=>f.startsWith('src/Http/'))){const text=fs.readFileSync(path.join(root,file),'utf8');for(const expression of [/in_array\(\$(mode|section|page|kind),\s*\[([^\]]+)\]/g,/\$(pages|screens)\s*=\s*\[([^\]]+)\]/g])for(const m of text.matchAll(expression)){contracts.push({source:file,selector:m[1],values:[...m[2].matchAll(/'([^']+)'/g)].map(x=>x[1])});}}
if(!args.catalogue)json('source-ledger.json',{files:ledger,contracts,method:'Route/controller allowlists, templates, navigation and functional test source inventory. Changes are review candidates, not automatically classified screens.'});
let manifest=fs.existsSync(path.join(output,'manifest.json'))?JSON.parse(fs.readFileSync(path.join(output,'manifest.json'),'utf8')):null;
const previous=manifest;
const appFiles=execFileSync('git',['ls-files','src','views','assets','public/my/index.php','public/app/index.php','public/book/index.php','public/admin/index.php'],{cwd:root,encoding:'utf8',windowsHide:true}).trim().split(/\r?\n/).filter(Boolean);
const appDigest=sha(appFiles.map(f=>f+' '+sha(fs.readFileSync(path.join(root,f)))).join('\n'));
manifest={schemaVersion:1,baselineState:'candidate — owner visual review pending',startedAt:new Date().toISOString(),version:{head:execFileSync('git',['rev-parse','HEAD'],{cwd:root,encoding:'utf8',windowsHide:true}).trim(),applicationDigest:appDigest},sourceDigest:sha(JSON.stringify(ledger)),screens:all,captures:previous?.captures||[],settings:{viewports,deviceScaleFactor:1,reducedMotion:true,fonts:'wait for document.fonts.ready',images:'native lazy loading by scrolling; decode wait',masking:'none',pixelTolerance:16,season:'Actual application-selected season; no clock/image/DOM override',data:'Isolated synthetic test fixture dataset; no manual UAT data'},selection:{portal:args.portal||null,area:args.area||null,screen:args.screen||null,viewport:args.viewport||null,failedOnly:!!args['failed-only']}};
manifest.runs=previous?.runs||[];
manifest.milestone=args.milestone||previous?.milestone||'M7.5A';if(!/^M\d+(?:\.\d+)?[A-Z]?$/.test(manifest.milestone))throw Error('Invalid milestone label');
manifest.startedAt=previous?.startedAt||manifest.startedAt;
manifest.selection.themeOnly=!!args['theme-only'];
if(args.catalogue){if(!previous)throw Error('Existing manifest required to regenerate');if(args.baseline){compare(output,previous,args.baseline);json('manifest.json',previous);}await catalogue(output,previous,args);console.log('Catalogue regenerated from existing captures.');process.exit(0);}
if(args.inventory){if(previous?.captures?.length)throw Error('Use a fresh output directory for inventory-only generation');manifest.captures=[];json('manifest.json',manifest);await catalogue(output,manifest,args);console.log('Inventory ready: '+all.length+' entries.');process.exit(0);}
const context=JSON.parse(php('context')); // Credentials stay in process memory, never exported or logged.
const routing=JSON.parse(fs.readFileSync(path.join(context.privateRoot,'routing-state.private.json'),'utf8'));
const appConfig=path.join(process.env.LOCALAPPDATA,'HorseLane/application.php');
const assertRouting=()=>{if(sha(fs.readFileSync(appConfig))!==routing.activeHash)throw Error('Isolated routing changed; capture aborted to protect UAT data');};assertRouting();
if(args.focused){if(!args.screen)throw Error('Focused review requires explicit screen IDs');const selected=new Set(args.screen.split(','));manifest.screens=all.filter(s=>selected.has(s.id));manifest.settings.coverageScope='Focused changed E–G surfaces only; unchanged designs remain in their preserved prior catalogue. Not an application-wide recapture or promoted baseline.';}
let jobs=[];
for(const screen of all){if(args.portal&&screen.portal!==args.portal||args.area&&screen.area!==args.area||args.screen&&!args.screen.split(',').includes(screen.id))continue;for(const variant of screen.variants||[{id:'default'}])jobs.push({screen,variant});}
if(!args.screen&&!args['failed-only'])for(const tone of ['original','meadow','saddle','pine'])for(const id of ['my.home','my.horses.list','my.diary.new','app.bookings.list']){const screen=all.find(s=>s.id===id);if(args.portal&&screen.portal!==args.portal||args.area&&screen.area!==args.area)continue;jobs.push({screen,variant:{id:'theme-'+tone,role:'owner',theme:tone,replace:{horse:'ownerHorse'}}});}
if(args['theme-only']){jobs=[];for(const tone of ['oak-gold','original','meadow','saddle','pine'])for(const id of ['my.home','my.horses.list','my.diary.new','app.bookings.list'])jobs.push({screen:all.find(s=>s.id===id),variant:{id:'theme-'+tone,role:'owner',theme:tone,replace:{horse:'ownerHorse'}}});for(const vision of ['deuteranopia','achromatopsia'])jobs.push({screen:all.find(s=>s.id==='app.bookings.list'),variant:{id:'vision-'+vision,role:'owner',vision}});}
if(args['failed-only']){if(!previous)throw Error('Existing capture manifest required for failed-only');const keys=new Set(previous.captures.filter(c=>c.status!=='captured').map(c=>c.screenId+'|'+c.variantId));jobs=jobs.filter(j=>keys.has(j.screen.id+'|'+j.variant.id));}
const devices=args.viewport?[args.viewport]:['desktop','mobile','tablet','small'];if(devices.some(d=>!viewports[d]))throw Error('Unknown viewport');
let browserInstance;const started=Date.now();let processed=0;
function save(){json('manifest.json',manifest);}
function upsert(c){const index=manifest.captures.findIndex(x=>x.key===c.key);if(index<0)manifest.captures.push(c);else manifest.captures[index]=c;}
function resolve(template,replace={}){const missing=[];const value=template.replace(/\{([A-Za-z0-9-]+)\}/g,(_,key)=>{const ref=replace[key]||key;const value=context.refs[ref];if(value===undefined||value===null){missing.push(ref);return ''; }return encodeURIComponent(String(value));});return {value,missing};}
const contexts=new Map();
async function guestAccess(page,host,resolved,verify){
 const guest=context.guest;if(!guest)throw Error('Synthetic guest fixture unavailable');
 const target=new URL(host+resolved);target.searchParams.set('view',target.pathname.endsWith('/events')?'enter':'guest');if(target.pathname.endsWith('/events')){target.searchParams.set('section','events');target.searchParams.set('id',context.refs.event);target.searchParams.delete('event');}await page.navigate(target.href);
 if(page.state.environment!=='test')throw Error('Guest capture requires the isolated test environment');
 const deliveryDirectory=path.join(context.privateRoot,'delivery'),beforeDelivery=deliveryFiles(deliveryDirectory);
 const requested=await page.evaluate('(()=>{const f=document.querySelector("main [name=action][value=guest-request]")?.form;if(!f)return false;const values='+JSON.stringify(guest)+';for(const [name,value] of Object.entries(values)){const c=f.querySelector("[name="+name+"]");if(c)c.value=value;}const responsible=f.querySelector("[name=responsible]");if(responsible)responsible.checked=true;f.requestSubmit();return true;})()');if(!requested)throw Error('Guest request form unavailable');
 for(let i=0;i<70;i++){await sleep(80);if(await page.evaluate('document.readyState==="complete"&&!!document.querySelector("main [name=code]")'))break;}
 if(!await page.evaluate('!!document.querySelector("main [name=code]")'))throw Error('Guest verification challenge not reached (HTTP '+page.state.status+'); actual request/redirect workflow retained');
 if(!verify)return;
 const code=freshGuestCode(deliveryDirectory,beforeDelivery,guest.email);
 await page.evaluate('(()=>{const c=document.querySelector("main [name=code]");c.value='+JSON.stringify(code)+';c.form.requestSubmit()})()');
 for(let i=0;i<70;i++){await sleep(80);if(await page.evaluate('document.readyState==="complete"&&!document.querySelector("main [name=code]")'))break;}
 if(await page.evaluate('!!document.querySelector("main [name=code]")')){const feedback=await page.evaluate('[...document.querySelectorAll("main .alert,main .invalid-feedback")].map(e=>e.textContent.trim()).join(" ").slice(0,240)');throw Error('Synthetic guest verification did not complete; HTTP '+page.state.status+' '+String(feedback).replace(/[a-f0-9]{32,}/gi,'[redacted]'));}
}
try{
 browserInstance=await browser();manifest.browser={executable:path.basename(browserInstance.executable),version:(await browserInstance.call('Browser.getVersion')).product};
 for(const {screen,variant} of jobs){
  assertRouting();const role=variant.role||screen.role;const resolved=resolve(variant.path||screen.path,variant.replace);let page,ctx;
  const base={screenId:screen.id,variantId:variant.id,role,theme:variant.theme||'oak-gold',capturedAt:new Date().toISOString()};
  try{
   if(screen.status!=='implemented')throw Error(screen.status+': '+screen.reason);
   if(resolved.missing.length)throw Error('Missing isolated fixture: '+resolved.missing.join(', '));
   if(variant.theme)php('theme',variant.theme);
   const identityKey=screen.portal+'|'+role+(role==='guest'?'|'+new URL('https://'+screen.portal+'.horselane.test'+resolved.value).searchParams.get('organisation'):'');const existing=contexts.get(identityKey);ctx=existing?.ctx||await browserInstance.context();page=await browserInstance.page(ctx);
   const host='https://'+screen.portal+'.horselane.test';
   if(variant.vision)await page.send('Emulation.setEmulatedVisionDeficiency',{type:variant.vision});
   if(existing?.failure)throw Error('Prerequisite unavailable: '+existing.failure);
   if(role==='guest'&&!existing?.authenticated){try{await guestAccess(page,host,resolved.value,true);contexts.set(identityKey,{ctx,authenticated:true});}catch(error){contexts.set(identityKey,{ctx,authenticated:false,failure:error.message});throw error;}}
   else if(role!=='anonymous'&&!existing?.authenticated){
    const a=context.accounts[role];if(!a)throw Error('Role fixture unavailable');
    await page.navigate(host+'/index.php/account/login');
    if(page.state.status!==200)throw Error('Sign-in page unavailable');
    if(page.state.environment!=='test')throw Error('Sign-in capture requires the isolated test environment');
    await page.evaluate('(()=>{const f=document.querySelector("form"),e=f?.querySelector("[name=email]"),p=f?.querySelector("[name=password]");if(!e||!p)return false;e.value='+JSON.stringify(a.email)+';p.value='+JSON.stringify(a.password)+';f.requestSubmit();return true;})()');
    for(let i=0;i<60;i++){await sleep(80);if(await page.evaluate('!location.pathname.endsWith("/login")&&document.readyState==="complete"'))break;}
    if(await page.evaluate('location.pathname.endsWith("/login")'))throw Error('Audit role sign-in failed');
    contexts.set(identityKey,{ctx,authenticated:true});
   }
   else if(!existing)contexts.set(identityKey,{ctx,authenticated:false});
   const inter={...(screen.interaction||{}),...(variant.interaction||{})};
   if(inter.prepareGuestChallenge){await guestAccess(page,host,resolved.value,false);}
   else await page.navigate(host+(inter.quoteBooking?resolved.value.replace('view=review','view=availability'):inter.quoteEvent?resolved.value.replace('view=review','view=enter'):resolved.value));
   if(page.state.status!==(variant.expectedStatus||screen.expectedStatus||200))throw Error('Unexpected HTTP '+page.state.status);
   if(page.state.environment&&page.state.environment!=='test')throw Error('Unexpected application environment; capture withheld');
   if(role!=='anonymous'&&await page.evaluate('location.pathname.endsWith("/login")'))throw Error('Unexpected sign-in redirect');
   if(inter.click){const found=await page.evaluate('(()=>{const e=document.querySelector('+JSON.stringify(inter.click)+');if(!e)return false;e.click();return true})()');if(!found)throw Error('Expected interactive control unavailable');await sleep(300);}
   if(inter.click==='[data-filter-open]'&&!await page.evaluate('!!document.querySelector(".hl-filter-dialog[open]")'))throw Error('Expected open filter panel unavailable');
   if(inter.scroll){const found=await page.evaluate('(()=>{const e=document.querySelector('+JSON.stringify(inter.scroll)+');if(!e)return false;e.scrollIntoView();return true})()');if(!found)throw Error('Existing seasonal reference target unavailable');}
   if(inter.validation){await page.evaluate('(()=>{const f=document.querySelector("main form[method=post]");if(!f)return false;const required=[...f.elements].find(e=>e.required&&!e.disabled&&!["hidden","radio","range"].includes(e.type));if(required)required.value="";f.requestSubmit();return true;})()');if(!await page.evaluate('!!document.querySelector("[data-client-errors],.invalid-feedback")'))throw Error('Expected validation feedback unavailable');}
   if(inter.quoteBooking){const selected=await page.evaluate('(()=>{const f=[...document.querySelectorAll("main form[data-slot-picker]")].find(f=>f.querySelector("input[name=\\"slots[]\\"]"));if(!f)return false;const boxes=[...f.querySelectorAll("input[type=checkbox][name=\\"slots[]\\"]:not(:disabled)")].slice(0,2);if(!boxes.length)return false;boxes.forEach(c=>{c.checked=true;c.dispatchEvent(new Event("change",{bubbles:true}))});f.requestSubmit();return true;})()');if(!selected)throw Error('Available booking selection unavailable');for(let i=0;i<70;i++){await sleep(80);if(await page.evaluate('document.readyState==="complete"&&document.querySelector("h1")?.textContent.includes("Review")'))break;}if(!await page.evaluate('document.querySelector("h1")?.textContent.includes("Review")'))throw Error('Booking quote review not reached');}
   if(inter.quoteEvent){const eventHorse=role==='guest'?'Clover':'Hazel';const selected=await page.evaluate(`(()=>{const f=document.querySelector('main [name=action][value=quote]')?.form,group=f?.querySelector('fieldset[data-entry-rider]');if(!group)return false;for(const c of group.querySelectorAll('input')){if(c.name.endsWith('[selected]'))c.checked=true;if(c.name.endsWith('[horse_name]'))c.value=${JSON.stringify(eventHorse)};if(c.name.endsWith('[rider_name]'))c.value='Olivia Field';}const responsible=f.querySelector('[name=responsible]');if(responsible)responsible.checked=true;f.requestSubmit();return true;})()`);if(!selected)throw Error('Actual entry selection form unavailable');for(let i=0;i<70;i++){await sleep(80);if(await page.evaluate('document.readyState==="complete"&&[...document.querySelectorAll("h2")].some(e=>e.textContent==="Review entries")'))break;}if(!await page.evaluate('[...document.querySelectorAll("h2")].some(e=>e.textContent==="Review entries")'))throw Error('Populated event quote review not reached; HTTP '+page.state.status);}
   if(!await page.evaluate('!!document.querySelector('+JSON.stringify(captureSelector(screen,variant))+')'))throw Error('Expected screen structure unavailable');
   const body=await page.evaluate('document.body.innerText');
   if(screen.type!=='error'&&/This (?:horse|arrangement|record|request) is unavailable in your current account/.test(body))throw Error('Requested record state unavailable; capture withheld');
   const privateValues=Object.values(context.accounts).map(a=>a.password).filter(Boolean);
   if(privateValues.some(v=>body.includes(v))||/\b[a-f0-9]{48,}\b/i.test(body))throw Error('Visible secret-like value: capture withheld');
   if(role!=='anonymous'&&/Sign in with your account/.test(body))throw Error('Unexpected login content');
   if(screen.type==='navigation'&&(variant.expectedStatus||screen.expectedStatus||200)<400){await page.evaluate('(()=>{const key=document.querySelector("[data-sidebar-state]")?.dataset.sidebarState;if(key)sessionStorage.removeItem("horselane.sidebar."+key)})()');await page.navigate(host+resolved.value);if(page.state.status!==200)throw Error('Navigation default unavailable');}
   if(inter.expandNavigation){await page.evaluate('document.querySelectorAll("#account-menu details").forEach(e=>e.open=true)');await sleep(100);}
   let mobileMetrics;
   for(const device of devices){
    const vp=viewports[device];await page.send('Emulation.setDeviceMetricsOverride',{...vp,deviceScaleFactor:1,mobile:device==='mobile'||device==='small'});await sleep(160);
    if(screen.type==='navigation'&&(variant.expectedStatus||screen.expectedStatus||200)<400){await page.evaluate(`(()=>{const menu=document.querySelector('#account-menu');if(!menu)throw Error('Sidebar missing');const drawer=bootstrap.Offcanvas.getOrCreateInstance(menu);if(${vp.width}<992)drawer.show();else drawer.hide();})()`);await sleep(200);}
    await page.evaluate('document.fonts.ready.then(()=>true)');
    // Scroll through the genuine page to load native lazy photos; no DOM/style substitution.
    await page.evaluate('(async()=>{for(let y=0;y<document.documentElement.scrollHeight;y+=Math.max(400,innerHeight-100)){scrollTo(0,y);await new Promise(r=>setTimeout(r,25));}scrollTo(0,0);if(document.activeElement instanceof HTMLElement)document.activeElement.blur();await Promise.all([...document.images].map(i=>i.complete?true:new Promise(r=>{i.onload=i.onerror=r;setTimeout(r,5000)})));})()');await sleep(120);
    const metrics=await page.evaluate(`(()=>{const r=document.documentElement,visible=e=>{const b=e.getBoundingClientRect(),s=getComputedStyle(e);return b.width>0&&b.height>0&&s.visibility!=='hidden'&&s.display!=='none';},controls=[...document.querySelectorAll('main input,main select,main textarea,main button')].filter(e=>e.type!=='hidden'&&visible(e));return {width:innerWidth,height:innerHeight,pageWidth:r.scrollWidth,pageHeight:Math.max(r.scrollHeight,document.body.scrollHeight),overflow:r.scrollWidth>innerWidth+1,controls:controls.length,smallTargets:controls.filter(e=>e.getBoundingClientRect().height<44).length,unlabelled:controls.filter(e=>!['submit','button','range'].includes(e.type)&&!e.labels?.length&&!e.getAttribute('aria-label')&&!e.getAttribute('aria-labelledby')).length,firstInput:controls.find(e=>e.matches('input,select,textarea'))?.getBoundingClientRect().top??null,images:[...document.images].filter(i=>visible(i)&&(!i.complete||!i.naturalWidth)).length,formColumns:[...document.querySelectorAll('main form [class]')].filter(e=>visible(e)&&getComputedStyle(e).display==='grid').slice(0,5).map(e=>getComputedStyle(e).gridTemplateColumns.split(' ').length).join(','),heading:document.querySelector('h1')?.textContent.trim().slice(0,160)||'',banners:[...document.querySelectorAll('.hl-scene-art')].map(i=>({loaded:i.complete&&i.naturalWidth>0,season:i.closest('[data-season]')?.dataset.season||''}))};})()`);
    metrics.presentation=await page.evaluate('('+presentationSample.toString()+')('+JSON.stringify(requirementsFor(screen.id,variant.expectedStatus||screen.expectedStatus||200))+')');
    metrics.filterDialogOpen=await page.evaluate('!!document.querySelector(".hl-filter-dialog[open]")');
    Object.assign(metrics,await page.evaluate('('+functionalSample.toString()+')()'));
    if(args['theme-only'])Object.assign(metrics,await page.evaluate('('+contrastSample.toString()+')()'));
    if(device==='mobile')mobileMetrics=metrics;
    const captureAdditional=['tablet','small'].includes(device)&&(metrics.overflow||metrics.images>0||mobileMetrics&&(metrics.formColumns!==mobileMetrics.formColumns||metrics.pageHeight>mobileMetrics.pageHeight*1.35));
    const shouldCapture=!!args.viewport||['desktop','mobile'].includes(device)||captureAdditional;
    const key=screen.id+'|'+variant.id+'|'+device;
    const c={...base,key,device,status:'captured',metrics,checkedOnly:!shouldCapture,files:[],errors:page.state.errors,errorSources:page.state.errorSources,automationErrors:page.state.automationErrors};
    if(shouldCapture){
     const relative='screens/'+screen.id+'/'+variant.id+'-'+device;fs.mkdirSync(path.join(output,'screens',screen.id),{recursive:true});fs.mkdirSync(path.join(output,'thumbs',screen.id),{recursive:true});
     const height=Math.ceil(metrics.pageHeight),width=vp.width;
     if(height>50000||width*height>80000000)throw Error('Full-page image exceeds documented safe capture dimensions');
     const full=relative+'-full.png';const image=await page.send('Page.captureScreenshot',{format:'png',captureBeyondViewport:true,clip:{x:0,y:0,width,height,scale:1}});fs.writeFileSync(path.join(output,full),Buffer.from(image.data,'base64'));c.files.push({kind:'full',path:full,sha256:sha(Buffer.from(image.data,'base64')),width,height});
     if(screen.important||screen.type==='modal'){
      const viewport=relative+'-viewport.png';const im=await page.send('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});fs.writeFileSync(path.join(output,viewport),Buffer.from(im.data,'base64'));c.files.push({kind:'viewport',path:viewport,sha256:sha(Buffer.from(im.data,'base64')),width,height:vp.height});
     }
     const thumb='thumbs/'+screen.id+'/'+variant.id+'-'+device+'.png';media('thumbnail',path.join(output,c.files.find(f=>f.kind==='viewport')?.path||full),path.join(output,thumb));c.thumbnail=thumb;
    }
    upsert(c);
   }
  }catch(error){for(const device of devices){const key=screen.id+'|'+variant.id+'|'+device;upsert({...base,key,device,status:screen.status==='unsupported'?'unsupported':screen.status==='nonvisual'?'nonvisual':String(error.message).startsWith('Missing isolated fixture')?'unavailable':'failed',reason:error.message,files:[]});}}
  finally{if(page)await page.close().catch(()=>{});if(variant.theme)php('theme','oak-gold');}
  processed++;save();if(processed%5===0)console.log('Audit: '+processed+'/'+jobs.length+' screen scenarios processed.');
 }
}finally{if(browserInstance)await browserInstance.close();manifest.completedAt=new Date().toISOString();manifest.elapsedSeconds=Math.round((Date.now()-started)/1000);manifest.runs.push({startedAt:new Date(started).toISOString(),completedAt:manifest.completedAt,elapsedSeconds:manifest.elapsedSeconds,selection:manifest.selection,processedScenarios:processed});save();}
if(args.baseline){compare(output,manifest,args.baseline);save();}

await catalogue(output,manifest,args);console.log('Audit catalogue ready: '+path.join(output,'index.html'));
