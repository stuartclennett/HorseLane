// Based on bin/verify-layout.mjs. Native installed browser; no packages or HTML substitution.
import {spawn} from 'node:child_process';
import {existsSync,mkdtempSync,rmSync} from 'node:fs';
import {tmpdir} from 'node:os';
import path from 'node:path';
export const sleep=ms=>new Promise(r=>setTimeout(r,ms));
export async function browser({actions=[]}={}){
 const executable=process.env.HORSELANE_HEADLESS_BROWSER||['C:/Program Files (x86)/Google/Chrome/Application/chrome.exe','C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe'].find(existsSync);
 if(!executable)throw Error('Installed headless browser not found');
 const profile=mkdtempSync(path.join(tmpdir(),'horselane-audit-'));
 const child=spawn(executable,['--headless=new','--remote-debugging-port=0','--user-data-dir='+profile,'--no-first-run','--disable-extensions','about:blank'],{windowsHide:true,stdio:['ignore','ignore','pipe']});
 let ws;const pending=new Map(),handlers=new Map();let next=0;
 const call=(method,params={},sessionId)=>new Promise((resolve,reject)=>{const id=++next,timer=setTimeout(()=>{pending.delete(id);reject(Error('Browser command timeout: '+method));},30000);pending.set(id,{resolve,reject,timer});ws.send(JSON.stringify({id,method,params,...(sessionId?{sessionId}:{})}));});
 try{
  const endpoint=await new Promise((resolve,reject)=>{let text='';const timer=setTimeout(()=>reject(Error('Browser startup timeout')),15000);child.stderr.on('data',b=>{text+=b;const m=text.match(/DevTools listening on (ws:\/\/127\.0\.0\.1:[^\s]+)/);if(m){clearTimeout(timer);resolve(m[1]);}});child.on('error',reject);child.on('exit',()=>{clearTimeout(timer);reject(Error('Browser exited before startup'));});});
  ws=new WebSocket(endpoint);await new Promise((r,j)=>{ws.onopen=r;ws.onerror=j;});
  ws.onmessage=event=>{const m=JSON.parse(event.data);if(m.id){const p=pending.get(m.id);if(p){clearTimeout(p.timer);pending.delete(m.id);m.error?p.reject(Error('Browser protocol: '+m.error.message)):p.resolve(m.result);}}else{handlers.get(m.sessionId)?.(m);}};
  return {call,executable,async page(context){
   const {targetId}=await call('Target.createTarget',{url:'about:blank',...(context?{browserContextId:context}:{})});const {sessionId}=await call('Target.attachToTarget',{targetId,flatten:true});
   const state={status:null,environment:null,documents:0,loaderId:null,networkFailures:0,dialogs:0,errors:0,automationErrors:0,errorSources:[],blockedWrites:0};
   const send=(method,params={})=>call(method,params,sessionId);
   const evaluate=async(expression,userGesture=false)=>{const r=await send('Runtime.evaluate',{expression,awaitPromise:true,returnByValue:true,userGesture});if(r.exceptionDetails)throw Error('Page evaluation failed');return r.result.value;};
   handlers.set(sessionId,async m=>{
    try{
     if(m.method==='Network.responseReceived'&&m.params.type==='Document'){state.documents++;state.loaderId=m.params.loaderId;state.status=m.params.response.status;state.environment=m.params.response.headers['X-HorseLane-Environment']||m.params.response.headers['x-horselane-environment']||null;}
     if(m.method==='Network.loadingFailed'&&!m.params.canceled)state.networkFailures++;
     if(m.method==='Runtime.exceptionThrown'){const d=m.params.exceptionDetails;let source=null;try{const u=new URL(d.url||d.stackTrace?.callFrames?.[0]?.url);if(u.protocol==='file:'||u.protocol==='https:'&&u.hostname.endsWith('.horselane.test'))source=u.pathname;}catch{}if(source){state.errors++;state.errorSources.push({source,line:d.lineNumber,class:d.exception?.className||'Error'});}else state.automationErrors++;}
     if(m.method==='Page.javascriptDialogOpening'){state.dialogs++;await send('Page.handleJavaScriptDialog',{accept:m.params.type==='beforeunload'});}
     if(m.method==='Fetch.requestPaused'){
      const {request,requestId}=m.params;let safe=false;
      try{const u=new URL(request.url);safe=u.protocol==='https:'&&['my.horselane.test','app.horselane.test','book.horselane.test','admin.horselane.test'].includes(u.hostname)&&!u.port;
       if(safe&&!['GET','HEAD'].includes(request.method)){const body=request.postData||'',contentType=Object.entries(request.headers).find(([key])=>key.toLowerCase()==='content-type')?.[1]||'';const action=String(contentType).startsWith('multipart/form-data')?body.match(/Content-Disposition:[^\r\n]*;\s*name="action"\r?\n\r?\n([a-z-]+)\r?\n/i)?.[1]:new URLSearchParams(body).get('action');safe=request.method==='POST'&&(u.pathname==='/index.php/account/login'||['quote','guest-request','guest-verify','preview-rule','preview-sessions','preview-message',...actions].includes(action));if(!safe)state.blockedWrites++;}
      }catch{/* No unrecognised network destinations. */}
      await send(safe?'Fetch.continueRequest':'Fetch.failRequest',safe?{requestId}:{requestId,errorReason:'BlockedByClient'});
     }
    }catch{/* A target may close between network events. */}
   });
   await send('Page.enable');await send('Runtime.enable');await send('Network.enable');await send('Network.setCacheDisabled',{cacheDisabled:true});
   await send('Fetch.enable',{patterns:[{urlPattern:'http*'}]});await send('Emulation.setEmulatedMedia',{features:[{name:'prefers-reduced-motion',value:'reduce'}]});
   return {send,evaluate,state,async navigate(url){state.status=null;state.errors=0;state.errorSources=[];state.automationErrors=0;state.networkFailures=0;const navigation=await send('Page.navigate',{url});
    for(let i=0;i<150;i++){if((!navigation.loaderId||state.loaderId===navigation.loaderId)&&await evaluate('document.readyState==="complete"'))break;await sleep(100);}
    await evaluate('document.fonts.ready.then(()=>true)');await sleep(120);
   },async close(){handlers.delete(sessionId);await call('Target.closeTarget',{targetId});}};
  },async context(){return (await call('Target.createBrowserContext')).browserContextId;},async close(){try{await call('Browser.close');}catch{}ws.close();if(child.exitCode===null)child.kill();await sleep(500);if(path.dirname(path.resolve(profile))===path.resolve(tmpdir())&&path.basename(profile).startsWith('horselane-audit-')){try{rmSync(profile,{recursive:true,force:true,maxRetries:3});}catch{}}}};
 }catch(e){if(child.exitCode===null)child.kill();if(ws)ws.close();throw e;}
}
