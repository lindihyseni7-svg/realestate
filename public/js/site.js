// Small progressive enhancements; every page works without JavaScript.
(() => {
  const navToggle = document.querySelector('[data-nav-toggle]');
  const nav = document.getElementById('site-nav');
  navToggle?.addEventListener('click', () => {
    const open = nav.classList.toggle('is-open');
    navToggle.setAttribute('aria-expanded', String(open));
  });

  const filters = document.getElementById('filters');
  document.querySelector('[data-filters-toggle]')?.addEventListener('click', () => {
    filters?.classList.toggle('is-open');
  });

  document.querySelectorAll('[data-autosubmit]').forEach((el) => {
    el.addEventListener('change', () => el.form.submit());
  });

  // Listing gallery: thumbnails, arrows and keyboard.
  const gallery = document.querySelector('[data-gallery]');
  if (gallery) {
    const main = gallery.querySelector('[data-gallery-main]');
    const thumbs = [...gallery.querySelectorAll('[data-gallery-thumb]')];
    const counter = gallery.querySelector('[data-gallery-index]');
    let index = 0;

    const show = (i) => {
      if (!thumbs.length) return;
      index = (i + thumbs.length) % thumbs.length;
      main.src = thumbs[index].dataset.galleryThumb;
      thumbs.forEach((t, n) => t.setAttribute('aria-current', String(n === index)));
      thumbs[index].scrollIntoView({ block: 'nearest', inline: 'nearest' });
      if (counter) counter.textContent = String(index + 1);
    };

    thumbs.forEach((t, n) => t.addEventListener('click', () => show(n)));
    gallery.querySelector('[data-gallery-prev]')?.addEventListener('click', () => show(index - 1));
    gallery.querySelector('[data-gallery-next]')?.addEventListener('click', () => show(index + 1));
    document.addEventListener('keydown', (e) => {
      if (e.target.closest('input, textarea, select')) return;
      if (e.key === 'ArrowLeft') show(index - 1);
      if (e.key === 'ArrowRight') show(index + 1);
    });
    // Preload the next photos once the page is idle.
    (window.requestIdleCallback || setTimeout)(() => thumbs.slice(1, 4).forEach((t) => { new Image().src = t.dataset.galleryThumb; }));
  }

  // Prevent double submits.
  document.querySelectorAll('form[method="post"]').forEach((form) => {
    form.addEventListener('submit', () => {
      form.querySelectorAll('button[type="submit"]').forEach((b) => { b.disabled = true; });
    });
  });
})();
