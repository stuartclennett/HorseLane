import fs from 'node:fs';import path from 'node:path';import {execFileSync} from 'node:child_process';import {fileURLToPath} from 'node:url';
const root=path.resolve(path.dirname(fileURLToPath(import.meta.url)),'../..');
export function compare(output,manifest,baseline){
 baseline=path.resolve(baseline);if(baseline===path.resolve(output))throw Error('Comparison requires a distinct, explicitly selected baseline');
 const before=JSON.parse(fs.readFileSync(path.join(baseline,'manifest.json'),'utf8'));const old=new Map(before.captures.map(c=>[c.key,c]));
 const ledger=JSON.parse(fs.readFileSync(path.join(output,'source-ledger.json'),'utf8'));const oldLedger=fs.existsSync(path.join(baseline,'source-ledger.json'))?JSON.parse(fs.readFileSync(path.join(baseline,'source-ledger.json'),'utf8')):{files:[],contracts:[]};
 const contractKeys=new Set(oldLedger.contracts.flatMap(c=>c.values.map(v=>c.source+'|'+c.selector+'|'+v)));
 manifest.comparison={baselineVersion:before.version,newScreens:manifest.screens.filter(s=>!before.screens.some(b=>b.id===s.id)).map(s=>s.id),removedScreens:before.screens.filter(s=>!manifest.screens.some(b=>b.id===s.id)).map(s=>s.id),sourceChanges:ledger.files.filter(s=>!oldLedger.files.some(b=>b.file===s.file&&b.sha256===s.sha256)).map(s=>s.file),newSelectorValues:ledger.contracts.flatMap(c=>c.values.filter(v=>!contractKeys.has(c.source+'|'+c.selector+'|'+v)).map(value=>({source:c.source,selector:c.selector,value,disposition:'Review new route/state against the inventory; no automatic screen-classification claim.'})))};
 manifest.comparison.unavailableCurrentCaptures=before.captures.filter(b=>!manifest.captures.some(c=>c.key===b.key)).map(b=>({key:b.key,reason:manifest.screens.some(s=>s.id===b.screenId)?'Current selection has no capture; comparison unavailable':'Screen removed from inventory'}));
 for(const c of manifest.captures){const b=old.get(c.key),aFile=c.files?.find(f=>f.kind==='full'),bFile=b?.files?.find(f=>f.kind==='full');c.comparison={status:!b?'new':!aFile||!bFile?'unavailable':aFile.sha256===bFile.sha256?'unchanged':'changed'};
  c.comparison.recovered=!!b&&b.status!=='captured'&&c.status==='captured';
  try{if(aFile&&bFile){if(!path.resolve(baseline,bFile.path).startsWith(baseline+path.sep)||!path.resolve(output,aFile.path).startsWith(path.resolve(output)+path.sep))throw Error('Image path escaped its selected package');const dir='comparison/'+c.screenId;fs.mkdirSync(path.join(output,dir),{recursive:true});const oldPath=dir+'/'+c.variantId+'-'+c.device+'-before.png';fs.copyFileSync(path.join(baseline,bFile.path),path.join(output,oldPath));c.comparison.before=oldPath;
   if(c.comparison.status==='changed'){const diff=dir+'/'+c.variantId+'-'+c.device+'-diff.png';const result=JSON.parse(execFileSync('php',['-d','xdebug.mode=off',path.join(root,'tools/ux-audit/media.php'),'diff',path.join(output,aFile.path),path.join(output,diff),path.join(baseline,bFile.path)],{cwd:root,encoding:'utf8',windowsHide:true,env:{...process.env,XDEBUG_MODE:'off'}}));c.comparison={...c.comparison,diff,...result};}
  }}catch{c.comparison={status:'unavailable',reason:'Previous/current image could not be read or compared; no substitute image was generated.'};}
 }
 return manifest;
}
