'use strict';
document.addEventListener('DOMContentLoaded', () => {
    // Shared feedback complements server validation; no submitted value is copied into a message.
    const showFieldError=(control,message)=>{
        if(!control.id)control.id='field-'+Math.random().toString(36).slice(2);
        const id=control.id+'-error';let feedback=document.getElementById(id);
        if(!feedback){feedback=document.createElement('div');feedback.id=id;feedback.className='invalid-feedback d-block';const choices=control.type==='radio'?control.closest('.hl-choice-field'):null;if(choices){choices.append(feedback);choices.classList.add('is-invalid');}else{(control.matches('input[type=checkbox],input[type=radio]')?control.closest('.form-check')||control:control).insertAdjacentElement('afterend',feedback);}}
        feedback.textContent=message;control.classList.add('is-invalid');control.setAttribute('aria-invalid','true');
        control.setAttribute('aria-describedby',[...new Set((control.getAttribute('aria-describedby')||'').split(' ').filter(Boolean).concat(id))].join(' '));
        for(let parent=control.parentElement;parent;parent=parent.parentElement){if(parent.tagName==='DETAILS')parent.open=true;}
        return control;
    };
    const linkError=(control,message,summary)=>{if(!summary)return;const existing=Array.from(summary.querySelectorAll('a')).find(a=>a.getAttribute('href')==='#'+control.id||a.textContent.trim()===message);if(existing){existing.addEventListener('click',()=>control.focus());return;}if(Array.from(summary.querySelectorAll('li,p')).some(e=>e.textContent.trim()===message)||summary.textContent.trim()===message)return;const link=document.createElement('a');link.className='d-block';link.href='#'+control.id;link.textContent=(control.type==='radio'?control.closest('.hl-choice-field')?.querySelector('legend')?.textContent.trim()||control.name:document.querySelector('label[for="'+CSS.escape(control.id)+'"]')?.textContent.trim()||control.name)+': '+message;link.addEventListener('click',()=>control.focus());summary.appendChild(link);};
    document.querySelectorAll('form[data-field-errors]').forEach(form=>{
        const errors=JSON.parse(form.dataset.fieldErrors||'{}');for(const [name,message] of Object.entries(errors)){if(!name)continue;
            const control=Array.from(form.elements).find(c=>(c.name===name||c.name===name+'[]')&&c.matches('input,select,textarea')&&c.type!=='hidden'&&!c.disabled);if(control){showFieldError(control,message);linkError(control,message,document.querySelector('[data-error-summary]'));}
        }
    });
    document.querySelectorAll('form[method="post"]').forEach(form=>form.addEventListener('submit',event=>{
        if(event.submitter?.formNoValidate)return;
        const radioNames=new Set();const invalid=Array.from(form.elements).filter(c=>{if(!c.willValidate||c.validity.valid)return false;if(c.type!=='radio')return true;if(radioNames.has(c.name))return false;radioNames.add(c.name);return true;});if(!invalid.length)return;
        event.preventDefault();let summary=form.querySelector('[data-client-errors]');if(!summary){summary=document.createElement('div');summary.className='alert alert-danger';summary.setAttribute('role','alert');summary.tabIndex=-1;summary.dataset.clientErrors='';form.prepend(summary);}summary.textContent='Please correct the highlighted fields.';
        invalid.forEach(c=>{showFieldError(c,c.validationMessage);linkError(c,c.validationMessage,summary);});summary.focus();
    }));
    // Allow the shared submit handler to present every native field failure accessibly.
    document.querySelectorAll('form[method="post"]').forEach(form=>form.noValidate=true);
    const hireAllDay=document.querySelector('#booking-all_day');if(hireAllDay){const update=()=>{for(const key of ['start-time','end-time']){const control=document.querySelector('#booking-'+key);if(control){control.disabled=hireAllDay.checked;control.closest('.mb-3').hidden=hireAllDay.checked;}}};hireAllDay.addEventListener('change',update);update();}
    const careVenue=document.querySelector('#care-venue-ref');if(careVenue){const updateVenue=()=>{for(const key of ['name','address']){const control=document.querySelector('#care-venue-'+key);if(control){control.closest('.mb-3').hidden=careVenue.value!=='text';control.disabled=careVenue.value!=='text';}}};careVenue.addEventListener('change',updateVenue);updateVenue();}
    const careDate=document.querySelector('#care-date'),careEndDate=document.querySelector('#care-end-date');if(careDate&&careEndDate){let previous=careDate.value;careDate.addEventListener('change',()=>{if(!careEndDate.value||careEndDate.value===previous)careEndDate.value=careDate.value;previous=careDate.value;});}
    const careProvider=document.querySelector('#care-provider-id'),careCategory=document.querySelector('#care-category'),documentType=document.querySelector('#care-document-type');
    if(careProvider&&(careCategory||documentType)){const filterProviders=()=>{const category=documentType?.value||careCategory?.value;const roles={farrier:['farrier'],dental:['vet','dentist'],vaccination:['vet'],veterinary:['vet']}[category]||[];for(const option of careProvider.options){const listed=(option.dataset.providerRoles||'').split(',');const unavailable=option.value!==''&&roles.length&&!listed.some(role=>roles.includes(role));option.hidden=Boolean(unavailable&&!option.selected);option.disabled=Boolean(unavailable&&!option.selected);} };careCategory?.addEventListener('change',filterProviders);documentType?.addEventListener('change',filterProviders);filterProviders();}
    const contactKind=document.querySelector('#record-contact_kind');
    if(contactKind){const updateKind=()=>{const business=contactKind.value==='business';const businessContacts=document.querySelector('#business-contacts');if(businessContacts)businessContacts.hidden=!business;for(const key of ['title','first_name','middle_names','surname','preferred_name','birth_date']){const control=document.querySelector(`#record-${key}`);if(control){control.closest('.mb-3').hidden=business;control.disabled=business;}}const name=document.querySelector('#record-business_name');if(name){name.closest('.mb-3').hidden=!business;name.required=business;name.disabled=!business;}};contactKind.addEventListener('change',updateKind);updateKind();}
    document.querySelectorAll('select[name="contact_id"]').forEach(select=>{
        const input=select.form?.querySelector('input[name="customer_name"]');if(!input)return;
        const update=()=>{input.closest('.mb-3').hidden=select.value!=='0';input.disabled=select.value!=='0';};select.addEventListener('change',update);update();
    });
    document.querySelectorAll('input[type="search"]').forEach(input => {
        if(input.closest('[data-filter-panel]'))return; // Secondary searches are drafts until Apply filters.
        input.addEventListener('input', () => {if(input.value==='') input.form?.requestSubmit();});
    });
    const updateRelationship=select=>{const section=select.closest('[data-repeat-row]')?.querySelector('[data-relationship-description]');if(section)section.hidden=select.value!=='Other';};
    document.querySelectorAll('[data-relationship]').forEach(updateRelationship);
    document.addEventListener('change',event=>{if(event.target.matches('[data-relationship]'))updateRelationship(event.target);});
    document.querySelectorAll('[data-add-row]').forEach(button => button.addEventListener('click', () => {
        const container=document.querySelector(`[data-repeater="${button.dataset.addRow}"]`);
        const template=container?.querySelector('[data-repeat-row]');if(!template)return;
        const clone=template.cloneNode(true);const index=Number(container.dataset.nextIndex||container.children.length);container.dataset.nextIndex=String(index+1);
        clone.querySelectorAll('input,select,textarea').forEach(input => {input.value=input.type==='checkbox'?'1':'';input.checked=false;input.name=input.name.replace(/\[\d+\]/,`[${index}]`);const old=input.id;if(!old)return;input.id=old.replace(/-\d+-/,`-${index}-`);clone.querySelector(`label[for="${old}"]`)?.setAttribute('for',input.id);});
        container.appendChild(clone);clone.querySelectorAll('[data-relationship]').forEach(updateRelationship);clone.querySelector('input:not([type=hidden]),select,textarea')?.focus();
    }));
    document.addEventListener('click',event => {const button=event.target.closest('[data-remove-row]');if(button){const row=button.closest('[data-repeat-row]');const container=row.parentElement;if(container.children.length===1){row.querySelectorAll('input,select,textarea').forEach(input=>{if(input.type==='checkbox')input.checked=false;else input.value='';});row.querySelectorAll('[data-relationship]').forEach(updateRelationship);}else row.remove();}});
    const summary = document.querySelector('[data-error-summary]');
    if (summary) summary.focus();
    const toast = document.getElementById('example-toast');
    document.querySelectorAll('[data-demo-feedback]').forEach(button => {
        button.addEventListener('click', () => {
            if (!toast || !window.bootstrap) return;
            toast.querySelector('[data-toast-body]').textContent = button.dataset.demoFeedback;
            bootstrap.Toast.getOrCreateInstance(toast, {delay: 5000}).show();
        });
    });
    document.querySelectorAll('.hl-section-nav a').forEach(link => {
        link.addEventListener('click', () => {
            document.querySelectorAll('.hl-section-nav a').forEach(item => item.removeAttribute('aria-current'));
            link.setAttribute('aria-current', 'location');
            const sidebar = document.querySelector('.hl-sidebar');
            if (sidebar && window.innerWidth < 992 && window.bootstrap) bootstrap.Offcanvas.getInstance(sidebar)?.hide();
        });
    });
});

