'use strict';
document.addEventListener('DOMContentLoaded',()=>{
 const resize=()=>{const canvas=document.createElement('canvas'),c=canvas.getContext('2d');document.querySelectorAll('[data-collection-sort]').forEach(e=>{if(!(e instanceof HTMLSelectElement))return;const s=getComputedStyle(e);c.font=s.font;e.style.width=Math.ceil(c.measureText(e.selectedOptions[0]?.textContent||'').width+65)+'px';e.style.maxWidth='100%';});};document.fonts.ready.then(resize);addEventListener('resize',resize);document.querySelectorAll('[data-collection-sort]').forEach(e=>e.addEventListener('change',resize));
 const show=document.querySelector('.hl-show-selector');if(show){const selected=show.querySelector('[name=class]');selected?.addEventListener('change',()=>show.requestSubmit());}
});