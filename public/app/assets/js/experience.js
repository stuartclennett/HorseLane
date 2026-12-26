'use strict';
document.documentElement.classList.add('js');
document.addEventListener('DOMContentLoaded',()=>{
    // The server provides the complete, authorised choice list; search does not fetch people/horses.
    document.querySelectorAll('[data-horse-search]').forEach(search=>{
        const select=search.form.querySelector('[data-horse-picker]');
        const choices=Array.from(select.options).map(o=>({value:o.value,text:o.textContent}));
        search.addEventListener('input',()=>{
            const selected=select.value,term=search.value.trim().toLocaleLowerCase('en-GB');
            select.replaceChildren(...choices.filter(o=>o.value==='all'||o.value===selected||o.text.toLocaleLowerCase('en-GB').includes(term)).map(o=>new Option(o.text,o.value,false,o.value===selected)));
        });
    });
    const choose=(key,value)=>{
        const slider=document.querySelector('[data-rating-slider="'+key+'"]');if(!slider)return;
        const number=Number(value);if(!Number.isInteger(number)||number<1||number>10)return;
        slider.value=String(number);slider.dispatchEvent(new Event('input',{bubbles:true}));
        const alternative=document.querySelector('[data-rating-number="'+key+'"]');if(alternative)alternative.value=slider.value;
    };
    document.querySelectorAll('[data-rating-number]').forEach(control=>control.addEventListener('input',()=>choose(control.dataset.ratingNumber,control.value)));
    document.querySelectorAll('[data-rating-step]').forEach(button=>button.addEventListener('click',()=>{
        const key=button.dataset.ratingStep,slider=document.querySelector('[data-rating-slider="'+key+'"]');
        choose(key,Math.max(1,Math.min(10,Number(slider.value)+Number(button.dataset.step))));
    }));
    document.querySelectorAll('[data-rating-accept]').forEach(button=>button.addEventListener('click',()=>choose(button.dataset.ratingAccept,document.querySelector('[data-rating-slider="'+button.dataset.ratingAccept+'"]').value)));
    document.querySelectorAll('[data-rating-slider]').forEach(slider=>slider.addEventListener('input',()=>{
        const number=document.querySelector('[data-rating-number="'+slider.dataset.ratingSlider+'"]');if(number)number.value=slider.value;
    }));
    document.querySelectorAll('[data-diary-form],form.hl-record-form,form[data-draft-form]').forEach(form=>{
        const values=()=>JSON.stringify(Array.from(form.elements).filter(e=>e.name&&!['submit','button'].includes(e.type)&&(e.type!=='hidden'||e.name.endsWith('_chosen'))).map(e=>[e.name,['checkbox','radio'].includes(e.type)?e.checked:(e.multiple?Array.from(e.selectedOptions).map(o=>o.value):e.value)]));const original=values(),failed=!!document.querySelector('[data-error-summary]');let dirty=failed;document.addEventListener('submit',event=>{if(!event.defaultPrevented&&event.target instanceof HTMLFormElement&&event.target.getAttribute('action')?.includes('/account/logout'))dirty=false;});form.addEventListener('input',()=>{dirty=failed||values()!==original;});form.addEventListener('change',()=>{dirty=failed||values()!==original;});
        form.addEventListener('submit',event=>{if(!event.defaultPrevented)dirty=false;});
        window.addEventListener('beforeunload',event=>{if(dirty){event.preventDefault();event.returnValue='';}});
    });
    document.querySelectorAll('form[method="post"]').forEach(form=>form.addEventListener('submit',event=>{
        if(event.defaultPrevented)return;
        if(form.dataset.submitting==='true'){event.preventDefault();return;}
        form.dataset.submitting='true';form.setAttribute('aria-busy','true');
        // Let the browser include the successful submit button's action value first.
        setTimeout(()=>form.querySelectorAll('button[type="submit"],button:not([type])').forEach(button=>{if(!button.disabled){button.dataset.uxDisabled='';button.disabled=true;}}),0);
    }));
    window.addEventListener('pageshow',()=>document.querySelectorAll('form[data-submitting]').forEach(form=>{
        delete form.dataset.submitting;form.removeAttribute('aria-busy');
        form.querySelectorAll('[data-ux-disabled]').forEach(button=>{button.disabled=false;delete button.dataset.uxDisabled;});
    }));
    document.querySelectorAll('[data-photo-view]').forEach(link=>link.addEventListener('click',event=>{
        if(!window.bootstrap||!link.getAttribute('href').startsWith('/index.php/account/records?'))return;
        event.preventDefault();let modal=document.getElementById('horse-photo-dialog');
        if(!modal){modal=document.createElement('div');modal.id='horse-photo-dialog';modal.className='modal fade hl-photo-dialog';modal.tabIndex=-1;modal.setAttribute('aria-labelledby','horse-photo-title');
            modal.innerHTML='<div class="modal-dialog modal-dialog-centered modal-xl"><div class="modal-content"><div class="modal-header"><h2 id="horse-photo-title" class="modal-title h5"></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close photograph"></button></div><div class="modal-body"><img alt=""></div></div></div>';document.body.append(modal);}
        modal.querySelector('h2').textContent=link.getAttribute('aria-label');modal.querySelector('img').src=link.href;modal.querySelector('img').alt=link.querySelector('img')?.alt||'Horse photograph';
        modal.addEventListener('hidden.bs.modal',()=>{modal.querySelector('img').removeAttribute('src');link.focus();},{once:true});bootstrap.Modal.getOrCreateInstance(modal).show(link);
    }));
    document.querySelectorAll('[data-slot-picker]').forEach(form=>{
        const output=form.querySelector('[data-slot-total]');if(!output)return;
        const update=()=>{const selected=Array.from(form.querySelectorAll('input[data-slot-pence]:checked'));const pence=selected.reduce((sum,input)=>sum+Number(input.dataset.slotPence),0);output.textContent=selected.length?selected.length+' period'+(selected.length===1?'':'s')+' · £'+Math.floor(pence/100)+'.'+String(pence%100).padStart(2,'0')+' total — no reservation yet':'Choose an available time to see the total.';};
        form.addEventListener('change',update);update();
    });
});
document.addEventListener('error',event=>{
    const image=event.target;if(!(image instanceof HTMLImageElement))return;
    if(image.classList.contains('hl-scene-art')){image.hidden=true;return;}
    if(image.closest('.hl-horse-card-image,.hl-horse-portrait')){const fallback=document.createElement('span');fallback.className='hl-photo-placeholder';fallback.textContent='Photograph unavailable';fallback.dataset.photoFailed='true';fallback.setAttribute('role','img');fallback.setAttribute('aria-label','Horse photograph failed to load');image.replaceWith(fallback);}
},true);
