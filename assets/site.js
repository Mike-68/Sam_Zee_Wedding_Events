document.querySelectorAll('input[type="date"]').forEach(el=>{if(!el.min)el.min=new Date().toISOString().split('T')[0]});

document.querySelectorAll('[data-hero-slider]').forEach(slider=>{
  const slides=[...slider.querySelectorAll('[data-hero-slide]')];
  if(slides.length<2)return;

  const dots=[...slider.querySelectorAll('[data-hero-to]')];
  const reducedMotion=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let active=slides.findIndex(slide=>slide.classList.contains('is-active'));
  let timer;

  const showSlide=index=>{
    active=(index+slides.length)%slides.length;
    slides.forEach((slide,i)=>{
      const selected=i===active;
      slide.classList.toggle('is-active',selected);
      slide.setAttribute('aria-hidden',selected?'false':'true');
      slide.inert=!selected;
      const video=slide.querySelector('video');
      if(video){
        if(selected){
          if(!reducedMotion){
            const play=video.play();
            if(play&&typeof play.catch==='function')play.catch(()=>{});
          }
        }else{
          video.pause();
        }
      }
    });
    dots.forEach((dot,i)=>dot.setAttribute('aria-current',i===active?'true':'false'));
  };

  const stop=()=>window.clearInterval(timer);
  const start=()=>{
    stop();
    if(!reducedMotion&&!slider.matches(':hover')&&!slider.contains(document.activeElement)){
      timer=window.setInterval(()=>showSlide(active+1),7000);
    }
  };

  slider.querySelector('[data-hero-controls]').addEventListener('click',event=>{
    const button=event.target.closest('button');
    if(!button)return;
    if(button.hasAttribute('data-hero-prev'))showSlide(active-1);
    else if(button.hasAttribute('data-hero-next'))showSlide(active+1);
    else if(button.hasAttribute('data-hero-to'))showSlide(Number(button.dataset.heroTo));
    start();
  });
  slider.addEventListener('mouseenter',stop);
  slider.addEventListener('mouseleave',start);
  slider.addEventListener('focusin',stop);
  slider.addEventListener('focusout',event=>{
    if(!slider.contains(event.relatedTarget))start();
  });
  slider.setAttribute('data-hero-slider-ready','');
  showSlide(active<0?0:active);
  start();
});