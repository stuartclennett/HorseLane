'use strict';
document.addEventListener('DOMContentLoaded',()=>{
    document.querySelectorAll('[data-theme-settings]').forEach(form=>form.addEventListener('submit',event=>{
        if(event.defaultPrevented||!event.submitter?.matches('[data-theme-choice]'))return;
        document.documentElement.dataset.theme=event.submitter.value;
        form.querySelectorAll('[data-theme-choice]').forEach(button=>button.setAttribute('aria-pressed',String(button===event.submitter)));
        form.parentElement.querySelector('[data-theme-status]').textContent='Saving your theme to your account…';
    }));
    // Date-only arithmetic uses the entry's civil zone (UK for new entries), never a fixed demo date.
    const localToday=zone=>new Intl.DateTimeFormat('en-CA',{timeZone:zone,year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());
    const yesterday=today=>{const date=new Date(today+'T12:00:00Z');date.setUTCDate(date.getUTCDate()-1);return date.toISOString().slice(0,10);};
    document.querySelectorAll('[data-diary-form]').forEach(form=>{
        const date=form.querySelector('[name=date]');
        const updateDate=()=>form.querySelectorAll('[data-entry-day]').forEach(button=>{const today=localToday(form.dataset.entryTimezone||'Europe/London');button.setAttribute('aria-pressed',String(button.dataset.entryDay==='today'?date.value===today:button.dataset.entryDay==='yesterday'?date.value===yesterday(today):date.value!==today&&date.value!==yesterday(today)));});
        form.querySelectorAll('[data-entry-day]').forEach(button=>button.addEventListener('click',()=>{
            if(button.dataset.entryDay==='choose'){date.focus();try{date.showPicker();}catch{/* The native date input remains available. */}return;}
            date.value=button.dataset.entryDay==='today'?localToday(form.dataset.entryTimezone||'Europe/London'):yesterday(localToday(form.dataset.entryTimezone||'Europe/London'));date.dispatchEvent(new Event('input',{bubbles:true}));date.dispatchEvent(new Event('change',{bubbles:true}));
        }));
        date?.addEventListener('input',updateDate);if(date)updateDate();
        const updateHorse=()=>{const radio=form.querySelector('input[name=horse]:checked');const name=radio?.closest('label').querySelector('span')?.textContent.trim()||form.querySelector('.hl-fixed-horse strong')?.textContent.trim()||'';
            const prompt=form.querySelector('[data-diary-prompt]'),reflection=form.querySelector('[data-diary-reflection]');if(prompt)prompt.textContent=name?'How did you and '+name+' get on?':'What did you get up to?';if(reflection)reflection.textContent='How was '+(name||'your horse')+'?';};
        form.querySelectorAll('input[name=horse]').forEach(radio=>radio.addEventListener('change',updateHorse));updateHorse();
    });
    document.querySelectorAll('[data-horse-editor]').forEach(form=>{
        const input=form.querySelector('[name=photo]'),remove=form.querySelector('[name=remove_photo]'),frame=form.querySelector('[data-photo-preview]'),status=form.querySelector('[data-photo-status]');
        if(!input||!frame)return;const original=frame.innerHTML;let generation=0;
        const reset=()=>{generation++;frame.innerHTML=original;input.setCustomValidity('');};
        remove?.addEventListener('change',()=>{reset();if(remove.checked){input.value='';frame.replaceChildren();const message=document.createElement('p');message.className='hl-muted';message.textContent='The photo will be removed when you save.';frame.append(message);status.textContent='Removal is selected. Cancel to keep the saved photo.';}else{status.textContent='The saved photo is unchanged.';}});
        input.addEventListener('change',()=>{
            reset();const file=input.files[0];if(!file){status.textContent='No replacement selected. The saved photo is unchanged.';return;}
            if(remove)remove.checked=false;
            if(!['image/jpeg','image/png','image/webp'].includes(file.type)||file.size>8*1024*1024){input.setCustomValidity('Choose a JPEG, PNG or WebP up to 8 MiB.');status.textContent='This replacement cannot be used. The saved photo is unchanged.';return;}
            const version=generation,reader=new FileReader();reader.onload=()=>{if(version!==generation)return;const image=new Image();image.alt='Selected replacement — not saved yet';image.onload=()=>{if(version!==generation)return;if(image.naturalWidth*image.naturalHeight>24000000){input.setCustomValidity('Choose a photograph no larger than 24 megapixels.');status.textContent='This replacement is too large. The saved photo is unchanged.';return;}frame.replaceChildren(image);status.textContent='Replacement selected. It will be stored only when you save.';};image.onerror=()=>{if(version===generation){input.setCustomValidity('Choose a readable JPEG, PNG or WebP photograph.');status.textContent='The replacement could not be previewed. The saved photo is unchanged.';}};image.src=reader.result;};reader.readAsDataURL(file);
        });
    });
});
