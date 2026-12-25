'use strict';
document.addEventListener('DOMContentLoaded',()=>{
    const reveal=control=>{for(let p=control?.parentElement;p;p=p.parentElement){if(p.tagName==='DETAILS')p.open=true;}};
    document.querySelectorAll('[data-workflow-form]').forEach(form=>{
        form.querySelectorAll('[aria-invalid="true"],.is-invalid').forEach(reveal);
        form.addEventListener('invalid',event=>reveal(event.target),true);
        form.addEventListener('focusin',event=>reveal(event.target));
    });
    document.querySelectorAll('[data-error-summary] a,[data-client-errors] a').forEach(link=>link.addEventListener('click',()=>{const target=document.getElementById(link.hash.slice(1));reveal(target);target?.focus();}));
});
