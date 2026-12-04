(() => {
      document.documentElement.classList.add('js');
  const header = document.getElementById('siteHeader');
  const toggle = document.getElementById('menuToggle');
  if (toggle && header) {
    toggle.addEventListener('click', () => header.classList.toggle('is-open'));
  }

  const reveals = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && reveals.length) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.14, rootMargin: '0px 0px -40px 0px' });
    reveals.forEach((el) => io.observe(el));
  } else {
    reveals.forEach((el) => el.classList.add('is-visible'));
  }
    // Safety net: never leave reveal content hidden if the observer stalls.
  setTimeout(() => {
    document.querySelectorAll('.reveal:not(.is-visible)').forEach((el) => el.classList.add('is-visible'));
  }, 1200);

  // Preserve lang when navigating same-page query switches
  document.querySelectorAll('.lang-switch a').forEach((a) => {
    a.addEventListener('click', (e) => {
      const url = new URL(window.location.href);
      url.searchParams.set('lang', a.getAttribute('href')?.includes('en') ? 'en' : 'ar');
      e.preventDefault();
      window.location.href = url.toString();
    });
  });

  const mainImg = document.getElementById('galleryMainImg');
  document.querySelectorAll('.gallery-thumb').forEach((btn) => {
    btn.addEventListener('click', () => {
      const src = btn.getAttribute('data-src');
      if (mainImg && src) {
        mainImg.src = src;
      }
      document.querySelectorAll('.gallery-thumb').forEach((b) => b.classList.remove('is-active'));
      btn.classList.add('is-active');
    });
  });

  // Track call / whatsapp intent lightly
  document.querySelectorAll('a[href^="tel:"], a[href*="wa.me"]').forEach((a) => {
    a.addEventListener('click', () => {
      try {
        const kind = a.getAttribute('href')?.includes('wa.me') ? 'whatsapp' : 'call';
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push({ event: 'contact_click', kind });
      } catch (_) {}
    });
  });
  // Gallery marquee (Part D.2): pause the auto-scroll while the visitor holds it.
document.querySelectorAll('.gallery-marquee').forEach((mq) => {
  const pause = () => mq.classList.add('paused');
  const resume = () => mq.classList.remove('paused');
  mq.addEventListener('pointerdown', pause);
  mq.addEventListener('pointerup', resume);
  mq.addEventListener('pointercancel', resume);
  mq.addEventListener('pointerleave', resume);
});
})();
