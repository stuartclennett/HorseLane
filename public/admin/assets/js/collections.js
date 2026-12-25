'use strict';
document.addEventListener('DOMContentLoaded',()=>{
    for(const [selector,property]of [['body>.hl-topbar','--hl-header-height'],['body>.hl-app-footer','--hl-footer-height']]){const element=document.querySelector(selector);if(!element)continue;const align=()=>document.documentElement.style.setProperty(property,Math.ceil(element.getBoundingClientRect().height)+'px');align();if(typeof ResizeObserver!=='undefined')new ResizeObserver(align).observe(element);else addEventListener('resize',align);}

    document.querySelectorAll('[data-collection-filters]').forEach(form=>{
        const trigger=form.querySelector('[data-filter-open]'),panel=form.querySelector('[data-filter-panel]'),fallback=form.querySelector('details');
        if(!trigger||!panel||typeof HTMLDialogElement==='undefined'){form.querySelectorAll('.hl-primary-filters select').forEach(c=>c.addEventListener('change',()=>form.requestSubmit()));return;}
        form.noValidate=true;const dialog=document.createElement('dialog');dialog.className='hl-filter-dialog';dialog.id=form.id+'-dialog';trigger.setAttribute('aria-controls',dialog.id);trigger.setAttribute('aria-expanded','false');dialog.setAttribute('aria-labelledby',form.id+'-title');dialog.append(panel);form.append(dialog);fallback.hidden=true;trigger.hidden=false;
        const controls=[...panel.querySelectorAll('input,select')],applied=controls.map(c=>({value:c.value,invalid:c.getAttribute('aria-invalid'),described:c.getAttribute('aria-describedby'),error:document.getElementById(c.id+'-error')?.textContent??null}));
        panel.querySelectorAll('[data-filter-cancel]').forEach(b=>b.hidden=false);
        const from=form.querySelector('[name=from]'),to=form.querySelector('[name=to]');
        const validateRange=()=>{if(to)to.setCustomValidity(from?.value&&to.value&&to.value<from.value?'Choose an end date on or after the start date.':'');};
        const selectedLabels=()=>{form.querySelectorAll('select').forEach(c=>{const hint=c.closest('.hl-filter-control')?.querySelector('[data-selected-value]');if(!hint)return;const text=c.selectedOptions[0]?.textContent||'',s=getComputedStyle(c),canvas=document.createElement('canvas'),ctx=canvas.getContext('2d');if(ctx)ctx.font=s.fontWeight+' '+s.fontSize+' '+s.fontFamily;hint.textContent=text;hint.hidden=ctx&&c.clientWidth>0?ctx.measureText(text).width<=c.clientWidth-56:text.length<=36;});};
        form.querySelectorAll('select').forEach(c=>c.addEventListener('change',selectedLabels));document.fonts.ready.then(selectedLabels);
        const restore=()=>{controls.forEach((c,i)=>{const a=applied[i];c.value=a.value;c.classList.toggle('is-invalid',a.invalid==='true');a.invalid?c.setAttribute('aria-invalid',a.invalid):c.removeAttribute('aria-invalid');a.described?c.setAttribute('aria-describedby',a.described):c.removeAttribute('aria-describedby');const feedback=document.getElementById(c.id+'-error');if(feedback){a.error===null?feedback.remove():feedback.textContent=a.error;}});panel.querySelector('[data-client-errors]')?.remove();selectedLabels();validateRange();};
        const open=()=>{restore();if(!dialog.open)dialog.showModal();trigger.setAttribute('aria-expanded','true');selectedLabels();(panel.querySelector('[aria-invalid=true]')||controls[0]||dialog.querySelector('button')).focus();};
        const close=()=>{restore();dialog.close();trigger.setAttribute('aria-expanded','false');trigger.focus();};
        trigger.addEventListener('click',open);panel.querySelectorAll('[data-filter-cancel]').forEach(b=>b.addEventListener('click',close));dialog.addEventListener('cancel',e=>{e.preventDefault();close();});
        controls.forEach(c=>c.addEventListener('input',validateRange));validateRange();
        form.addEventListener('submit',event=>{
            validateRange();const invalid=[...form.elements].filter(c=>c.willValidate&&!c.validity.valid);
            if(!invalid.length){if(dialog.open){dialog.close();trigger.setAttribute('aria-expanded','false');}return;}event.preventDefault();event.stopImmediatePropagation();if(!dialog.open)dialog.showModal();trigger.setAttribute('aria-expanded','true');
            let summary=panel.querySelector('[data-client-errors]');if(!summary){summary=document.createElement('div');summary.className='alert alert-danger';summary.role='alert';summary.tabIndex=-1;summary.dataset.clientErrors='';panel.querySelector('.hl-filter-dialog-title').after(summary);}summary.replaceChildren();
            for(const c of invalid){const link=document.createElement('a');link.href='#'+c.id;link.className='d-block';link.textContent=(c.labels?.[0]?.textContent.trim()||c.name)+': '+c.validationMessage;link.addEventListener('click',e=>{e.preventDefault();c.focus();});summary.append(link);c.classList.add('is-invalid');c.setAttribute('aria-invalid','true');let feedback=document.getElementById(c.id+'-error');if(!feedback){feedback=document.createElement('div');feedback.id=c.id+'-error';feedback.className='invalid-feedback d-block';c.after(feedback);}feedback.textContent=c.validationMessage;c.setAttribute('aria-describedby',feedback.id);}
            summary.focus();
        },true);
        // GET requests have no asynchronous response race. Enter and the submit button work without JS.
        form.querySelectorAll('.hl-primary-filters select').forEach(c=>c.addEventListener('change',()=>form.requestSubmit()));
                const search=form.querySelector('.hl-primary-filters input[type=search]'),submit=form.querySelector('[data-search-submit]');
        if(search){const box=document.createElement('div');box.className='hl-search-box';search.before(box);box.append(search,submit);submit.classList.add('hl-search-icon');submit.setAttribute('aria-label','Search');submit.replaceChildren();const icon=document.createElement('i');icon.className='bi bi-search';icon.setAttribute('aria-hidden','true');submit.append(icon);}
        else if(submit)submit.hidden=true;
        form.querySelectorAll('[data-filter-clear]').forEach(link=>link.addEventListener('click',()=>{const q=form.querySelector('[name=q]');if(q){const url=new URL(link.href);q.value?url.searchParams.set('q',q.value):url.searchParams.delete('q');link.href=url.href;}}));
        if(controls.some(c=>c.getAttribute('aria-invalid')==='true'))open();
    });
    document.querySelectorAll('[data-collection-sort]').forEach(select=>{if(!select.form)return;select.addEventListener('change',()=>select.form.requestSubmit());const submit=select.form.querySelector('button[type=submit],button:not([type])');if(submit)submit.hidden=true;});
    if(location.hash==='#calendar-agenda'){const target=document.getElementById('calendar-agenda');target?.focus({preventScroll:true});}
});