// Explicit diary ratings: an untouched slider never posts an observation.
document.querySelectorAll('[data-rating-slider]').forEach(slider=>{const key=slider.dataset.ratingSlider;const chosen=slider.form.querySelector('[data-rating-chosen="'+key+'"]');const output=slider.form.querySelector('[data-rating-output="'+key+'"]');const choose=()=>{chosen.value='1';slider.dataset.rated='true';slider.setAttribute('aria-valuetext',slider.value+' out of 10');output.textContent=slider.value+'/10';};slider.addEventListener('input',choose);slider.addEventListener('change',choose);slider.addEventListener('pointerup',choose);});

// A changed rule needs a fresh preview before either save action is enabled.
document.querySelectorAll('[data-rule-form]').forEach(form=>{const stale=event=>{if(!event.target.matches('input:not([type=hidden]),select,textarea'))return;form.querySelectorAll('[data-rule-save]').forEach(button=>button.disabled=true);form.querySelector('[data-rule-preview-note]').textContent='Rule details changed. Update the preview before saving.';};form.addEventListener('input',stale);form.addEventListener('change',stale);});

// New member details are relevant only when an existing Directory contact is not selected.
document.querySelectorAll('form').forEach(form=>{const select=form.querySelector('#event-contact_id'),fields=form.querySelectorAll('[data-new-member-field]');if(!select||!fields.length)return;const refresh=()=>fields.forEach(field=>{field.hidden=select.value!=='';field.querySelectorAll('input,textarea').forEach(input=>input.disabled=field.hidden);});select.addEventListener('change',refresh);refresh();});

