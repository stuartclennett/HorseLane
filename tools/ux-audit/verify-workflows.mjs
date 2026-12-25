// Actual local HTTPS/browser journeys. Only the M7.5C disposable audit namespace may be changed.
import fs from 'node:fs';
import path from 'node:path';
import {createHash} from 'node:crypto';
import {execFileSync} from 'node:child_process';
import {browser,sleep} from './cdp.mjs';
import {contrastSample} from './metrics.mjs';
const output=path.resolve(process.argv.find(a=>a.startsWith('--output='))?.slice(9)||'');
if(!output.startsWith(path.join(process.cwd(),'UX-Reviews')+path.sep))throw Error('Ignored review output required');
fs.mkdirSync(output,{recursive:true});
const php=(...args)=>execFileSync('php',['-d','xdebug.mode=off','tools/ux-audit/fixture.php',...args],{encoding:'utf8',windowsHide:true});
const context=JSON.parse(php('context'));
if(!context.privateRoot.replaceAll('\\','/').endsWith('/ux-audit-m7-5efg'))throw Error('Dedicated D namespace required');
const routing=JSON.parse(fs.readFileSync(path.join(context.privateRoot,'routing-state.private.json'),'utf8'));
const assertRouting=()=>{if(createHash('sha256').update(fs.readFileSync(path.join(process.env.LOCALAPPDATA,'HorseLane/application.php'))).digest('hex')!==routing.activeHash)throw Error('Isolated test routing changed');};
const b=await browser({actions:['save','item','event','location-add','place']});let checks=0;const outcomes=[];
const check=(ok,label)=>{checks++;if(!ok)throw Error(label);};
const url=(portal,page,q={})=>'https://'+portal+'.horselane.test/index.php/account/'+page+'?'+new URLSearchParams(q);
const refs=context.refs;
async function nav(p,u,status=200){assertRouting();await p.send('Page.bringToFront');await p.navigate(u);check(p.state.environment==='test','Test environment boundary');check(p.state.status===status,'Expected HTTP '+status);check(p.state.errors===0,'No application JavaScript exception');if(!new URL(u).pathname.endsWith('/login')){check(!await p.evaluate('location.pathname.endsWith("/login")'),'No substituted sign-in screen');}}
async function settled(p,previous){for(let i=0;i<150;i++){if(p.state.documents>previous&&await p.evaluate('document.readyState==="complete"')){await sleep(100);return;}await sleep(80);}throw Error('Browser response timeout');}
async function submit(p,selector,values={}){const before=p.state.documents;check(await p.evaluate(`(()=>{const f=document.querySelector(${JSON.stringify(selector)});if(!f)return false;for(const [key,value]of Object.entries(${JSON.stringify(values)})){const e=f.elements.namedItem(key);if(!e)throw Error('Missing field');e.value=value;}f.requestSubmit();return true})()`),'Actual form exists');await settled(p,before);}
async function click(p,selector){const before=p.state.documents;check(await p.evaluate(`(()=>{const e=document.querySelector(${JSON.stringify(selector)});if(!e)return false;e.click();return true})()`),'Actual navigation link exists');await settled(p,before);}
async function login(role,portal){const p=await b.page(await b.context());await nav(p,url(portal,'login'));await submit(p,'main form',{email:context.accounts[role].email,password:context.accounts[role].password});check(!await p.evaluate('location.pathname.endsWith("/login")'),'Normal synthetic login');return p;}
async function viewport(p,width,height=844){await p.send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:width<600});await sleep(80);}
async function screenshot(p,name){await p.evaluate('scrollTo(0,0);document.activeElement?.blur();document.fonts.ready.then(()=>true)');const image=await p.send('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});fs.writeFileSync(path.join(output,name+'.png'),Buffer.from(image.data,'base64'));}
try{
 const owner=await login('owner','app'),personal=await login('personal','my'),staff=await login('staff','app'),starter=await login('starter','my');
 const cases=[
 ['customer',owner,url('app','records',{kind:'contact',organisation:refs.yard,view:'edit',id:refs.contact})],
 ['member',owner,url('app','events',{section:'members',organisation:refs.club,view:'edit',id:refs.membership})],
 ['organisation',owner,url('app','records',{kind:'organisation',organisation:refs.yard,view:'edit',id:refs.yard})],
 ['location',owner,url('app','records',{kind:'location',organisation:refs.yard,view:'edit',id:refs.site})],
 ['facility',owner,url('app','records',{kind:'facility',organisation:refs.yard,view:'edit',id:refs.facility,location:refs.site})],
 ['appointment',owner,url('app','care',{section:'appointments',kind:'appointment',organisation:refs.yard,view:'new'})],
 ['care',owner,url('app','care',{section:'history',kind:'record',organisation:refs.yard,view:'new',horse:refs.yardHorse,category:'farrier'})],
 ['availability',owner,url('app','bookings',{organisation:refs.yard,view:'rule',id:refs.rule,facility:refs.facility})],
 ['show',owner,url('app','events',{section:'events',organisation:refs.club,view:'edit',id:refs.event})],
 ['class',owner,url('app','events',{section:'items',organisation:refs.club,view:'edit',id:refs.class0,event:refs.event})],
 ['instructor',owner,url('app','events',{section:'instructors',organisation:refs.tuition,view:'edit',id:refs.instructor})],
 ['lessons',owner,url('app','events',{section:'generate',organisation:refs.tuition,view:'new',event:refs.lesson})],
 ['personal-guide',personal,url('my','getting-started')],
 ['new-guide',starter,url('my','getting-started')],
 ['business-guide',owner,url('app','getting-started',{organisation:refs.yard})],
 ['club-guide',owner,url('app','getting-started',{organisation:refs.club})],
 ['staff-guide',staff,url('app','getting-started',{organisation:refs.yard})],
 ['create',owner,url('app','organisations',{view:'new'})],
 ];
 for(const [name,p,target]of cases){await nav(p,target);check(await p.evaluate('document.querySelectorAll("h1").length===1'),'One principal heading '+name);if(!name.endsWith('guide'))check(await p.evaluate('!!document.querySelector("[data-workflow-form]")'),'Shared form '+name);
  for(const width of [320,390,768,992,1280,1440]){await viewport(p,width);check(!await p.evaluate('document.documentElement.scrollWidth>innerWidth+1'),'No page overflow '+name+' '+width);check(!await p.evaluate('[...document.querySelectorAll("main .hl-form-actions .btn")].some(e=>e.getBoundingClientRect().right>innerWidth+1)'),'Actions visible '+name+' '+width);}
  await viewport(p,390);if(['customer','class','personal-guide','business-guide','availability'].includes(name))await screenshot(p,name+'-390');outcomes.push({name,widths:6,passed:true});
 }
 await nav(owner,cases.find(c=>c[0]==='class')[2]);const time=await owner.evaluate('document.querySelector("#event-start_time").value');check(!!time,'Saved class start populated');await submit(owner,'main form[data-workflow-form]',{instructions:'Fictional steward notes — entries retained.'});check(owner.state.status===200,'Class with entries saves unchanged timetable');await nav(owner,cases.find(c=>c[0]==='class')[2]);check(await owner.evaluate('document.querySelector("#event-start_time").value')===time,'Saved timetable preserved');
 await nav(owner,cases.find(c=>c[0]==='customer')[2]);await submit(owner,'main form[data-workflow-form]',{first_name:'Olivia',surname:'Field',notes:'Fictional local customer note.'});check(owner.state.status===200,'Local customer edit saves');
 await nav(owner,cases.find(c=>c[0]==='location')[2]);const before=owner.state.documents;await owner.evaluate('(()=>{const f=document.querySelector("main form[data-workflow-form]");f.elements.namedItem("name").value="";f.elements.namedItem("description").value="Keep this safe descriptive value";HTMLFormElement.prototype.submit.call(f)})()');await settled(owner,before);check(owner.state.status===422,'Actual server validation');check(await owner.evaluate('document.activeElement?.matches("[data-error-summary]")'),'Server summary focused');check(await owner.evaluate('document.querySelector("[name=description]").value')==='Keep this safe descriptive value','Safe values retained');check(await owner.evaluate('!!document.querySelector("[name=name][aria-invalid=true]")'),'Relevant field associated');
 await nav(starter,url('my','horses',{view:'new'}));await submit(starter,'main form',{name:'Fern',registered_name:'Fern of Orchard Meadow'});check(starter.state.status===200,'First horse saved without organisation');let horseId=await starter.evaluate('new URL(location.href).searchParams.get("id")');check(!!horseId,'Real saved horse identity');
 await nav(starter,url('my','getting-started'));check(await starter.evaluate('document.querySelector(".hl-start-steps li:nth-child(2) .bi").classList.contains("bi-check-circle")'),'Guide resumes after save');
 await nav(starter,url('my','records',{kind:'horse',view:'edit',id:horseId}));const dom=await starter.send('DOM.getDocument');const file=await starter.send('DOM.querySelector',{nodeId:dom.root.nodeId,selector:'input[name=photo]'});check(!!file.nodeId,'Photo is part of the full horse editor');await starter.send('DOM.setFileInputFiles',{nodeId:file.nodeId,files:[path.join(context.privateRoot,'orientation-800.png')]});await sleep(150);await submit(starter,'main form',{});check(starter.state.status===200,'First horse photograph saves securely');
 await nav(starter,url('my','getting-started'));check(await starter.evaluate('document.querySelector(".hl-start-steps li:nth-child(3) .bi").classList.contains("bi-check-circle")'),'Photo progress comes from saved media');
 await nav(starter,url('my','horses',{view:'location-new'}));await submit(starter,'main form',{name:'Orchard Paddock',kind:'external'});check(starter.state.status===200,'Independent location saves');await nav(starter,url('my','horses',{view:'placement',id:horseId}));await submit(starter,'main form',{});check(starter.state.status===200,'Horse placed independently');await nav(starter,url('my','getting-started'));check(await starter.evaluate('document.querySelector(".hl-start-steps li:nth-child(4) .bi").classList.contains("bi-check-circle")'),'Location progress survives page reload');
 await nav(staff,url('app','getting-started',{organisation:refs.club}),403);
 for(const theme of ['oak-gold','original','meadow','saddle','pine']){php('theme',theme);for(const target of [cases[0][2],url('app','getting-started',{organisation:refs.yard})]){await nav(owner,target);check(await owner.evaluate('document.documentElement.dataset.theme')===theme,'Account theme retained');await viewport(owner,390);check(!await owner.evaluate('document.documentElement.scrollWidth>innerWidth+1'),'Themed phone reflow');await owner.evaluate('document.documentElement.style.fontSize="200%"');check(!await owner.evaluate('document.documentElement.scrollWidth>innerWidth+1'),'Enlarged text reflow');await owner.evaluate('document.documentElement.style.fontSize=""');}}
 php('theme','oak-gold');fs.writeFileSync(path.join(output,'workflow-verification.json'),JSON.stringify({success:true,checks,outcomes,verifiedAt:new Date().toISOString(),method:'Actual isolated HTTPS forms, saved edits, server validation, first horse/photo/location, role denial, six widths, five saved themes and CSS text enlargement. No canonical demonstration data.'},null,2));console.log(JSON.stringify({success:true,checks,scenarios:outcomes.length}));
}catch(error){fs.writeFileSync(path.join(output,'workflow-verification.json'),JSON.stringify({success:false,checks,outcomes,error:String(error.message).replace(/[a-f0-9]{32,}/gi,'[redacted]')},null,2));throw error;}finally{await b.close();}
