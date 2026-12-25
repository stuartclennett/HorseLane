// Focused actual local HTTPS browser checks. No desktop control, test-routing change or catalogue rebuild.
import fs from 'node:fs';
import path from 'node:path';
import {browser,sleep} from '../tools/ux-audit/cdp.mjs';

const root=path.join(process.env.LOCALAPPDATA,'HorseLane/runtime/dev/avondale');
const state=JSON.parse(fs.readFileSync(path.join(root,'dataset.private.json'),'utf8'));
if(state.dataset!=='avondale-v2'||state.state!=='complete')throw Error('Completed Avondale journal required');
const ids=state.ids;
const output=path.join(root,'browser');fs.mkdirSync(output,{recursive:true});
const b=await browser();let checks=0;const screens=[];const clients=[];
const check=(v,label)=>{checks++;if(!v)throw Error(label);};
const url=(surface,page,params={})=>'https://'+surface+'.horselane.test/index.php/'+page+(Object.keys(params).length?'?'+new URLSearchParams(params):'');
async function navigate(p,u,status=200){await p.navigate(u);check(p.state.environment==='local','Local response boundary');check(p.state.status===status,'Expected HTTP '+status+' for '+new URL(u).pathname);check(p.state.errors===0,'No application JavaScript exceptions');}
async function login(key,surface){const p=await b.page(await b.context());clients.push(p);await navigate(p,url(surface,'account/login'));const previous=p.state.documents;const a=state.people[key];
 check(await p.evaluate(`(()=>{const f=document.querySelector('main form');if(!f)return false;f.elements.namedItem('email').value=${JSON.stringify(a.email)};f.elements.namedItem('password').value=${JSON.stringify(a.password)};f.requestSubmit();return true})()`),'Native login form');
 for(let n=0;n<150;n++){if(p.state.documents>previous&&await p.evaluate('document.readyState==="complete"')){await sleep(120);break;}await sleep(80);}
 check(!await p.evaluate('location.pathname.endsWith("/login")'),'Fresh credential accepted');check(p.state.environment==='local','Local authenticated response');return p;
}
async function screen(p,name,u,width=1440){await p.send('Emulation.setDeviceMetricsOverride',{width,height:width===390?844:1000,deviceScaleFactor:1,mobile:width===390});await navigate(p,u);check(!await p.evaluate('location.pathname.endsWith("/login")'),'Authenticated screen retained');check(await p.evaluate('document.documentElement.scrollWidth<=innerWidth+2'),'No horizontal page overflow');const {data}=await p.send('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});fs.writeFileSync(path.join(output,name+'.png'),Buffer.from(data,'base64'));screens.push({name,width,status:p.state.status});}
try{
 const jazz=await login('c01','app');await screen(jazz,'beckholme-desktop',url('app','account/dashboard',{organisation:ids.organisations.beckholme}));await screen(jazz,'beckholme-mobile',url('app','account/livery',{organisation:ids.organisations.beckholme,view:'horses'}),390);
 const lauren=await login('c03','my');await screen(lauren,'lauren-horses-desktop',url('my','account/horses'));check(await lauren.evaluate('document.body.innerText.includes("Bonito")'),'Lauren has Bonito');check(!await lauren.evaluate('document.body.innerText.includes("Magnum Opus")'),'Unrelated private horses absent');await screen(lauren,'lauren-diary-mobile',url('my','account/diary'),390);
 const naomi=await login('c10','my');await screen(naomi,'naomi-care-desktop',url('my','account/care'));check(await naomi.evaluate('document.body.innerText.includes("Chesney")&&document.body.innerText.includes("Barnaby")'),'Naomi has both horses');
 const jade=await login('c09','my');await screen(jade,'jade-shared-mobile',url('my','account/horses',{view:'shared'}),390);check(await jade.evaluate('document.body.innerText.includes("Chance")'),'Jade shares Chance');await navigate(jade,url('my','account/care',{horse:ids.personal_horses.h04}));await navigate(jade,url('my','account/diary',{view:'detail',id:ids.horse_diary_entries['h04/diary/0']}),403);
 const mark=await login('c13','app');await screen(mark,'treetops-desktop',url('app','account/livery',{organisation:ids.organisations.treetops,view:'horses'}));check(await mark.evaluate('document.body.innerText.includes("Magnum Opus")&&document.body.innerText.includes("Ultimum Vale")'),'Treetops competition horses');
 for(const [horseKey,horseId] of Object.entries(ids.organisation_horses)){const isMark=['h13','h14','h15','h16'].includes(horseKey),p=isMark?mark:jazz;const u=url('app','account/records',{kind:'yard-horse',view:'media',id:horseId,organisation:isMark?ids.organisations.treetops:ids.organisations.beckholme});const r=await p.evaluate(`fetch(${JSON.stringify(u)}).then(async r=>[r.status,r.headers.get('Content-Type'),r.headers.get('Cache-Control'),(await r.blob()).size])`);check(r[0]===200&&r[1]==='image/jpeg'&&r[2].includes('no-store')&&r[3]>1000,'Approved private portrait '+horseKey);}
 const fiona=await login('c14','app');await screen(fiona,'fiona-care-mobile',url('app','account/care',{organisation:ids.organisations.treetops}),390);await navigate(fiona,url('app','account/care',{organisation:ids.organisations.beckholme}),403);
 const molly=await login('c22','app');await screen(molly,'ribblesdale-desktop',url('app','account/bookings',{organisation:ids.organisations.ribblesdale}));await screen(molly,'club-members-desktop',url('app','account/events',{organisation:ids.organisations.club,section:'members'}));check(await molly.evaluate('document.body.innerText.includes("Madison")'),'Junior represented in club');
 await navigate(molly,url('app','account/events',{organisation:ids.organisations.club,section:'members',view:'detail',id:ids.club_memberships.c08}));check(await molly.evaluate('document.body.innerText.includes("Madison")'),'Junior membership detail');
 await navigate(molly,url('app','account/events',{organisation:ids.organisations.club,section:'members',view:'edit',id:ids.club_memberships.c08}));check(await molly.evaluate(`document.querySelector('[name="guardian_contact_id"]').value===${JSON.stringify(String(ids.contacts['club/c03']))}`),'Lauren is the saved guardian');
 await navigate(molly,url('app','account/events',{organisation:ids.organisations.club,section:'events',view:'detail',id:ids.organised_events['show/1']}));
 await navigate(molly,url('app','account/events',{organisation:ids.organisations.club,section:'order',view:'detail',id:ids.event_orders['show/1/0/c09']}));check(await molly.evaluate('document.body.innerText.includes("Chance")&&document.body.innerText.includes("Jade")'),'Booked horse and rider detail');
 const sandra=await login('c23','app');await screen(sandra,'sandra-shows-mobile',url('app','account/events',{organisation:ids.organisations.club}),390);await navigate(sandra,url('app','account/dashboard',{organisation:ids.organisations.ribblesdale}),403);
 const tomorrow=new Date(state.reset_date+'T12:00:00Z');tomorrow.setUTCDate(tomorrow.getUTCDate()+1);
 const publicPage=await b.page(await b.context());clients.push(publicPage);await screen(publicPage,'public-hire-mobile',url('book','hire',{organisation:ids.organisations.ribblesdale,facility:ids.facilities['ribblesdale/school'],date:tomorrow.toISOString().slice(0,10)}),390);check(await publicPage.evaluate('document.body.innerText.includes("Booked")&&document.body.innerText.includes("Available")'),'Real public booked/free availability');await screen(publicPage,'public-events-desktop',url('book','events',{organisation:ids.organisations.club}));
 await navigate(publicPage,url('my','account/records',{kind:'horse',id:ids.personal_horses.h03,view:'media'}));
 check(await publicPage.evaluate('location.pathname.endsWith("/login")'),'Private image requires authentication');
 const summary={success:true,principalLogins:8,checks,screens,credentialsPrinted:false};fs.writeFileSync(path.join(output,'verification.private.json'),JSON.stringify(summary,null,2));console.log(JSON.stringify(summary));
}catch(e){fs.writeFileSync(path.join(output,'failure.private.json'),JSON.stringify({error:e.message,checks,screens},null,2));console.error('Avondale browser verification stopped: '+e.message);process.exitCode=1;
}finally{for(const p of clients){try{await p.close();}catch{}}await b.close();}
