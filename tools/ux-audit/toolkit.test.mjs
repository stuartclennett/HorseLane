import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import os from 'node:os';
import {execFileSync} from 'node:child_process';
import {inventory,viewports} from './inventory.mjs';
import {compare} from './compare.mjs';
import {catalogue} from './report.mjs';
import {requirementsFor,presentationRequirements,presentationSample} from './presentation.mjs';
const temp=()=>fs.mkdtempSync(path.join(os.tmpdir(),'horselane-audit-test-'));
const cleanup=p=>{assert.equal(path.dirname(p),os.tmpdir());assert.ok(path.basename(p).startsWith('horselane-audit-test-'));fs.rmSync(p,{recursive:true,force:true});};
const json=(p,v)=>fs.writeFileSync(p,JSON.stringify(v));
test('mandatory presentation families inherit approved requirements and explicit denials',()=>{
 const detail=requirementsFor('app.livery.horse');assert.equal(detail.scene,'horse-profile');assert.equal(detail.portrait,true);assert.deepEqual(detail.groups,['Health & care','Livery management']);
 for(const id of ['my.horses.list','app.livery.horses','my.records.horse.list','app.records.yard-horse.list']){const r=requirementsFor(id);assert.equal(r.filters,true);assert.equal(r.horseCards,true);assert.equal(r.active,'horses');assert.equal(r.scene,'my-horses');}
 assert.deepEqual(requirementsFor('app.livery.horse',403),{});assert.equal(requirementsFor('app.care.history').shell,true);assert.equal(presentationRequirements.approvedChanges.length>0,true);
 assert.ok(fs.statSync('AGENTS.md').size<32768,'Root instructions fit default Codex instruction budget');
});
test('a missing hero, filters, portrait, action groups or active destination is a failing contract',()=>{
 const previous={document:globalThis.document,innerWidth:globalThis.innerWidth,getComputedStyle:globalThis.getComputedStyle};
 try{globalThis.innerWidth=1440;globalThis.document={querySelector:()=>null,querySelectorAll:()=>[],documentElement:{scrollWidth:1440,dataset:{theme:'oak-gold'}}};globalThis.getComputedStyle=()=>({visibility:'visible'});
  const list=presentationSample(requirementsFor('app.livery.horses'));assert.ok(list.failures.includes('seasonal hero'));assert.ok(list.failures.includes('shared collection filters'));assert.ok(list.failures.includes('Horses current; Dashboard inactive'));
  const detail=presentationSample(requirementsFor('app.livery.horse'));assert.ok(detail.failures.includes('individual photograph or placeholder'));assert.ok(detail.failures.includes('action group Livery management'));
  const hiddenPhoto={complete:true,naturalWidth:400,getBoundingClientRect:()=>({width:0,height:0})};
  globalThis.document.querySelectorAll=selector=>selector==='.hl-horse-card-image,.hl-horse-portrait'?[{querySelector:s=>s==='img'?hiddenPhoto:null}]:[];
  assert.ok(presentationSample({portrait:true}).failures.includes('horse photos load or intentional missing-photo placeholder'),'a decoded but hidden photograph is still a regression');
 }finally{for(const [k,v] of Object.entries(previous))v===undefined?delete globalThis[k]:globalThis[k]=v;}
});
test('inventory has stable unique designs, real source references and explicit exclusions',()=>{
 const rows=inventory();assert.equal(rows.length,new Set(rows.map(s=>s.id)).size);assert.ok(rows.length>250);
 for(const s of rows){assert.match(s.id,/^[a-z0-9][a-z0-9.-]+$/);assert.ok(s.designId);assert.ok(!s.path.includes('marketing'));for(const source of s.sources)assert.ok(fs.existsSync(source),source);if(s.status!=='implemented')assert.ok(s.reason);}
 assert.deepEqual(viewports.mobile,{width:390,height:844});assert.deepEqual(viewports.small,{width:320,height:740});
});
test('diff measures exact changed area and thumbnail preserves bounds',()=>{
 const dir=temp();try{
  const a=path.join(dir,'a.png'),b=path.join(dir,'b.png'),diff=path.join(dir,'diff.png');
  execFileSync('php',['-d','xdebug.mode=off','-r','$a=imagecreatetruecolor(10,10);imagefill($a,0,0,0xffffff);imagepng($a,$argv[1]);imagesetpixel($a,0,0,0);imagepng($a,$argv[2]);',a,b]);
  const result=JSON.parse(execFileSync('php',['-d','xdebug.mode=off','tools/ux-audit/media.php','diff',a,diff,b]));assert.equal(result.changedPixels,1);assert.equal(result.changedPercent,1);assert.equal(result.masking,'none');
  const thumb=JSON.parse(execFileSync('php',['-d','xdebug.mode=off','tools/ux-audit/media.php','thumbnail',a,path.join(dir,'thumb.png')]));assert.equal(thumb.width,10);assert.equal(thumb.height,10);
 }finally{cleanup(dir);}
});
test('comparison distinguishes new, removed, unavailable and unchanged without rewriting baseline',()=>{
 const dir=temp();try{const old=path.join(dir,'old'),next=path.join(dir,'next');fs.mkdirSync(old);fs.mkdirSync(next);fs.writeFileSync(path.join(old,'image.png'),'synthetic comparison bytes');fs.writeFileSync(path.join(next,'image.png'),'synthetic comparison bytes');
  const capture={key:'my.home|default|mobile',screenId:'my.home',variantId:'default',device:'mobile',status:'captured',files:[{kind:'full',path:'image.png',sha256:'same'}]};
  const before={version:{head:'before'},screens:[{id:'my.home'},{id:'removed'}],captures:[capture]};json(path.join(old,'manifest.json'),before);json(path.join(next,'source-ledger.json'),{files:[],contracts:[]});const original=fs.readFileSync(path.join(old,'manifest.json'));
  const after={screens:[{id:'my.home'},{id:'new'}],captures:[structuredClone(capture),{key:'failed',files:[]},{key:capture.key,files:[]}]};compare(next,after,old);assert.deepEqual(after.comparison.newScreens,['new']);assert.deepEqual(after.comparison.removedScreens,['removed']);assert.deepEqual(after.captures.map(c=>c.comparison.status),['unchanged','new','unavailable']);assert.deepEqual(fs.readFileSync(path.join(old,'manifest.json')),original);assert.throws(()=>compare(old,after,old),/distinct/);const focused={...after,settings:{coverageScope:'Focused changed surfaces'},captures:[]};compare(next,focused,old);assert.deepEqual(focused.comparison.removedScreens,[]);assert.deepEqual(focused.comparison.outsideFocusedReview,['removed']);
 }finally{cleanup(dir);}
});
test('offline generator embeds escaped data and preserves imported stable-ID decisions',async()=>{
 const dir=temp();try{const manifest={screens:[{id:'my.home',designId:'my.home',status:'implemented',portal:'my',area:'personal',type:'page',name:'</script><script>unsafe</script>'}],captures:[],startedAt:new Date().toISOString(),version:{head:'unit-test',applicationDigest:'digest'},baselineState:'candidate',elapsedSeconds:0};const notes=path.join(dir,'review-notes.json');json(notes,{schemaVersion:1,reviews:{'my.home':{status:'Accepted',notes:'Portable',appearanceHash:'0'.repeat(64)}}});const data=await catalogue(dir,manifest);assert.equal(data.initialReviews.reviews['my.home'].notes,'Portable');assert.ok(!fs.readFileSync(path.join(dir,'data.js'),'utf8').includes('</script>'));assert.ok(fs.existsSync(path.join(dir,'assets/Lora-latin.woff2')));assert.equal(data.summary.outstanding,1);
 }finally{cleanup(dir);}
});
test('accepted baseline guard refuses mutation before browser or fixture access',()=>{
 const dir=temp();try{json(path.join(dir,'manifest.json'),{});json(path.join(dir,'accepted-baseline.json'),{accepted:true});assert.throws(()=>execFileSync('node',['tools/ux-audit/run.mjs','--output='+dir,'--inventory'],{stdio:'pipe'}),e=>e.stderr.toString().includes('Accepted baseline is immutable'));assert.deepEqual(JSON.parse(fs.readFileSync(path.join(dir,'manifest.json'))),{});
 }finally{cleanup(dir);}
});
test('comparison catalogue retains open baseline findings until an explicit verified resolution',async()=>{
 const dir=temp();try{const baseline=path.join(dir,'baseline'),output=path.join(dir,'current');fs.mkdirSync(baseline);fs.mkdirSync(output);
  const finding=id=>({id,title:id,severity:'P2',basis:'measured',description:'Existing finding',userImpact:'Workflow',recommendation:'Investigate',workstream:'Functional',screenIds:['my.home'],evidence:[]});
  const old={findings:[finding('UXA-GUEST-001'),finding('UXA-DATE-001')]};json(path.join(baseline,'findings.json'),old);json(path.join(output,'resolutions.json'),[{id:'UXA-GUEST-001',status:'resolved',title:'Guest verification',evidence:'Actual browser check'}]);
  const manifest={milestone:'M7.5B',screens:[{id:'my.home',designId:'my.home',status:'implemented',portal:'my',area:'personal',type:'page',name:'Home'}],captures:[],startedAt:new Date().toISOString(),version:{head:'unit-test'},baselineState:'candidate'};
  const data=await catalogue(output,manifest,{baseline});assert.deepEqual(data.findings.map(f=>f.id),['UXA-DATE-001']);assert.equal(data.summary.resolvedFindings,1);assert.equal(data.resolutions[0].id,'UXA-GUEST-001');assert.deepEqual(JSON.parse(fs.readFileSync(path.join(baseline,'findings.json'))),old);assert.deepEqual((await catalogue(output,manifest)).findings.map(f=>f.id),['UXA-DATE-001']);
 }finally{cleanup(dir);}
});


