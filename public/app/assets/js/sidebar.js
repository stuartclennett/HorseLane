'use strict';
// Only tab-session preferences under a fresh server-issued sign-in namespace. No identity authority.
document.addEventListener('DOMContentLoaded',()=>{
 const nav=document.querySelector('[data-sidebar-state]');if(!nav)return;
 const groups=[...nav.querySelectorAll('details[data-nav-group]')],scope=nav.dataset.sidebarState,current=nav.dataset.navDestination;
 let saved={groups:{},destination:null};
 if(scope){try{const value=JSON.parse(sessionStorage.getItem('horselane.sidebar.'+scope));if(value&&typeof value.groups==='object'&&value.groups!==null){saved.groups=Object.fromEntries(groups.filter(g=>typeof value.groups[g.dataset.navGroup]==='boolean').map(g=>[g.dataset.navGroup,value.groups[g.dataset.navGroup]]));saved.destination=typeof value.destination==='string'?value.destination:null;}}catch{/* Native disclosures work with unavailable storage. */}}
 const persist=()=>{if(scope){try{sessionStorage.setItem('horselane.sidebar.'+scope,JSON.stringify(saved));}catch{/* Storage is optional. */}}};
 for(const group of groups){const id=group.dataset.navGroup;if(typeof saved.groups[id]==='boolean')group.open=saved.groups[id];if(group.dataset.current&&saved.destination!==current){group.open=true;saved.groups[id]=true;}}
 saved.destination=current;persist();
 for(const group of groups){let last=group.open;group.addEventListener('toggle',()=>{if(group.open===last)return;last=group.open;saved.groups[group.dataset.navGroup]=group.open;persist();});}
});
