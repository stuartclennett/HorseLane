import {sleep} from './cdp.mjs';
export async function sidebarChecks(p,check){
 const ids=await p.evaluate('[...document.querySelectorAll("#account-menu details[data-nav-group]")].map(e=>e.dataset.navGroup)');
 check(ids.length>0,'Sidebar groups exist');
 check(await p.evaluate('document.querySelectorAll("#account-menu .hl-account-nav-group").length===document.querySelectorAll("#account-menu details>summary[aria-controls]").length'),'Every group has a native disclosure');
 check(await p.evaluate('!document.querySelector("#account-menu [class*=bi-chevron]")&&!document.querySelector("#account-menu details[name]")'),'No directional leaf icons or mutually exclusive accordion');
 const snapshot=()=>p.evaluate('Object.fromEntries([...document.querySelectorAll("#account-menu details[data-nav-group]")].map(e=>[e.dataset.navGroup,e.open]))');
 const initial=await snapshot();
 for(const id of ids){const selector=`#account-menu details[data-nav-group="${id}"]`;
  const target=await p.evaluate(`(()=>{const e=document.querySelector(${JSON.stringify(selector+' > summary')});e.scrollIntoView({block:'center'});const r=e.getBoundingClientRect();return {x:r.x+r.width/2,y:r.y+r.height/2}})()`);
  await p.send('Input.dispatchMouseEvent',{type:'mousePressed',button:'left',clickCount:1,...target});await p.send('Input.dispatchMouseEvent',{type:'mouseReleased',button:'left',clickCount:1,...target});await sleep(35);
  let state=await snapshot();check(state[id]!==initial[id],'Mouse toggles '+id);check(ids.every(other=>other===id||state[other]===initial[other]),'Disclosure independence '+id);
  await p.send('Input.dispatchKeyEvent',{type:'keyDown',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});await p.send('Input.dispatchKeyEvent',{type:'keyUp',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});
  await p.evaluate(`document.querySelector(${JSON.stringify(selector+' > summary')}).focus()`);
  check(await p.evaluate('getComputedStyle(document.activeElement).outlineStyle!=="none"'),'Visible disclosure focus '+id);
  await p.send('Input.dispatchKeyEvent',{type:'keyDown',key:' ',code:'Space',windowsVirtualKeyCode:32,text:' '});await p.send('Input.dispatchKeyEvent',{type:'keyUp',key:' ',code:'Space',windowsVirtualKeyCode:32});await sleep(35);
  state=await snapshot();check(state[id]===initial[id],'Keyboard toggles '+id);
  await p.evaluate(`document.querySelector(${JSON.stringify(selector)}).open=false;document.querySelector(${JSON.stringify(selector+' > summary')}).focus()`);await sleep(35);
  check(await p.evaluate(`!document.querySelector(${JSON.stringify(selector+' .hl-nav-group-links')}).checkVisibility()`),'Collapsed content hidden '+id);
  await p.send('Input.dispatchKeyEvent',{type:'keyDown',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});await p.send('Input.dispatchKeyEvent',{type:'keyUp',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});
  check(await p.evaluate(`!document.querySelector(${JSON.stringify(selector)}).contains(document.activeElement)`),'Collapsed links leave Tab order '+id);
  await p.evaluate(`document.querySelector(${JSON.stringify(selector)}).open=${initial[id]}`);await sleep(35);
 }
 check(await p.evaluate('document.querySelectorAll("#account-menu a[aria-current=page]").length<=1'),'At most one actual current destination');
 await p.evaluate('window.scrollTo(0,0)');
}
