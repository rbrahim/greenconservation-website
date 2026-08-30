const toggle=document.querySelector('.nav-toggle');
const nav=document.querySelector('#primary-nav');
if(toggle&&nav){toggle.addEventListener('click',()=>{const open=toggle.getAttribute('aria-expanded')==='true';toggle.setAttribute('aria-expanded',String(!open));nav.toggleAttribute('data-open',!open)});}
document.querySelectorAll('[data-year]').forEach((node)=>{node.textContent=String(new Date().getFullYear())});
let lightbox;
let lightboxImage;
let lightboxStatus;
let activePhotos=[];
let activePhotoIndex=0;

const showPhoto=(index)=>{
  if(!lightbox||!activePhotos.length)return;
  activePhotoIndex=(index+activePhotos.length)%activePhotos.length;
  const photo=activePhotos[activePhotoIndex];
  lightboxImage.src=photo.src;
  lightboxImage.alt=photo.alt;
  lightboxStatus.textContent=`Photo ${activePhotoIndex+1} of ${activePhotos.length}`;

  [-1,1].forEach((offset)=>{
    const adjacent=new Image();
    adjacent.src=activePhotos[(activePhotoIndex+offset+activePhotos.length)%activePhotos.length].src;
  });
};

const ensureLightbox=()=>{
  if(lightbox)return;
  lightbox=document.createElement('dialog');
  lightbox.className='lightbox';
  lightbox.setAttribute('aria-label','Full-size field photographs');
  lightbox.innerHTML=`<div class="lightbox-frame">
    <button class="lightbox-close" type="button" aria-label="Close full-size photograph">×</button>
    <button class="lightbox-nav lightbox-prev" type="button" aria-label="Previous photograph">‹</button>
    <figure><img alt=""><figcaption aria-live="polite"></figcaption></figure>
    <button class="lightbox-nav lightbox-next" type="button" aria-label="Next photograph">›</button>
  </div>`;
  document.body.append(lightbox);
  lightboxImage=lightbox.querySelector('img');
  lightboxStatus=lightbox.querySelector('figcaption');
  lightbox.querySelector('.lightbox-close').addEventListener('click',()=>lightbox.close());
  lightbox.querySelector('.lightbox-prev').addEventListener('click',()=>showPhoto(activePhotoIndex-1));
  lightbox.querySelector('.lightbox-next').addEventListener('click',()=>showPhoto(activePhotoIndex+1));
  lightbox.addEventListener('click',(event)=>{if(event.target===lightbox)lightbox.close()});
  lightbox.addEventListener('keydown',(event)=>{
    if(event.key==='ArrowLeft'){event.preventDefault();showPhoto(activePhotoIndex-1)}
    if(event.key==='ArrowRight'){event.preventDefault();showPhoto(activePhotoIndex+1)}
    if(event.key==='Escape'){event.preventDefault();lightbox.close()}
  });
  lightbox.addEventListener('close',()=>document.body.classList.remove('lightbox-open'));
};

document.querySelectorAll('[data-photo-strip]').forEach((strip)=>{
  const start=Number(strip.dataset.photoStart||0);
  const count=Number(strip.dataset.photoCount||0);
  const fragment=document.createDocumentFragment();
  const photos=[];
  for(let index=start;index<start+count;index+=1){
    const src=`/assets/images/field/photo-${String(index+1).padStart(2,'0')}.avif`;
    const alt=`Green Conservation field photograph ${index+1}`;
    const figure=document.createElement('figure');
    const button=document.createElement('button');
    button.type='button';
    button.className='photo-trigger';
    button.setAttribute('aria-label',`Open field photograph ${index+1} in full screen`);
    const image=document.createElement('img');
    image.src=src;
    image.alt=alt;
    image.width=480;
    image.height=480;
    image.loading='lazy';
    image.decoding='async';
    button.append(image);
    figure.append(button);
    fragment.append(figure);
    const photoIndex=photos.length;
    photos.push({src,alt});
    button.addEventListener('click',()=>{
      ensureLightbox();
      activePhotos=photos;
      showPhoto(photoIndex);
      document.body.classList.add('lightbox-open');
      lightbox.showModal();
      lightbox.querySelector('.lightbox-close').focus();
    });
  }
  strip.append(fragment);
});
