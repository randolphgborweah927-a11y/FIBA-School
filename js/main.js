document.addEventListener('DOMContentLoaded',function(){
  // Smooth scroll for internal links
  document.querySelectorAll('a[href^="#"]').forEach(a=>{
    a.addEventListener('click',function(e){
      e.preventDefault();
      const target=document.querySelector(this.getAttribute('href'));
      if(target) target.scrollIntoView({behavior:'smooth'});
    });
  });

  // Simple gallery lightbox
  const galleryItems=document.querySelectorAll('.gallery-item');
  if(galleryItems.length){
    galleryItems.forEach(it=>{
      it.addEventListener('click',()=>{
        const src=it.querySelector('img').getAttribute('src');
        const lb=document.createElement('div');lb.className='lightbox';
        const img=document.createElement('img');img.src=src;lb.appendChild(img);
        lb.addEventListener('click',()=>lb.remove());
        document.body.appendChild(lb);
      });
    });
  }

  // Basic contact form validation (frontend only)
  const contactForm=document.getElementById('contactForm');
  if(contactForm){
    contactForm.addEventListener('submit',function(e){
      e.preventDefault();
      const name=this.querySelector('[name=name]');
      const email=this.querySelector('[name=email]');
      const message=this.querySelector('[name=message]');
      if(!name.value.trim()||!email.value.trim()||!message.value.trim()){
        alert('Please fill in all required fields.');
        return;
      }
      alert('Thanks — message prepared to send (frontend demo).');
      this.reset();
    });
  }
});
