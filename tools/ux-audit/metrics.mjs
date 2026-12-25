// Conservative DOM measurements. Text over artwork, transparency and disabled opacity need manual judgement.
export function contrastSample(){
 const rgb=s=>{const m=s.match(/^rgba?\(([^)]+)\)$/);if(!m)return null;const a=m[1].split(',').map(Number);return a.length===3||a[3]===1?a.slice(0,3):null;};
 const luminance=c=>{const v=c.map(x=>{x/=255;return x<=.04045?x/12.92:((x+.055)/1.055)**2.4;});return .2126*v[0]+.7152*v[1]+.0722*v[2];};
 let sampled=0;const failures=[];
 for(const e of [...document.querySelectorAll('main h1,main h2,main h3,main p,main span,main a,main label,main button,main small,main th,main td,main summary,main legend')].filter(e=>e.children.length===0&&e.textContent.trim()).slice(0,220)){
  const rect=e.getBoundingClientRect(),style=getComputedStyle(e);if(!rect.width||!rect.height||e.closest('.hl-scenic')||e.closest('[disabled]'))continue;const foreground=rgb(style.color);if(!foreground)continue;
  let background=null,uncertain=false;
  for(let parent=e;parent;parent=parent.parentElement){const s=getComputedStyle(parent);if(Number(s.opacity)!==1||s.backgroundImage!=='none'){uncertain=true;break;}background=rgb(s.backgroundColor);if(background)break;}
  if(uncertain||!background)continue;const a=luminance(foreground),b=luminance(background),ratio=(Math.max(a,b)+.05)/(Math.min(a,b)+.05);const large=parseFloat(style.fontSize)>=24||parseFloat(style.fontSize)>=18.66&&Number(style.fontWeight)>=700;const threshold=large?3:4.5;sampled++;
  if(ratio+.02<threshold&&failures.length<24)failures.push({text:e.textContent.trim().slice(0,100),foreground:style.color,background:background.join(','),ratio:Math.round(ratio*100)/100,threshold,fontSize:style.fontSize});
 }
 return {contrastSampled:sampled,contrastFailures:failures,statusWords:[...document.querySelectorAll('.hl-status')].map(e=>e.textContent.trim()).filter(Boolean).slice(0,30)};
}

// Audit fixtures use Europe/London; date-only requirements are not UTC instants.
export function functionalSample(){
 const parts=new Intl.DateTimeFormat('en-CA',{timeZone:'Europe/London',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date());
 const day=Object.fromEntries(parts.map(p=>[p.type,p.value]));const today=day.year+'-'+day.month+'-'+day.day;
 const overdueInUpcoming=[...document.querySelectorAll('main .hl-agenda-list a')].filter(a=>a.href.includes('kind=due')).map(a=>({date:a.querySelector('time')?.dateTime,title:a.textContent.trim().replace(/\s+/g,' ').slice(0,160)})).filter(a=>a.date&&a.date<today);
 return {blankMaximumRiders:[...document.querySelectorAll('main p')].some(p=>/^Maximum riders:\s*$/.test(p.textContent.trim())),overdueInUpcoming,auditLocalDate:today};
}

// Middleware denial responses may intentionally be plain text rather than the application shell.
export function captureSelector(screen, variant = {}) {
 const status = variant.expectedStatus || screen.expectedStatus || 200;
 if (status >= 400) return "body";
 if (screen.type === "navigation") return "#account-menu";
 return screen.type === "form" ? 'main form[method="post"]' : screen.type === "modal" ? '[role=dialog],.modal.show' : "main,h1";
}
