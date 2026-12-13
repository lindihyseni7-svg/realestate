// Progressive enhancements for the public site. Every page also works without JavaScript.
(() => {
  const body = document.body;
  const base = body.dataset.base || '';
  const loggedIn = body.dataset.auth === '1';
  const csrf = body.dataset.csrf || '';
  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];
  const euro = (n) => `${Math.round(n).toLocaleString('de-DE')} €`;
  const store = {
    get(key) {
      try { return JSON.parse(localStorage.getItem(key) || '[]').map(Number).filter(Boolean); } catch { return []; }
    },
    set(key, ids) {
      try { localStorage.setItem(key, JSON.stringify(ids)); } catch { /* private mode */ }
    },
  };

  /* ---------- Navigation ---------- */
  const navToggle = $('[data-nav-toggle]');
  const nav = $('#site-nav');
  navToggle?.addEventListener('click', () => {
    const open = nav.classList.toggle('is-open');
    navToggle.setAttribute('aria-expanded', String(open));
  });

  // Close the account menu when clicking elsewhere or pressing Escape.
  const menu = $('.account-menu');
  document.addEventListener('click', (e) => { if (menu?.open && !menu.contains(e.target)) menu.open = false; });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && menu?.open) menu.open = false; });

  const filters = $('#filters');
  $('[data-filters-toggle]')?.addEventListener('click', (e) => {
    const open = filters?.classList.toggle('is-open');
    e.currentTarget.setAttribute('aria-expanded', String(Boolean(open)));
  });

  /* ---------- Forms ---------- */
  $$('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form?.requestSubmit ? el.form.requestSubmit() : el.form?.submit()));

  $$('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => { if (!window.confirm(form.dataset.confirm)) e.preventDefault(); });
  });

  // Stop double submits on slow hosting: disable the button once the form is sent.
  $$('form[data-once]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (form.dataset.sent) { e.preventDefault(); return; }
      if (!form.checkValidity()) return;
      form.dataset.sent = '1';
      $$('button[type="submit"]', form).forEach((b) => { b.disabled = true; b.setAttribute('aria-busy', 'true'); });
    });
  });

  // Password strength hint on the register and reset forms.
  $$('[data-strength]').forEach((input) => {
    const label = $('[data-strength-label]', input.form);
    if (!label) return;
    const initial = label.textContent;
    input.addEventListener('input', () => {
      const v = input.value;
      if (!v) { label.textContent = initial; label.style.color = ''; return; }
      let score = 0;
      if (v.length >= 8) score++;
      if (v.length >= 12) score++;
      if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
      if (/\d/.test(v)) score++;
      if (/[^A-Za-z0-9]/.test(v)) score++;
      const levels = [['Shumë i dobët', '#a3302a'], ['I dobët', '#a3302a'], ['Mesatar', '#93570f'], ['I mirë', '#1e5b47'], ['I fortë', '#1e5b47'], ['Shumë i fortë', '#1e5b47']];
      const [text, color] = v.length < 8 ? ['Të paktën 8 karaktere', '#a3302a'] : levels[score];
      label.textContent = `Fjalëkalimi: ${text}`;
      label.style.color = color;
    });
  });

  /* ---------- Gallery ---------- */
  const gallery = $('[data-gallery]');
  if (gallery) {
    const main = $('[data-gallery-main]', gallery);
    const thumbs = $$('[data-gallery-thumb]', gallery);
    const counter = $('[data-gallery-index]', gallery);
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
    $('[data-gallery-prev]', gallery)?.addEventListener('click', () => show(index - 1));
    $('[data-gallery-next]', gallery)?.addEventListener('click', () => show(index + 1));
    document.addEventListener('keydown', (e) => {
      if (e.target.closest('input, textarea, select')) return;
      if (e.key === 'ArrowLeft') show(index - 1);
      if (e.key === 'ArrowRight') show(index + 1);
    });
    let startX = null;
    main.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; }, { passive: true });
    main.addEventListener('touchend', (e) => {
      if (startX === null) return;
      const dx = e.changedTouches[0].clientX - startX;
      if (Math.abs(dx) > 40) show(index + (dx < 0 ? 1 : -1));
      startX = null;
    });
  }

  /* ---------- Favorites ---------- */
  // Signed-in users save to their account; guests save in this browser and
  // their list is merged into the account when they log in or register.
  const SAVED = 'rks.saved';
  const savedCount = $$('[data-saved-count]');
  const setSavedCount = (n) => savedCount.forEach((el) => { el.textContent = n ? String(n) : ''; el.hidden = !n; });
  const paintSave = (id, saved) => {
    $$(`[data-save="${id}"]`).forEach((btn) => {
      btn.setAttribute('aria-pressed', String(saved));
      btn.title = saved ? 'Hiqe nga të ruajturat' : 'Ruaj';
      const label = $('[data-save-label]', btn);
      if (label) label.textContent = saved ? 'E ruajtur' : 'Ruaj';
    });
  };
  const guestLinks = () => {
    const ids = store.get(SAVED);
    $$('[data-saved-link]').forEach((a) => { a.href = `${base}/saved${ids.length ? `?ids=${ids.join(',')}` : ''}`; });
    setSavedCount(ids.length);
  };

  if (!loggedIn) {
    store.get(SAVED).forEach((id) => paintSave(id, true));
    guestLinks();
    // Opening /saved without ids: load the list kept in this browser.
    if ($('[data-saved-page]') && !new URLSearchParams(location.search).get('ids') && store.get(SAVED).length) {
      location.replace(`${base}/saved?ids=${store.get(SAVED).join(',')}`);
    }
  }

  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-save]');
    if (!btn) return;
    e.preventDefault();
    const id = Number(btn.dataset.save);
    const was = btn.getAttribute('aria-pressed') === 'true';
    paintSave(id, !was);

    if (!loggedIn) {
      const ids = store.get(SAVED).filter((x) => x !== id);
      if (!was) ids.unshift(id);
      store.set(SAVED, ids.slice(0, 50));
      guestLinks();
      if (was && $('[data-saved-page]')) btn.closest('.card')?.remove();
      return;
    }

    try {
      const data = new FormData();
      data.append('_token', csrf);
      const res = await fetch(`${base}/favorites/${id}`, { method: 'POST', body: data, headers: { Accept: 'application/json' }, credentials: 'same-origin' });
      if (!res.ok) throw new Error(String(res.status));
      const json = await res.json();
      paintSave(id, json.saved);
      setSavedCount(json.count);
    } catch {
      paintSave(id, was);
    }
  });

  // Login and register forms carry the guest's saved ids to the server.
  $$('form[data-merge-saved]').forEach((form) => {
    const field = $('input[name="saved_ids"]', form);
    if (field) field.value = store.get(SAVED).join(',');
    form.addEventListener('submit', () => { if (field) field.value = store.get(SAVED).join(','); });
  });
  if (loggedIn && store.get(SAVED).length && !$('form[data-merge-saved]')) {
    // The server merged them at login; the browser copy is no longer needed.
    store.set(SAVED, []);
  }

  /* ---------- Compare ---------- */
  const COMPARE = 'rks.compare';
  const MAX_COMPARE = 4;
  const bar = $('[data-compare-bar]');
  const paintCompare = () => {
    const ids = store.get(COMPARE);
    $$('[data-compare]').forEach((btn) => {
      const on = ids.includes(Number(btn.dataset.compare));
      btn.setAttribute('aria-pressed', String(on));
      btn.title = on ? 'Hiqe nga krahasimi' : 'Shto te krahasimi';
      const label = $('[data-compare-label]', btn);
      if (label) label.textContent = on ? 'Në krahasim' : 'Krahaso';
    });
    $$('[data-compare-count]').forEach((el) => { el.textContent = ids.length ? String(ids.length) : ''; el.hidden = !ids.length; });
    $$('[data-compare-link]').forEach((a) => { a.href = `${base}/compare${ids.length ? `?ids=${ids.join(',')}` : ''}`; });
    if (bar) {
      bar.hidden = ids.length === 0 || Boolean($('[data-compare-page]'));
      const text = $('[data-compare-text]', bar);
      if (text) text.textContent = ids.length === 1 ? '1 pronë për krahasim. Shtoni edhe një.' : `${ids.length} prona për krahasim`;
    }
  };
  paintCompare();

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-compare]');
    if (btn) {
      e.preventDefault();
      const id = Number(btn.dataset.compare);
      let ids = store.get(COMPARE);
      if (ids.includes(id)) {
        ids = ids.filter((x) => x !== id);
      } else {
        if (ids.length >= MAX_COMPARE) ids.shift();
        ids.push(id);
      }
      store.set(COMPARE, ids);
      paintCompare();
      return;
    }
    const remove = e.target.closest('[data-compare-remove]');
    if (remove) {
      const ids = store.get(COMPARE).filter((x) => x !== Number(remove.dataset.compareRemove));
      store.set(COMPARE, ids);
      location.href = `${base}/compare${ids.length ? `?ids=${ids.join(',')}` : ''}`;
      return;
    }
    if (e.target.closest('[data-compare-clear]')) {
      store.set(COMPARE, []);
      paintCompare();
      if ($('[data-compare-page]')) location.href = `${base}/compare`;
    }
  });

  if ($('[data-compare-page]')) {
    const params = new URLSearchParams(location.search);
    const stored = store.get(COMPARE);
    if (!params.get('ids') && stored.length) {
      location.replace(`${base}/compare?ids=${stored.join(',')}`);
    } else if (params.get('ids')) {
      // A shared link becomes this browser's comparison.
      store.set(COMPARE, params.get('ids').split(',').map(Number).filter(Boolean).slice(0, MAX_COMPARE));
      paintCompare();
    }
  }

  /* ---------- Share ---------- */
  $$('[data-share]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const label = $('[data-share-label]', btn);
      const data = { title: document.title, url: location.href.split('#')[0] };
      try {
        if (navigator.share) { await navigator.share(data); return; }
        await navigator.clipboard.writeText(data.url);
        if (label) { label.textContent = 'Lidhja u kopjua'; setTimeout(() => { label.textContent = 'Shpërndaj'; }, 2200); }
      } catch { /* cancelled */ }
    });
  });

  /* ---------- Mortgage calculator ---------- */
  $$('[data-mortgage]').forEach((box) => {
    const get = (name) => $(`[data-m="${name}"]`, box);
    const set = (name, text) => { const el = get(name); if (el) el.textContent = text; };
    const table = $('[data-amortization-body]');
    const calc = () => {
      const price = Math.max(0, parseFloat(get('price').value) || 0);
      const downPct = Math.min(100, Math.max(0, parseFloat(get('down').value) || 0));
      const rate = Math.max(0, parseFloat(get('rate').value) || 0) / 100 / 12;
      const years = parseInt(get('years').value, 10) || 20;
      const n = years * 12;
      const down = price * downPct / 100;
      const loan = price - down;
      const monthly = loan <= 0 ? 0 : rate === 0 ? loan / n : loan * rate / (1 - Math.pow(1 + rate, -n));
      const total = monthly * n;
      set('monthly', loan > 0 ? `${euro(monthly)} / muaj` : '0 €');
      set('loan', euro(loan));
      set('downAmount', euro(down));
      set('interest', euro(Math.max(0, total - loan)));
      set('total', euro(total + down));
      if (table) {
        let balance = loan;
        const rows = [];
        for (let y = 1; y <= years && loan > 0; y++) {
          let principal = 0; let interest = 0;
          for (let m = 0; m < 12; m++) {
            const i = balance * rate;
            const p = Math.min(balance, monthly - i);
            interest += i; principal += p; balance -= p;
          }
          rows.push(`<tr><td>${y}</td><td>${euro(principal)}</td><td>${euro(interest)}</td><td>${euro(Math.max(0, balance))}</td></tr>`);
        }
        table.innerHTML = rows.join('');
      }
    };
    box.addEventListener('input', calc);
    box.addEventListener('change', calc);
    calc();
  });

  /* ---------- Maps (Leaflet, served locally) ---------- */
  const initMaps = () => {
    if (!window.L) return;
    $$('[data-map]').forEach((el) => {
      const source = document.getElementById(el.dataset.map);
      let points = [];
      try { points = JSON.parse(source?.textContent || '[]'); } catch { points = []; }
      const map = L.map(el, { scrollWheelZoom: false, zoomControl: true }).setView([42.6, 20.9], Number(el.dataset.mapZoom) || 8);
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
      }).addTo(map);
      el.addEventListener('click', () => map.scrollWheelZoom.enable(), { once: true });

      const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const markers = points.filter((p) => p.lat && p.lng).map((p) => {
        const icon = L.divIcon({
          className: `price-pin${p.purpose === 'rent' ? ' price-pin-rent' : ''}`,
          html: `<span>${esc(p.short)}</span>`,
          iconSize: [0, 0],
        });
        return L.marker([p.lat, p.lng], { icon, title: p.title })
          .bindPopup(`<div class="map-popup"><img src="${esc(p.img)}" alt="" loading="lazy"><strong>${esc(p.price)}</strong><span>${esc(p.type)} · ${esc(p.place)}</span><a href="${esc(p.url)}">${esc(p.title)}</a></div>`, { maxWidth: 240 })
          .addTo(map);
      });
      if (markers.length === 1) {
        map.setView(markers[0].getLatLng(), Number(el.dataset.mapZoom) || 15);
      } else if (markers.length > 1) {
        map.fitBounds(L.featureGroup(markers).getBounds().pad(0.15), { maxZoom: 13 });
      }
    });
  };
  if (window.L) initMaps(); else window.addEventListener('load', initMaps);

  /* ---------- Message box: Enter sends, Shift+Enter new line ---------- */
  $$('[data-enter-submit]').forEach((area) => {
    area.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && !e.shiftKey && area.value.trim()) { e.preventDefault(); area.form.requestSubmit(); }
    });
  });
})();
