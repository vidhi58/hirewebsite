(function () {
  const csrf = (document.querySelector('meta[name=csrf]') || {}).content || '';
  const GENERIC = 'Something went wrong please try again later.';
  function toast(m, t) {
    const el = document.getElementById('toast'); if (!el) return;
    el.textContent = m; el.className = 'toast ' + (t || ''); el.hidden = false;
    clearTimeout(el._t); el._t = setTimeout(() => el.hidden = true, 3500);
  }
  async function post(data) {
    const fd = new FormData(); Object.keys(data).forEach(k => fd.append(k, data[k]));
    const r = await fetch('action.php', { method: 'POST', body: fd, headers: { 'X-CSRF-Token': csrf, 'X-Requested-With': 'fetch' } });
    return r.json();
  }

  /* ---- swipe cards (buttons + drag) ---- */
  document.querySelectorAll('.stack').forEach(stack => {
    const action = stack.dataset.action, cards = [...stack.querySelectorAll('.swipe-card')];
    const empty = document.querySelector('#swipe-empty'), btns = document.querySelector('.swipe-actions');
    let busy = false;
    const top = () => cards.find(c => !c.classList.contains('gone'));
    function show() { const t = top(); cards.forEach(c => c.hidden = c !== t); if (empty) empty.hidden = !!t; if (btns) btns.hidden = !t; }
    async function decide(dir) {
      const c = top(); if (!c || busy) return; busy = true;
      c.style.transform = ''; c.classList.add(dir === 'right' ? 'fly-r' : 'fly-l');
      try {
        const r = await post({ action, id: c.dataset.id, dir });
        if (!r.ok) { c.classList.remove('fly-r', 'fly-l'); toast(r.message || GENERIC, 'error'); busy = false; return; }
        if (r.matched) toast(r.message, 'success');
      } catch (e) { c.classList.remove('fly-r', 'fly-l'); toast(GENERIC, 'error'); busy = false; return; }
      setTimeout(() => { c.classList.add('gone'); busy = false; show(); }, 250);
    }
    document.querySelectorAll('[data-swipe]').forEach(b => b.addEventListener('click', () => decide(b.dataset.swipe)));
    cards.forEach(c => {
      let x0 = null;
      c.addEventListener('pointerdown', e => { if (e.target.closest('a,button') || c !== top()) return; x0 = e.clientX; c.setPointerCapture(e.pointerId); c.style.transition = 'none'; });
      c.addEventListener('pointermove', e => { if (x0 === null) return; const dx = e.clientX - x0; c.style.transform = 'translateX(' + dx + 'px) rotate(' + dx / 20 + 'deg)'; });
      c.addEventListener('pointerup', e => { if (x0 === null) return; const dx = e.clientX - x0; x0 = null; c.style.transition = ''; if (Math.abs(dx) > 100) decide(dx > 0 ? 'right' : 'left'); else c.style.transform = ''; });
    });
    show();
  });

  /* ---- confirm dialogs ---- */
  document.addEventListener('submit', e => { const m = e.target.dataset.confirm; if (m && !confirm(m)) e.preventDefault(); });

  /* ---- character limit message ---- */
  document.addEventListener('input', e => {
    const t = e.target;
    if (t.maxLength > 0 && t.value.length >= t.maxLength && /^(text|textarea)$/.test(t.type)) toast('Character limit reached.', 'error');
    if (t.classList.contains('money')) { const d = t.value.replace(/[^\d]/g, ''); t.value = d ? Number(d).toLocaleString('en-US') : ''; }
  });
  document.querySelectorAll('input.money').forEach(i => { const d = i.value.replace(/[^\d]/g, ''); if (d) i.value = Number(d).toLocaleString('en-US'); });

  /* ---- file name + size ---- */
  function size(b) { return b >= 1048576 ? (b / 1048576).toFixed(2) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; }
  document.querySelectorAll('input.file-info').forEach(i => i.addEventListener('change', () => {
    const f = i.files[0], m = i.parentNode.querySelector('.file-meta'); if (f && m) m.textContent = f.name + ' (' + size(f.size) + ')';
  }));

  /* ---- square crop + shrink to <= 1 MB ---- */
  document.querySelectorAll('input.img-crop').forEach(inp => inp.addEventListener('change', async () => {
    const f = inp.files[0]; if (!f) return;
    if (!/^image\/(jpeg|png)$/.test(f.type)) { toast('Upload JPG or PNG only.', 'error'); inp.value = ''; return; }
    const img = new Image(); img.src = URL.createObjectURL(f); await img.decode();
    const s = Math.min(img.width, img.height), out = Math.min(s, 800), c = document.createElement('canvas'); c.width = c.height = out;
    const g = c.getContext('2d'); g.fillStyle = '#fff'; g.fillRect(0, 0, out, out);
    g.drawImage(img, (img.width - s) / 2, (img.height - s) / 2, s, s, 0, 0, out, out);
    let q = 0.92, blob;
    do { blob = await new Promise(r => c.toBlob(r, 'image/jpeg', q)); q -= 0.1; } while (blob.size > 1048576 && q > 0.2);
    const dt = new DataTransfer(); dt.items.add(new File([blob], 'photo.jpg', { type: 'image/jpeg' })); inp.files = dt.files;
    let pv = inp.parentNode.querySelector('.preview'); if (pv) pv.innerHTML = '<img src="' + c.toDataURL('image/jpeg', 0.8) + '" alt="">';
    const m = inp.parentNode.querySelector('.file-meta'); if (m) m.textContent = 'Cropped square, ' + size(blob.size);
  }));

  /* ---- map picker (Leaflet + OpenStreetMap Nominatim) ---- */
  function initMaps() {
    document.querySelectorAll('.map-field').forEach(w => {
      if (w._init) return; w._init = true;
      const addr = w.querySelector('.addr'), lat = w.querySelector('.lat'), lng = w.querySelector('.lng'), el = w.querySelector('.map');
      if (!window.L) { el.textContent = 'Map unavailable (offline). Enter the latitude and longitude manually.'; return; }
      const has = lat.value && lng.value;
      const map = L.map(el).setView([has ? +lat.value : 23.0225, has ? +lng.value : 72.5714], has ? 15 : 11);
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(map);
      let mk = null;
      function put(la, lo) {
        lat.value = (+la).toFixed(6); lng.value = (+lo).toFixed(6);
        if (mk) mk.setLatLng([la, lo]); else { mk = L.marker([la, lo], { draggable: true }).addTo(map); mk.on('dragend', () => { const p = mk.getLatLng(); put(p.lat, p.lng); reverse(p.lat, p.lng); }); }
      }
      async function reverse(la, lo) { try { const r = await (await fetch('https://nominatim.openstreetmap.org/reverse?format=json&lat=' + la + '&lon=' + lo)).json(); if (r.display_name) addr.value = r.display_name.slice(0, 250); } catch (e) {} }
      if (has) put(+lat.value, +lng.value);
      map.on('click', e => { put(e.latlng.lat, e.latlng.lng); reverse(e.latlng.lat, e.latlng.lng); });
      async function find() {
        if (!addr.value.trim()) return;
        try { const r = await (await fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(addr.value))).json();
          if (r[0]) { put(+r[0].lat, +r[0].lon); map.setView([+r[0].lat, +r[0].lon], 15); } else toast('Place not found. Click the map to pin it.', 'error');
        } catch (e) { toast('Search unavailable. Click the map to pin it.', 'error'); }
      }
      w.querySelector('.find').addEventListener('click', find);
      addr.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); find(); } });
      setTimeout(() => map.invalidateSize(), 300);
    });
  }
  if (document.querySelector('.map-field')) { if (window.L) initMaps(); else window.addEventListener('load', initMaps); }

  /* ---- paged lists: load more + debounced search ---- */
  document.querySelectorAll('[data-list]').forEach(list => {
    const base = list.dataset.list, more = document.getElementById('load-more'), qs = document.querySelectorAll('[data-live]');
    let page = 1, timer = null, loading = false;
    const params = () => { const u = new URLSearchParams(); qs.forEach(i => { if (i.value) u.set(i.name, i.value); }); return u; };
    async function load(reset) {
      if (loading) return; loading = true;
      if (reset) page = 1;
      const u = params(); u.set('page', page); u.set('ajax', 1);
      try {
        const r = await (await fetch(base + (base.includes('?') ? '&' : '?') + u.toString(), { headers: { 'X-Requested-With': 'fetch' } })).json();
        if (reset) list.innerHTML = ''; list.insertAdjacentHTML('beforeend', r.html);
        if (more) more.hidden = !r.more;
      } catch (e) { toast(GENERIC, 'error'); }
      loading = false;
    }
    if (more) more.addEventListener('click', () => { page++; load(false); });
    qs.forEach(i => i.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => load(true), 450); }));
    qs.forEach(i => i.addEventListener('change', () => load(true)));
    const f = document.querySelector('[data-live][autofocus]'); if (f && /focus=1/.test(location.search)) f.focus();
  });
})();