test("explicit denial capture accepts a plain response without weakening normal-page structure",async()=>{
 const {captureSelector}=await import("./metrics.mjs");
 assert.equal(captureSelector({type:"calendar"},{expectedStatus:403}),"body");
 assert.equal(captureSelector({type:"error",expectedStatus:403}),"body");
 assert.equal(captureSelector({type:"form"}),'main form[method="post"]');
 assert.equal(captureSelector({type:"calendar"}),"main,h1");
  assert.equal(captureSelector({type:"navigation"}),"#account-menu");
  assert.equal(captureSelector({type:"navigation"},{expectedStatus:403}),"body");
});

test('permanent sidebar audit keeps default, nested, denied and expanded scenarios',()=>{
 const s=inventory().find(s=>s.id==='shared.sidebar.navigation');assert.equal(s.type,'navigation');assert.ok(s.variants.some(v=>v.id==='horse-records'&&v.path.includes('view=horses')));assert.ok(s.variants.some(v=>v.id==='restricted'&&v.expectedStatus===403));assert.ok(s.variants.some(v=>v.interaction?.expandNavigation));for(const id of ['yard-default','club-default','venue-default'])assert.ok(s.variants.some(v=>v.id===id));
});

test('private guest lookup requires the current delivery and never falls back to a consumed code',async()=>{const {deliveryFiles,freshGuestCode}=await import('./delivery.mjs');const dir=temp();try{json(path.join(dir,'old.json'),{purpose:'booking-guest',recipient:'guest@fixture.example',code:'old-test-only'});const before=deliveryFiles(dir);assert.throws(()=>freshGuestCode(dir,before,'guest@fixture.example'),/No unique fresh/);json(path.join(dir,'other.json'),{purpose:'booking-guest',recipient:'other@fixture.example',code:'unrelated-test-only'});assert.throws(()=>freshGuestCode(dir,before,'guest@fixture.example'),/No unique fresh/);json(path.join(dir,'new.json'),{purpose:'booking-guest',recipient:'guest@fixture.example',code:'fresh-test-only'});assert.equal(freshGuestCode(dir,before,'guest@fixture.example'),'fresh-test-only');}finally{cleanup(dir);}});
