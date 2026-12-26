// Focused real-HTTPS extension of the existing audit engine. Read-only canonical UAT.
import fs from 'node:fs';
import path from 'node:path';
import {browser,sleep} from './cdp.mjs';
import {presentationSample,requirementsFor} from './presentation.mjs';
const phase=process.argv.includes('--before')?'before':'after',root=path.resolve('UX-Reviews/horse-preservation');
fs.mkdirSync(path.join(root,phase),{recursive:true});
const state=JSON.parse(fs.readFileSync(path.join(process.env.LOCALAPPDATA,'HorseLane/runtime/dev/avondale/dataset.private.json'),'utf8'));
const b=await browser(),clients=[],screens=[];let checks=0;
const check=(ok,label)=>{checks++;if(!ok)throw Error(label);};
const url=(surface,page,q={})=>`https://${surface}.horselane.test/index.php/account/${page}?${new URLSearchParams(q)}`;
async function nav(p,u){await p.navigate(u);check(p.state.status===200,'HTTP 200');check(p.state.environment==='local','Local environment');check(!p.state.errors,'No browser exception');}
async function login(key,surface){const p=await b.page(await b.context());clients.push(p);await nav(p,url(surface,'login'));const a=state.people[key],previous=p.state.documents;await p.evaluate(`(()=>{const f=document.querySelector('main form');f.elements.email.value=${JSON.stringify(a.email)};f.elements.password.value=${JSON.stringify(a.password)};f.requestSubmit()})()`);for(let n=0;n<150;n++){if(p.state.documents>previous&&await p.evaluate('document.readyState==="complete"&&!location.pathname.endsWith("/login")'))break;await sleep(100);}check(!await p.evaluate('location.pathname.endsWith("/login")'),'Normal sign-in');return p;}
async function sample(p,id){return p.evaluate(`(${presentationSample.toString()})(${JSON.stringify(requirementsFor(id))})`);}
try{
 const app=await login('c01','app'),my=await login('c03','my');
 const org=state.ids.organisations.beckholme;
 await nav(app,url('app','livery',{organisation:org,view:'horses'}));
 const milan=await app.evaluate('[...document.querySelectorAll(".hl-horse-card h3 a,.hl-horse-card h2 a")].find(a=>a.textContent.trim()==="Milan")?.href');check(milan,'Existing Beckholme Milan');
 await nav(my,url('my','horses'));const personal=await my.evaluate('document.querySelector(".hl-horse-card h3 a,.hl-horse-card h2 a")?.href');check(personal,'Existing personal horse');
 const routes=[['business-list',app,url('app','livery',{organisation:org,view:'horses'}),'app.livery.horses'],['business-detail',app,milan,'app.livery.horse'],['personal-list',my,url('my','horses'),'my.horses.list'],['personal-detail',my,personal,'my.horses.detail']];
 for(const [name,p,u,id] of routes){for(const width of [1440,390]){
  await p.send('Emulation.setDeviceMetricsOverride',{width,height:width===390?844:1000,deviceScaleFactor:1,mobile:width<600});await nav(p,u);
  // Record pre-scroll loading separately; then use the existing capture convention.
  const initial=await p.evaluate('[...document.querySelectorAll(".hl-horse-card-image img,.hl-horse-portrait img")].map(i=>({loaded:i.complete&&i.naturalWidth>0,lazy:i.loading==="lazy"}))');
  await p.evaluate('(async()=>{for(let y=0;y<document.documentElement.scrollHeight;y+=500){scrollTo(0,y);await new Promise(r=>setTimeout(r,35));}await Promise.all([...document.images].map(i=>i.decode().catch(()=>{})));scrollTo(0,0);})()');
  const metrics=await sample(p,id);if(phase==='after')check(metrics.failures.length===0,name+' '+width+': '+metrics.failures.join('; '));
  const layout=await p.send('Page.getLayoutMetrics'),clip=layout.cssContentSize;const shot=await p.send('Page.captureScreenshot',{format:'png',captureBeyondViewport:true,clip:{x:0,y:0,width:clip.width,height:clip.height,scale:1}});const file=`${phase}/${name}-${width}.png`;fs.writeFileSync(path.join(root,file),Buffer.from(shot.data,'base64'));screens.push({name,width,file,initial,metrics});
  if(phase==='after')for(const theme of ['oak-gold','original','meadow','saddle','pine']){await p.evaluate(`document.documentElement.dataset.theme=${JSON.stringify(theme)}`);check((await sample(p,id)).failures.length===0,name+' '+width+' '+theme);}
 }}
 if(phase==='after'){
  // Equivalent comprehensive record routes inherit the same approved horse family.
  for(const [p,surface,kind,horseId] of [[app,'app','yard-horse',new URL(milan).searchParams.get('id')],[my,'my','horse',new URL(personal).searchParams.get('id')]])for(const view of ['list','detail']){
   await nav(p,url(surface,'records',{kind,view,...(surface==='app'?{organisation:org}:{}),...(view==='detail'?{id:horseId}:{})}));
   await p.evaluate('(async()=>{for(let y=0;y<document.documentElement.scrollHeight;y+=500){scrollTo(0,y);await new Promise(r=>setTimeout(r,25));}await Promise.all([...document.images].map(i=>i.decode().catch(()=>{})));scrollTo(0,0);})()');
   const id=`${surface}.records.${kind}.${view}`,m=await sample(p,id);check(!m.failures.length,id+': '+m.failures.join('; '));
  }
  await nav(app,url('app','livery',{organisation:org,view:'horses',q:'Milan'}));
  check(await app.evaluate('document.querySelectorAll(".hl-horse-card").length===1&&document.querySelector(".hl-horse-card h2").textContent.trim()==="Milan"'),'Existing horse-name search');
  await app.evaluate('document.querySelector("[data-filter-open]").click()');
  check(await app.evaluate('!!document.querySelector(".hl-filter-dialog[open]")'),'Shared Filters opens');
  await app.evaluate('document.querySelector("[data-filter-cancel]").click()');
  const filters=await app.evaluate('(()=>{const form=document.querySelector("[data-collection-filters]");return {location:[...form.elements.location.options].find(o=>o.value)?.value,package:[...form.elements.package.options].find(o=>o.value)?.value}})()');
  for(const [key,value] of Object.entries(filters)){await nav(app,url('app','livery',{organisation:org,view:'horses',q:'Milan',[key]:value}));check(await app.evaluate('!!document.querySelector(".hl-applied-filters a")'),'Active '+key+' criterion');const clear=await app.evaluate('document.querySelector("[data-filter-clear]").href');check(new URL(clear).searchParams.get('q')==='Milan'&&!new URL(clear).searchParams.has(key),'Clear '+key+' preserves name/organisation');}
  await nav(my,personal);const image=await my.evaluate('!!document.querySelector(".hl-horse-portrait img")');if(image){await my.evaluate('document.querySelector(".hl-horse-portrait img").dispatchEvent(new Event("error"))');check(await my.evaluate('!!document.querySelector(".hl-horse-portrait [data-photo-failed]")'),'Failed image has explicit fallback');check((await sample(my,'my.horses.detail')).failures.includes('horse photos load or intentional missing-photo placeholder'),'Failed image remains a regression, not a missing-photo pass');}
 }
 fs.writeFileSync(path.join(root,phase,'verification.json'),JSON.stringify({success:true,phase,checks,screens},null,2));
 if(phase==='after'){const before=JSON.parse(fs.readFileSync(path.join(root,'before/verification.json'),'utf8'));const fig=(s,label)=>`<figure><figcaption>${label} · ${s.width}px</figcaption><a href="${s.file}"><img src="${s.file}" loading="lazy" alt="${label}: ${s.name}"></a></figure>`;fs.writeFileSync(path.join(root,'index.html'),`<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Horse UX preservation</title><style>body{font:16px system-ui;margin:24px;background:#f8f7f1;color:#213c30}.pair{display:flex;gap:20px;align-items:start}figure{margin:0;min-width:0;flex:1}img{max-width:100%}section{margin-block:40px}</style><h1>Horse UX preservation</h1><p>Actual local Avondale pages; original photographs and records retained. Candidate evidence, not owner acceptance.</p>${screens.map(s=>`<section><h2>${s.name} · ${s.width}px</h2><div class="pair">${fig(before.screens.find(o=>o.name===s.name&&o.width===s.width),'Before')}${fig(s,'After')}</div></section>`).join('')}`);}
 console.log(JSON.stringify({success:true,phase,checks,screens:screens.length,images:screens.map(s=>({name:s.name,width:s.width,initial:s.initial,photos:s.metrics.photos}))}));
}catch(e){fs.writeFileSync(path.join(root,phase,'failure.json'),JSON.stringify({error:e.message,checks,screens},null,2));console.error(e.message);process.exitCode=1;}finally{for(const p of clients)await p.close();await b.close();}