// Rider identity is an explicit selection; a typed name never links another account.
document.querySelectorAll('[data-entry-rider]').forEach(group=>{const choice=group.querySelector('[name$="[rider_choice]"]'),name=group.querySelector('[name$="[rider_name]"]'),form=group.closest('form'),booker=form.querySelector('#event-contact_id'),newName=form.querySelector('#event-new_name');if(!choice||!name)return;const original=name.value;const refresh=()=>{const v=choice.value;name.readOnly=v!=='other';if(v.startsWith('contact:'))name.value=choice.selectedOptions[0].textContent;else if(v==='participant')name.value=booker?(booker.value?booker.selectedOptions[0].textContent:newName?.value??''):original;};choice.addEventListener('change',refresh);booker?.addEventListener('change',refresh);newName?.addEventListener('input',refresh);refresh();});

// Competition-only progressive disclosure; server validation remains authoritative.
document.querySelectorAll('form').forEach(form=>{const type=form.querySelector('#event-class_type_code'),height=form.querySelector('#event-jump_height_cm');if(type&&height){const update=()=>{height.closest('.mb-3').hidden=type.value!=='show-jumping';height.disabled=type.value!=='show-jumping';};type.addEventListener('change',update);update();}const start=form.querySelector('#event-start_date'),close=form.querySelector('#event-entries_close_date');if(start&&close){let edited=close.value!==start.value;const isNew=form.querySelector('[name=revision]')?.value==='0';const end=form.querySelector('#event-end_date');let endEdited=end&&end.value!==start.value;end?.addEventListener('input',()=>endEdited=true);close.addEventListener('input',()=>edited=true);start.addEventListener('change',()=>{if(!close.value||(isNew&&!edited))close.value=start.value;if(end&&isNew&&!endEdited)end.value=start.value;});}});

// A single venue choice, with only its relevant fields enabled.
document.querySelectorAll('[data-event-venue]').forEach(section=>{const choice=section.querySelector('#event-venue_choice'),confirmed=section.querySelector('#event-venue_confirmed');const refresh=()=>section.querySelectorAll('[data-venue-option]').forEach(group=>{group.hidden=group.dataset.venueOption!==choice.value;group.querySelectorAll('input,select,textarea').forEach(control=>control.disabled=group.hidden);});choice.addEventListener('change',()=>{refresh();if(confirmed)confirmed.checked=false;});section.querySelectorAll('#event-location_id,#event-external_venue_id,#event-new_venue_name').forEach(control=>control.addEventListener('change',()=>{if(confirmed)confirmed.checked=false;}));refresh();});
