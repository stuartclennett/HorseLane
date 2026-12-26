import fs from 'node:fs';
export const presentationRequirements=JSON.parse(fs.readFileSync(new URL('./presentation-requirements.json',import.meta.url),'utf8'));
export function requirementsFor(id,status=200){
 if(status>=400)return {};
 const out={},apply=name=>{const f=presentationRequirements.families[name];if(!f)throw Error('Unknown presentation family: '+name);for(const parent of f.inherits||[])apply(parent);Object.assign(out,f);};
 if(/^(my|app)\./.test(id)&&!id.includes('.auth.'))apply('application');
 for(const p of presentationRequirements.patterns)if(new RegExp(p.match).test(id))p.families.forEach(apply);
 for(const name of presentationRequirements.screens[id]||[])apply(name);
 return out;
}
// Serializable browser measurement, shared by full audit and focused real-HTTPS captures.
export function presentationSample(r){
 const failures=[],require=(ok,label)=>{if(!ok)failures.push(label);},visible=e=>!!e&&e.getBoundingClientRect().width>0&&e.getBoundingClientRect().height>0&&getComputedStyle(e).visibility!=='hidden',hero=document.querySelector('main .hl-scene-heading');
 if(r.shell){require(!!document.querySelector('.hl-shell'),'application frame');require(!!document.querySelector('#account-menu'),'sidebar');const groups=[...document.querySelectorAll('#account-menu .hl-account-nav-group')];require(groups.every(g=>!!g.querySelector('details > summary[aria-controls]')),'independent sidebar disclosures');require(!document.querySelector('#account-menu details[name],#account-menu [class*=bi-chevron]'),'non-directional navigation leaves');const body=document.querySelector('#account-menu .offcanvas-body');if(innerWidth>=992&&body)require(getComputedStyle(body).overflowY==='visible','natural desktop navigation flow');}
 if(r.themes)require(r.themes.includes(document.documentElement.dataset.theme),'supported account theme');
 if(r.responsive)require(document.documentElement.scrollWidth<=innerWidth+2,'responsive page bounds');
 if(r.seasonal){require(visible(hero),'seasonal hero');const month=Number(new Intl.DateTimeFormat('en',{timeZone:'Europe/London',month:'numeric'}).format(new Date())),season=month>=3&&month<=5?'spring':month>=6&&month<=8?'summer':month>=9&&month<=11?'autumn':'winter';require(hero?.dataset.season===season,'current approved season');const image=hero?.querySelector('.hl-scene-art');require(visible(image)&&image.complete&&image.naturalWidth>0,'seasonal artwork loads');require(image?.getAttribute('src')===`/assets/banners/${r.scene||hero?.dataset.scene}/${season}.webp`,'approved scene artwork');}
 if(r.filters)require(!!document.querySelector('[data-collection-filters]'),'shared collection filters');
 const cards=[...document.querySelectorAll('.hl-horse-card')];
 if(r.recordLinks)require(cards.every(c=>!!c.querySelector('h2 a,h3 a')),'primary record hyperlinks');
 if(r.horseCards)require(cards.length>0||!!document.querySelector('[data-collection-empty],.hl-empty-state'),'horse cards or explicit empty state');
 if(r.portrait)require(visible(hero?.querySelector('.hl-horse-portrait')),'individual photograph or placeholder');
 const photos=[...document.querySelectorAll('.hl-horse-card-image,.hl-horse-portrait')].map(box=>{const i=box.querySelector('img'),fallback=box.querySelector('.hl-photo-placeholder');return {loaded:visible(i)&&i.complete&&i.naturalWidth>0,placeholder:visible(fallback),failed:!!box.querySelector('[data-photo-failed]')};});
 if(r.portrait||r.horseCards)require(photos.every(p=>(p.loaded||p.placeholder)&&!p.failed),'horse photos load or intentional missing-photo placeholder');
 const action=hero?.dataset.recordAction;
 if(action){const links=[...document.querySelectorAll('main a')].filter(a=>a.textContent.trim()===action);require(links.length===1&&hero.contains(links[0])&&visible(links[0]),'authorised primary action once within hero');}
 if(r.active){const current=[...document.querySelectorAll('#account-menu a[aria-current=page]')];require(current.length===1&&current[0].dataset.navKey===r.active,'Horses current; Dashboard inactive');}
 for(const title of r.groups||[]){const group=[...document.querySelectorAll('main [data-record-actions]')].find(g=>g.querySelector('h2')?.textContent===title);require(visible(group),'action group '+title);}
 for(const [title,actions] of Object.entries(r.groupActions||{})){const group=[...document.querySelectorAll('main [data-record-actions]')].find(g=>g.querySelector('h2')?.textContent===title);const links=[...group?.querySelectorAll('a')||[]];for(const action of actions)require(links.some(a=>a.textContent.trim()===action),'authorised grouped action '+action);if(title==='Livery management'){const names=links.map(a=>a.textContent.trim());require(names.includes('Record arrival')||names.includes('Move / change livery')&&names.includes('Record departure'),'current livery actions');}if(innerWidth>=1200&&links.length){const row=links[0].parentElement,needed=links.reduce((n,a)=>n+a.getBoundingClientRect().width,0)+(parseFloat(getComputedStyle(row).columnGap)||0)*(links.length-1);if(needed<=row.clientWidth)require(links.every(a=>Math.abs(a.getBoundingClientRect().top-links[0].getBoundingClientRect().top)<2),'desktop action row '+title);}}
 return {failures,photos,scene:hero?.dataset.scene||null,season:hero?.dataset.season||null};
}
