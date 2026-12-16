// Installed Edge, headless only; no dependencies, desktop control, credentials or database writes.
import {spawn,execFileSync} from 'node:child_process';
import {mkdtempSync,rmSync} from 'node:fs';
import {tmpdir} from 'node:os';
import path from 'node:path';
const fixtures=JSON.parse(execFileSync('php',['-d','xdebug.mode=off','bin/layout-fixtures.php'],{encoding:'utf8'}));
const profile=mkdtempSync(path.join(tmpdir(),'horselane-layout-'));
const browser=spawn('C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',['--headless=new','--remote-debugging-port=0',`--user-data-dir=${profile}`,'--no-first-run','--disable-extensions','about:blank'],{windowsHide:true,stdio:['ignore','ignore','pipe']});
let ws,html=null,checks=0;const pending=new Map();let id=0;let session;
const pause=ms=>new Promise(r=>setTimeout(r,ms));
try{
    const address=await new Promise((resolve,reject)=>{let data='';const timer=setTimeout(()=>reject(Error('Headless browser startup timed out')),15000);browser.stderr.on('data',chunk=>{data+=chunk;const match=data.match(/DevTools listening on (ws:\/\/127\.0\.0\.1:\d+\/devtools\/browser\/[^\s]+)/);if(match){clearTimeout(timer);resolve(match[1]);}});browser.on('error',reject);});
    ws=new WebSocket(address);await new Promise((resolve,reject)=>{ws.onopen=resolve;ws.onerror=reject;});
    const call=(method,params={},sessionId=session)=>new Promise((resolve,reject)=>{const key=++id;const timer=setTimeout(()=>{pending.delete(key);reject(Error('Browser command timed out: '+method));},15000);pending.set(key,{resolve,reject,timer});ws.send(JSON.stringify({id:key,method,params,...(sessionId?{sessionId}:{})}));});
    ws.onmessage=async event=>{const message=JSON.parse(event.data);if(message.id){const item=pending.get(message.id);if(item){pending.delete(message.id);clearTimeout(item.timer);message.error?item.reject(Error(message.error.message)):item.resolve(message.result);}}else if(message.method==='Fetch.requestPaused'){const p=message.params;try{if(p.resourceType==='Document'&&html!==null){await call('Fetch.fulfillRequest',{requestId:p.requestId,responseCode:200,responseHeaders:[{name:'Content-Type',value:'text/html; charset=utf-8'}],body:Buffer.from(html).toString('base64')});}else if(!['GET','HEAD'].includes(p.request.method)){await call('Fetch.failRequest',{requestId:p.requestId,errorReason:'BlockedByClient'});}else{await call('Fetch.continueRequest',{requestId:p.requestId});}}catch{}}};
    const {targetId}=await call('Target.createTarget',{url:'about:blank'},null);({sessionId:session}=await call('Target.attachToTarget',{targetId,flatten:true},null));await call('Page.enable');await call('Fetch.enable',{patterns:[{urlPattern:'*'}]});
    const evaluate=async expression=>{const result=await call('Runtime.evaluate',{expression,awaitPromise:true,returnByValue:true});if(result.exceptionDetails){throw Error('Layout expression failed');}return result.result.value;};
    const inspect=async(label,url,width,scale=1)=>{
        await call('Emulation.setDeviceMetricsOverride',{width,height:1000,deviceScaleFactor:scale,mobile:false});await call('Page.navigate',{url});
        for(let n=0;n<100;n++){if(await evaluate('document.readyState === "complete" && !!document.querySelector("main")')){break;}await pause(100);}
        await evaluate('document.fonts.ready.then(()=>true)');
        await evaluate('document.querySelectorAll("main details").forEach(e=>{if(e.querySelector("form")){e.open=true;}})');
        const result=await evaluate(`(()=>{const root=document.documentElement;return {width:innerWidth,scroll:root.scrollWidth,overflow:getComputedStyle(document.body).overflowX,rootOverflow:getComputedStyle(root).overflowX,loraLoaded:[...document.fonts].some(f=>f.family==="Lora"&&f.status==="loaded"),font:getComputedStyle(document.body).fontFamily,fonts:document.fonts.check('16px Lora'),offenders:[...document.querySelectorAll('main *,header *,aside *')].filter(e=>{const r=e.getBoundingClientRect();return r.width&&r.right>innerWidth+1&&!e.closest('.table-responsive')}).slice(0,6).map(e=>e.tagName+'.'+e.className),families:[...document.querySelectorAll('.nav-link,.form-control,.form-select,.btn,.card-body,.table')].map(e=>getComputedStyle(e).fontFamily)}})()`);
        checks++;if(result.scroll>result.width+1||['hidden','clip'].includes(result.overflow)||['hidden','clip'].includes(result.rootOverflow)||!result.loraLoaded||!result.font.startsWith('Lora')||!result.fonts||result.families.some(f=>!f.startsWith('Lora'))){throw Error(JSON.stringify({label,width,...result}));}
        const controls=await evaluate(`(()=>{const invalid=[];for(const e of document.querySelectorAll('main .hl-form-actions>*')){e.scrollIntoView({block:'center',behavior:'instant'});const r=e.getBoundingClientRect(),p=e.closest('form').getBoundingClientRect();if(r.top<0||r.bottom>innerHeight+1||getComputedStyle(e).visibility!=='visible'){invalid.push('inaccessible form action '+Math.round(r.top)+'..'+Math.round(r.bottom)+'/'+innerHeight);}if(r.left<p.left-1||r.right>p.right+1||r.right>innerWidth+1||r.left<0){invalid.push('form action');}}for(const box of document.querySelectorAll('.form-check input')){const label=box.parentElement.querySelector('label');if(!label||label.htmlFor!==box.id){invalid.push('checkbox label');continue;}const a=box.getBoundingClientRect(),b=label.getBoundingClientRect();if(b.left-a.right>14||b.left<a.right-1){invalid.push('checkbox gap');}if(box.type==='checkbox'&&!box.disabled){const was=box.checked;label.click();if(box.checked===was){invalid.push('unclickable label');}label.click();}}return invalid;})()`);
        checks++;if(controls.length){throw Error(JSON.stringify({label,width,controls}));}
        if(width<992&&await evaluate('!!document.querySelector("#account-menu")')){
            await evaluate('bootstrap.Offcanvas.getOrCreateInstance(document.querySelector("#account-menu")).show()');await pause(350);
            const menu=await evaluate('(()=>{const e=document.querySelector("#account-menu");return {width:e.clientWidth,scroll:e.scrollWidth}})()');checks++;if(menu.scroll>menu.width+1){throw Error(JSON.stringify({label,width,menu}));}
        }
    };
    for(const [name,fixture] of Object.entries(fixtures)){html=fixture.html;for(const width of [320,375,768,1024,1440]){await inspect(name,`https://${fixture.surface}.horselane.test/__layout-fixture`,width);}if(['departure','move','sharing','owner-confirmation','customer-confirmation'].includes(name)){await inspect(name+'-200-percent-reflow','https://'+fixture.surface+'.horselane.test/__layout-fixture',720,2);}}
    html=null;for(const width of [320,768,1440]){await inspect('design-reference','https://app.horselane.test/index.php/design-system',width);}
    await call('Browser.close',{},null);console.log(JSON.stringify({success:true,checks,viewports:[320,375,768,1024,1440],scope:'Synthetic authenticated component fixtures and live development reference; headless Edge, no native zoom or manual accessibility claim'}));
}catch(error){console.error(error.message);process.exitCode=1;}
finally{
    ws?.close();if(browser.exitCode===null){browser.kill();}await pause(500);
    const resolvedProfile=path.resolve(profile);
    if(path.dirname(resolvedProfile)===path.resolve(tmpdir())&&path.basename(resolvedProfile).startsWith('horselane-layout-')){try{rmSync(resolvedProfile,{recursive:true,force:true});}catch{/* Headless profile may remain locked briefly; no credentials were used. */}}
}
