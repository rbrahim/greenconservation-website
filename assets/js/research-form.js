const form=document.querySelector('#research-form');
if(form){
  const summary=document.querySelector('#form-errors');
  const confirmation=document.querySelector('#form-confirmation');
  const submitButton=form.querySelector('[type="submit"]');
  const conditionalNames=['hasSamples','hasHazards','hasInterviews','hasCommunity'];
  const showError=(message)=>{summary.querySelector('h3').textContent='Your request could not be submitted';summary.querySelector('ul').innerHTML='';const item=document.createElement('li');item.textContent=message;summary.querySelector('ul').append(item);summary.hidden=false;summary.focus()};
  const updateConditional=(name)=>{const selected=form.querySelector(`[name="${name}"]:checked`);const panel=form.querySelector(`[data-conditional="${name}"]`);if(!panel)return;const show=selected?.value==='yes';panel.hidden=!show;panel.querySelectorAll('textarea,input,select').forEach((field)=>{field.required=show;if(!show){field.value='';field.removeAttribute('aria-invalid')}})};
  conditionalNames.forEach((name)=>{form.querySelectorAll(`[name="${name}"]`).forEach((input)=>input.addEventListener('change',()=>updateConditional(name)));updateConditional(name)});
  form.addEventListener('input',(event)=>event.target.removeAttribute('aria-invalid'));
  form.addEventListener('submit',async(event)=>{event.preventDefault();summary.hidden=true;summary.querySelector('h3').textContent='Please check the highlighted fields';summary.querySelector('ul').innerHTML='';const invalid=[...form.querySelectorAll(':invalid')];if(invalid.length){invalid.forEach((field)=>field.setAttribute('aria-invalid','true'));const names=[...new Set(invalid.map((field)=>field.closest('label, .choice-group, .yes-no')?.textContent.trim().replace(/\s+/g,' ')||'Required field'))];names.slice(0,12).forEach((name)=>{const li=document.createElement('li');li.textContent=name;summary.querySelector('ul').append(li)});summary.hidden=false;summary.focus();invalid[0].focus();return;}
    submitButton.disabled=true;submitButton.textContent='Submitting…';
    try{const response=await fetch('/api/submit.php',{method:'POST',body:new FormData(form),headers:{Accept:'application/json'}});const result=await response.json().catch(()=>({}));if(!response.ok||!result.success)throw new Error(result.message||'Please try again later or contact Green Conservation Foundation.');form.hidden=true;confirmation.hidden=false;const reference=confirmation.querySelector('[data-submission-reference]');if(reference&&result.reference)reference.textContent=`Reference: ${result.reference}`;form.reset();conditionalNames.forEach(updateConditional);confirmation.scrollIntoView({behavior:'smooth',block:'start'});}catch(error){showError(error.message||'Please try again later or contact Green Conservation Foundation.')}finally{submitButton.disabled=false;submitButton.textContent='Submit research request'}
  });
  document.querySelector('[data-return-form]')?.addEventListener('click',()=>{confirmation.hidden=true;form.hidden=false;form.scrollIntoView({behavior:'smooth',block:'start'})});
}
