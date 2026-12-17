'use strict';
document.addEventListener('DOMContentLoaded', () => {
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
