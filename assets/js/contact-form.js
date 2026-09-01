const contactForm=document.querySelector('#general-contact-form');
if(contactForm){
  const summary=document.querySelector('#contact-form-errors');
  const confirmation=document.querySelector('#contact-confirmation');
  const submitButton=contactForm.querySelector('[type="submit"]');
  const showError=(message)=>{summary.querySelector('h3').textContent='Your message could not be sent';summary.querySelector('ul').innerHTML='';const item=document.createElement('li');item.textContent=message;summary.querySelector('ul').append(item);summary.hidden=false;summary.focus()};
  contactForm.addEventListener('input',(event)=>event.target.removeAttribute('aria-invalid'));
  contactForm.addEventListener('submit',async(event)=>{event.preventDefault();summary.hidden=true;summary.querySelector('h3').textContent='Please check the highlighted fields';summary.querySelector('ul').innerHTML='';const invalid=[...contactForm.querySelectorAll(':invalid')];if(invalid.length){invalid.forEach((field)=>field.setAttribute('aria-invalid','true'));const names=[...new Set(invalid.map((field)=>field.closest('label')?.textContent.trim().replace(/\s+/g,' ')||'Required field'))];names.forEach((name)=>{const item=document.createElement('li');item.textContent=name;summary.querySelector('ul').append(item)});summary.hidden=false;summary.focus();invalid[0].focus();return;}
    submitButton.disabled=true;submitButton.textContent='Sending…';
    try{const response=await fetch('/api/submit.php',{method:'POST',body:new FormData(contactForm),headers:{Accept:'application/json'}});const result=await response.json().catch(()=>({}));if(!response.ok||!result.success)throw new Error(result.message||'Please try again later or email GreenConservation@outlook.com.');contactForm.hidden=true;confirmation.hidden=false;const reference=confirmation.querySelector('[data-submission-reference]');if(reference&&result.reference)reference.textContent=`Reference: ${result.reference}`;contactForm.reset();confirmation.scrollIntoView({behavior:'smooth',block:'start'});}catch(error){showError(error.message||'Please try again later or email GreenConservation@outlook.com.')}finally{submitButton.disabled=false;submitButton.textContent='Send message'}
  });
  confirmation.querySelector('[data-return-form]')?.addEventListener('click',()=>{confirmation.hidden=true;contactForm.hidden=false;contactForm.scrollIntoView({behavior:'smooth',block:'start'})});
}
