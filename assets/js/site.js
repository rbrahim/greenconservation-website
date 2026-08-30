const toggle=document.querySelector('.nav-toggle');
const nav=document.querySelector('#primary-nav');
if(toggle&&nav){toggle.addEventListener('click',()=>{const open=toggle.getAttribute('aria-expanded')==='true';toggle.setAttribute('aria-expanded',String(!open));nav.toggleAttribute('data-open',!open)});}
document.querySelectorAll('[data-year]').forEach((node)=>{node.textContent=String(new Date().getFullYear())});
document.querySelectorAll('[data-photo-strip]').forEach((strip)=>{
  const start=Number(strip.dataset.photoStart||0);
  const count=Number(strip.dataset.photoCount||0);
  const fragment=document.createDocumentFragment();
  for(let index=start;index<start+count;index+=1){
    const figure=document.createElement('figure');
    const image=document.createElement('img');
    image.src=`/assets/images/field/photo-${String(index+1).padStart(2,'0')}.avif`;
    image.alt='';
    image.width=480;
    image.height=480;
    image.loading='lazy';
    image.decoding='async';
    figure.append(image);
    fragment.append(figure);
  }
  strip.append(fragment);
});
