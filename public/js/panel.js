// Dashboard and admin panel enhancements. Every form also works without JavaScript.
(() => {
  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];

  /* ---------- Sidebar on small screens ---------- */
  const sidebar = $('#sidebar');
  const toggle = $('[data-sidebar-toggle]');
  toggle?.addEventListener('click', (e) => {
    e.stopPropagation();
    const open = sidebar.classList.toggle('is-open');
    toggle.setAttribute('aria-expanded', String(open));
  });
  document.addEventListener('click', (e) => {
    if (sidebar?.classList.contains('is-open') && !sidebar.contains(e.target)) {
      sidebar.classList.remove('is-open');
      toggle?.setAttribute('aria-expanded', 'false');
    }
  });

  /* ---------- Forms ---------- */
  $$('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form?.submit()));

  $$('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => { if (!window.confirm(form.dataset.confirm)) e.preventDefault(); });
  });

  $$('form[data-once]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (form.dataset.sent) { e.preventDefault(); return; }
      if (!form.checkValidity()) return;
      form.dataset.sent = '1';
      $$('button[type="submit"]', form).forEach((b) => { b.disabled = true; });
    });
  });

  /* ---------- Listing form ---------- */
  // Price label follows sale / rent.
  const priceLabel = $('[data-price-label]');
  $$('[data-purpose]').forEach((radio) => radio.addEventListener('change', () => {
    if (priceLabel && radio.checked) priceLabel.textContent = radio.value === 'rent' ? 'Qiraja mujore (€)' : 'Çmimi (€)';
  }));

  // Bedrooms and bathrooms only for categories that have rooms (not land or shops).
  const typeSelect = $('[data-type-select]');
  const syncRooms = () => {
    const opt = typeSelect?.selectedOptions[0];
    const hasRooms = !opt || !opt.value || opt.dataset.rooms === '1';
    $$('[data-rooms-field]').forEach((f) => { f.hidden = !hasRooms; });
  };
  typeSelect?.addEventListener('change', syncRooms);
  syncRooms();

  // Character counter for the description.
  $$('[data-counter]').forEach((area) => {
    const label = $('[data-counter-label]', area.closest('.field') || document);
    const update = () => { if (label) label.textContent = `${area.value.trim().length} / ${area.maxLength > 0 ? area.maxLength : 5000}`; };
    area.addEventListener('input', update);
    update();
  });

  // Selected photos: count and thumbnails before uploading.
  $$('[data-file-count]').forEach((input) => {
    const label = $('[data-file-label]', input.closest('.dropzone') || input.parentElement);
    const preview = $('[data-photo-preview]');
    const zone = input.closest('[data-dropzone]');
    const render = () => {
      const files = [...input.files];
      const n = files.length;
      if (label) label.textContent = n ? (n === 1 ? '1 foto e zgjedhur' : `${n} foto të zgjedhura`) : '';
      if (!preview) return;
      preview.querySelectorAll('img').forEach((img) => URL.revokeObjectURL(img.src));
      preview.innerHTML = '';
      files.slice(0, 30).forEach((file) => {
        if (!file.type.startsWith('image/')) return;
        const img = document.createElement('img');
        img.alt = '';
        img.src = URL.createObjectURL(file);
        preview.appendChild(img);
      });
    };
    input.addEventListener('change', render);
    if (zone) {
      ['dragenter', 'dragover'].forEach((t) => zone.addEventListener(t, (e) => { e.preventDefault(); zone.classList.add('is-over'); }));
      ['dragleave', 'drop'].forEach((t) => zone.addEventListener(t, () => zone.classList.remove('is-over')));
      zone.addEventListener('drop', (e) => {
        e.preventDefault();
        if (e.dataTransfer?.files?.length) { input.files = e.dataTransfer.files; render(); }
      });
    }
  });

  /* ---------- Pin map in the listing form ---------- */
  const initPinMap = () => {
    const el = $('[data-pin-map]');
    if (!el || !window.L) return;
    const lat = $('[data-pin-lat]');
    const lng = $('[data-pin-lng]');
    const citySelect = $('[data-location-select]');
    let coords = {};
    try { coords = JSON.parse(el.dataset.coords || '{}'); } catch { coords = {}; }

    const map = L.map(el, { scrollWheelZoom: false }).setView([42.6, 20.9], 8);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);
    el.addEventListener('click', () => map.scrollWheelZoom.enable(), { once: true });

    let marker = null;
    const place = (latlng, pan = false) => {
      if (marker) marker.setLatLng(latlng);
      else {
        marker = L.marker(latlng, { draggable: true }).addTo(map);
        marker.on('dragend', () => place(marker.getLatLng()));
      }
      lat.value = Number(latlng.lat).toFixed(7);
      lng.value = Number(latlng.lng).toFixed(7);
      if (pan) map.setView(latlng, 15);
    };
    const centreOnCity = () => {
      const c = coords[citySelect?.value];
      if (c && !marker) map.setView(c, 13);
    };

    if (lat.value && lng.value) place({ lat: parseFloat(lat.value), lng: parseFloat(lng.value) }, true);
    else centreOnCity();

    map.on('click', (e) => place(e.latlng));
    citySelect?.addEventListener('change', () => {
      const c = coords[citySelect.value];
      if (c) map.setView(c, 13);
    });
    $('[data-pin-clear]')?.addEventListener('click', () => {
      if (marker) { map.removeLayer(marker); marker = null; }
      lat.value = '';
      lng.value = '';
      centreOnCity();
    });
  };
  if (window.L) initPinMap(); else window.addEventListener('load', initPinMap);

  /* ---------- Favorites page: un-saving removes the card ---------- */
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-save]');
    if (!btn) return;
    e.preventDefault();
    const data = new FormData();
    data.append('_token', document.body.dataset.csrf || '');
    try {
      const res = await fetch(`${document.body.dataset.base || ''}/favorites/${btn.dataset.save}`, { method: 'POST', body: data, headers: { Accept: 'application/json' }, credentials: 'same-origin' });
      const json = await res.json();
      btn.setAttribute('aria-pressed', String(json.saved));
      if (!json.saved) btn.closest('.card')?.remove();
    } catch { /* keep the card */ }
  });

  /* ---------- Messages ---------- */
  const thread = $('[data-thread]');
  if (thread) thread.scrollTop = thread.scrollHeight;
  $$('[data-enter-submit]').forEach((area) => {
    area.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && !e.shiftKey && area.value.trim()) { e.preventDefault(); area.form.requestSubmit(); }
    });
    area.addEventListener('input', () => { area.style.height = 'auto'; area.style.height = `${Math.min(area.scrollHeight, 160)}px`; });
  });
})();
