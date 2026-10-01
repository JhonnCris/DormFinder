/* Public finder: OpenStreetMap + Leaflet map, filters, results list, and detail dialog. */
(() => {
  const C = App.cfg;
  const $ = (s, r = document) => r.querySelector(s);
  const esc = App.esc;

  const state = {
    f: { q: '', type: '', gender: '', min_price: '', max_price: '', amenities: [], sort: 'newest', available: false, near: null, radius: 3, bbox: null },
    listings: [],
    favs: new Set(),
    savedOnly: false,
  };

  let map, clusterer, meMarker;
  let loadSeq = 0;
  let lastProgrammatic = 0;
  const pins = new Map();

  /* ---------- map bootstrap ---------- */
  document.addEventListener('DOMContentLoaded', async () => {
    map = L.map($('#map')).setView([C.center.lat, C.center.lng], C.zoom);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);
    clusterer = L.markerClusterGroup({ showCoverageOnHover: false, maxClusterRadius: 42 });
    map.addLayer(clusterer);

    const maybeShowArea = () => {
      if (Date.now() - lastProgrammatic > 1200) $('#areaBtn').hidden = false;
    };
    map.on('dragend zoomend', maybeShowArea);

    await loadMeta();
    bind();
    await App.loadUser();
    load({ fit: true });
  });

  /* ---------- data ---------- */
  async function loadMeta() {
    const sel = $('#school');
    if (sel.options.length === 1) {
      C.schools.forEach((s, i) => sel.add(new Option(s.name, i)));
    }
    if (!$('#amenList').children.length) {
      const { data } = await App.api('/amenities');
      $('#amenList').innerHTML = data
        .map((a) => `<label class="check"><input type="checkbox" value="${esc(a.slug)}"> ${esc(a.name)}</label>`)
        .join('');
    }
  }

  function query() {
    const f = state.f;
    const p = new URLSearchParams({ per_page: 200, sort: f.sort });
    ['q', 'type', 'gender', 'min_price', 'max_price'].forEach((k) => f[k] !== '' && p.set(k, f[k]));
    f.amenities.forEach((a) => p.append('amenities[]', a));
    if (f.available) p.set('available', 1);
    if (f.near) {
      p.set('lat', f.near.lat);
      p.set('lng', f.near.lng);
      p.set('radius', f.radius);
    }
    if (f.bbox) Object.entries(f.bbox).forEach(([k, v]) => p.set(k, v));
    return p.toString();
  }

  async function load({ fit = false } = {}) {
    const seq = ++loadSeq;
    $('#count').textContent = 'Searching…';
    try {
      const res = await App.api('/listings?' + query());
      if (seq !== loadSeq) return; // a newer search already started
      state.listings = res.data;
      render(fit);
    } catch (ex) {
      $('#count').textContent = 'Could not load places';
      $('#list').innerHTML = `<p class="empty">${esc(ex.message)}</p>`;
    }
  }

  const visible = () => (state.savedOnly ? state.listings.filter((l) => state.favs.has(l.id)) : state.listings);

  function render(fit) {
    const items = visible();
    const n = items.length;
    $('#count').textContent = n === 0 ? 'No places match' : `${n} place${n === 1 ? '' : 's'} found`;
    renderList(items);
    if (map) {
      renderPins(items);
      if (fit) fitTo(items);
    }
    $('#areaBtn').hidden = true;
  }

  /* ---------- list ---------- */
  function renderList(items) {
    if (!items.length) {
      $('#list').innerHTML = `<p class="empty">Try a wider radius, a higher max price, or fewer amenities.</p>`;
      return;
    }
    $('#list').innerHTML = items.map(cardHtml).join('');
    $('#list').querySelectorAll('.card').forEach((el) => {
      const id = +el.dataset.id;
      el.onclick = () => openDetail(id);
      el.onkeydown = (e) => (e.key === 'Enter' || e.key === ' ') && (e.preventDefault(), openDetail(id));
      el.onmouseenter = () => pinElement(id)?.classList.add('active');
      el.onmouseleave = () => pinElement(id)?.classList.remove('active');
    });
  }

  function cardHtml(l) {
    const photo = l.photos?.[0]?.url;
    const thumb = photo
      ? `<div class="thumb" style="background-image:url('${esc(photo)}')"></div>`
      : `<div class="thumb" aria-hidden="true">${esc(l.name.replace(/^Demo\s+/, '').charAt(0))}</div>`;
    const price = l.price_max && l.price_max > l.price_min ? `${App.peso(l.price_min)}–${App.peso(l.price_max)}` : App.peso(l.price_min);
    const rating = l.rating ? `<span class="stars">★</span> ${l.rating} (${l.reviews_count})` : 'No reviews yet';
    return `
      <article class="card" tabindex="0" role="button" data-id="${l.id}" aria-label="${esc(l.name)}">
        ${thumb}
        <div>
          <h3>${state.favs.has(l.id) ? '<span class="heart" aria-label="Saved">♥</span> ' : ''}${esc(l.name)}</h3>
          <p class="price">${price} <small>per month</small></p>
          <div class="facts">
            <span>${esc(l.type_label)}</span><span>${esc(l.gender_label)}</span>
            ${l.barangay ? `<span>${esc(l.barangay)}</span>` : ''}
            ${l.distance_km != null ? `<span>${l.distance_km} km away</span>` : ''}
          </div>
          ${l.price_stale ? '<div class="facts"><span class="badge stale">Price may be outdated</span></div>' : ''}
          <div class="facts" style="margin-top:4px">
            <span>${rating}</span>
            <span class="badge ${l.rooms_available > 0 ? 'open' : 'full'}">${l.rooms_available > 0 ? l.rooms_available + ' open' : 'Full'}</span>
          </div>
        </div>
      </article>`;
  }

  /* ---------- map pins ---------- */
  const pinLabel = (n) => '₱' + (n >= 1000 ? (n / 1000).toFixed(1).replace(/\.0$/, '') + 'k' : n);

  function renderPins(items) {
    clusterer.clearLayers();
    pins.clear();
    const markers = items.map((l) => {
      const m = L.marker([l.lat, l.lng], {
        title: l.name,
        icon: L.divIcon({
          className: 'leaflet-pin-wrap',
          html: `<button class="pin${l.rooms_available > 0 ? '' : ' full'}" aria-label="${esc(l.name)}, from ${l.price_min} pesos">${pinLabel(l.price_min)}</button>`,
          iconSize: null,
        }),
      });
      m.on('click', () => openDetail(l.id));
      m.on('add', () => pins.set(l.id, { m, el: m.getElement()?.querySelector('.pin') }));
      pins.set(l.id, { m, el: null });
      return m;
    });
    clusterer.addLayers(markers);
  }

  function pinElement(id) {
    const pin = pins.get(id);
    return pin?.el || pin?.m.getElement()?.querySelector('.pin');
  }

  function fitTo(items) {
    lastProgrammatic = Date.now();
    if (!items.length) {
      if (state.f.near) map.setView([state.f.near.lat, state.f.near.lng], 14);
      return;
    }
    if (items.length === 1) { map.setView([items[0].lat, items[0].lng], 16); return; }
    const points = items.map((l) => [l.lat, l.lng]);
    if (state.f.near) points.push([state.f.near.lat, state.f.near.lng]);
    map.fitBounds(points, { padding: [40, 40] });
  }

  /* ---------- filters ---------- */
  const debounce = (fn, ms = 350) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

  function refresh(fit = true) {
    state.f.bbox = null;
    load({ fit });
  }

  function setNear(point, label) {
    state.f.near = point;
    state.f.sort = 'nearest';
    $('#sort').querySelector('[value=nearest]').disabled = false;
    $('#sort').value = 'nearest';
    $('#nearChip').hidden = false;
    $('#nearChip').innerHTML = `Showing places near ${esc(label)} <button class="link" id="clearNear">Clear</button>`;
    $('#clearNear').onclick = clearNear;

    if (map) {
      if (meMarker) meMarker.remove();
      meMarker = L.marker([point.lat, point.lng], {
        title: label,
        icon: L.divIcon({ className: 'me-dot-wrap', html: '<div class="me-dot"></div>', iconSize: [22, 22], iconAnchor: [11, 11] }),
      }).addTo(map);
    }
    refresh();
  }

  function clearNear() {
    state.f.near = null;
    if (state.f.sort === 'nearest') state.f.sort = 'newest';
    $('#sort').value = state.f.sort;
    $('#sort').querySelector('[value=nearest]').disabled = true;
    $('#school').value = '';
    $('#nearChip').hidden = true;
    if (meMarker) meMarker.remove();
    refresh();
  }

  let bound = false;
  function bind() {
    if (bound) return;
    bound = true;

    const reload = debounce(() => refresh());
    $('#q').oninput = (e) => { state.f.q = e.target.value.trim(); reload(); };
    $('#minPrice').oninput = (e) => { state.f.min_price = e.target.value; reload(); };
    $('#maxPrice').oninput = (e) => { state.f.max_price = e.target.value; reload(); };
    $('#gender').onchange = (e) => { state.f.gender = e.target.value; refresh(); };
    $('#sort').onchange = (e) => { state.f.sort = e.target.value; refresh(false); };
    $('#available').onchange = (e) => { state.f.available = e.target.checked; refresh(); };
    $('#radius').onchange = (e) => { state.f.radius = +e.target.value; if (state.f.near) refresh(); };
    $('#savedOnly').onchange = async (e) => {
      if (e.target.checked && !App.user) {
        e.target.checked = false;
        const u = await App.openAuth('login');
        if (!u) return;
        e.target.checked = true;
      }
      state.savedOnly = e.target.checked;
      render(true);
    };

    $('#typeSeg').onclick = (e) => {
      const b = e.target.closest('button[data-type]');
      if (!b) return;
      $('#typeSeg .on').classList.remove('on');
      b.classList.add('on');
      state.f.type = b.dataset.type;
      refresh();
    };

    $('#amenList').onchange = () => {
      state.f.amenities = [...$('#amenList').querySelectorAll('input:checked')].map((i) => i.value);
      $('#amenCount').textContent = state.f.amenities.length ? `(${state.f.amenities.length})` : '';
      refresh();
    };

    $('#school').onchange = (e) => {
      if (e.target.value === '') return clearNear();
      const s = C.schools[+e.target.value];
      setNear({ lat: s.lat, lng: s.lng }, s.name);
    };

    $('#nearMe').onclick = () => {
      if (!navigator.geolocation) return App.toast('This browser cannot share your location.');
      navigator.geolocation.getCurrentPosition(
        (pos) => { $('#school').value = ''; setNear({ lat: pos.coords.latitude, lng: pos.coords.longitude }, 'you'); },
        () => App.toast('Location is blocked. Allow it in your browser, or pick a school instead.'),
        { enableHighAccuracy: true, timeout: 8000 }
      );
    };

    $('#areaBtn').onclick = () => {
      const b = map.getBounds();
      state.f.bbox = { south: b.getSouth(), north: b.getNorth(), west: b.getWest(), east: b.getEast() };
      load({ fit: false });
    };

    App.onAuth(async (u) => {
      state.favs = new Set();
      if (u) {
        try { state.favs = new Set((await App.api('/favorites')).ids); } catch {}
      } else if (state.savedOnly) {
        state.savedOnly = false;
        $('#savedOnly').checked = false;
      }
      if (state.listings.length) render(false);
    });
  }

  /* ---------- detail dialog ---------- */
  async function openDetail(id) {
    pins.forEach((p) => p.el?.classList.remove('active'));
    pinElement(id)?.classList.add('active');
    const dlg = $('#detail');
    $('#detailBody').innerHTML = '<p class="muted">Loading…</p>';
    if (!dlg.open) dlg.showModal();

    try {
      const { data: l } = await App.api('/listings/' + id);
      $('#detailBody').innerHTML = detailHtml(l);
      wireDetail(l);
      if (map) { lastProgrammatic = Date.now(); map.panTo([l.lat, l.lng]); }
    } catch (ex) {
      $('#detailBody').innerHTML = `<p class="error">${esc(ex.message)}</p>`;
    }
  }

  function trustHtml(l) {
    if (l.price_age_days == null) return '<p class="trust warn">The owner has not confirmed this price yet. Ask before you visit.</p>';
    const d = l.price_age_days;
    const when = d === 0 ? 'today' : d === 1 ? 'yesterday' : `${d} days ago`;
    return l.price_stale
      ? `<p class="trust warn">Price last confirmed ${when}. It may have changed, so ask the owner to confirm.</p>`
      : `<p class="trust ok">Price confirmed by the owner ${when}.</p>`;
  }

  function inquiryHtml(l) {
    const today = new Date().toISOString().slice(0, 10);
    const u = App.user || {};
    return `
      <div class="d-sec" id="inquirySec">
        <h3>Ask the owner</h3>
        <form id="inqForm" class="inq" novalidate>
          <div class="row2">
            <label>Your name <input name="name" required maxlength="100" value="${esc(u.name || '')}"></label>
            <label>Mobile number <input name="phone" required inputmode="tel" maxlength="30" placeholder="09XX XXX XXXX" value="${esc(u.phone || '')}"></label>
          </div>
          <label>Email (optional) <input name="email" type="email" maxlength="150" value="${esc(u.email || '')}"></label>
          <div class="row2">
            <label>I want to visit on <input type="date" name="visit_date" min="${today}"></label>
            <label>Planned move-in <input type="date" name="move_in_date" min="${today}"></label>
          </div>
          <label>Message <textarea name="message" required minlength="5" maxlength="1000">Hi, is a room still available at ${esc(l.name)}?</textarea></label>
          <div class="hp" aria-hidden="true"><label>Leave this empty <input name="website" tabindex="-1" autocomplete="off"></label></div>
          <p class="error" id="inqErr" role="alert"></p>
          <button class="btn">Send inquiry</button>
        </form>
      </div>`;
  }

  function reportHtml() {
    return `
      <details class="report d-sec">
        <summary>Report a problem with this listing</summary>
        <form id="reportForm">
          <label>What is wrong?
            <select name="reason">
              <option value="wrong_price">The price is wrong</option>
              <option value="not_available">It is full or no longer available</option>
              <option value="wrong_location">The location pin is wrong</option>
              <option value="scam">Looks like a scam</option>
              <option value="other">Something else</option>
            </select>
          </label>
          <label>Details (optional) <textarea name="message" maxlength="1000" placeholder="For example: the owner quoted ₱3,500, not ₱2,800"></textarea></label>
          <p class="error" id="reportErr" role="alert"></p>
          <button class="btn btn-ghost btn-sm">Send report</button>
        </form>
      </details>`;
  }

  function detailHtml(l) {
    const price = l.price_max && l.price_max > l.price_min ? `${App.peso(l.price_min)}–${App.peso(l.price_max)}` : App.peso(l.price_min);
    const gallery = l.photos.length
      ? l.photos.map((p) => `<img src="${esc(p.url)}" alt="Photo of ${esc(l.name)}" loading="lazy">`).join('')
      : `<div class="ph">No photos yet</div>`;
    const dir = `https://www.openstreetmap.org/directions?engine=fossgis_osrm_car&route=${C.center.lat},${C.center.lng};${l.lat},${l.lng}`;
    const tel = String(l.contact_phone).replace(/[^\d+]/g, '');
    const fb = l.facebook_url && /^https?:\/\//.test(l.facebook_url) ? l.facebook_url : null;

    const reviews = l.reviews.length
      ? l.reviews.map((r) => `<div class="review"><span class="stars">${App.stars(r.rating)}</span> <strong>${esc(r.user)}</strong> <span class="muted">${esc(r.created_at)}</span>${r.comment ? `<p>${esc(r.comment)}</p>` : ''}</div>`).join('')
      : `<p class="muted">No reviews yet. Stayed here? Be the first to leave one.</p>`;

    return `
      <h2>${esc(l.name)}</h2>
      <p class="muted" style="margin:0 0 12px">${esc(l.address)}</p>
      <div class="gallery">${gallery}</div>
      <div class="d-price">${price} <small class="muted" style="font:500 14px 'Figtree'">per month</small></div>
      ${trustHtml(l)}
      <div class="tags">
        <span class="badge">${esc(l.type_label)}</span>
        <span class="badge">${esc(l.gender_label)}</span>
        <span class="badge ${l.rooms_available > 0 ? 'open' : 'full'}">${l.rooms_available > 0 ? l.rooms_available + ' room(s) open' : 'Currently full'}</span>
        ${l.rating ? `<span class="badge"><span class="stars">★</span> ${l.rating} (${l.reviews_count})</span>` : ''}
      </div>
      <div class="d-actions">
        <a class="btn" href="tel:${esc(tel)}">Call ${esc(l.contact_phone)}</a>
        ${fb ? `<a class="btn btn-ghost" href="${esc(fb)}" target="_blank" rel="noopener noreferrer">Facebook page</a>` : ''}
        <a class="btn btn-ghost" href="${dir}" target="_blank" rel="noopener noreferrer">Directions in OpenStreetMap</a>
        <button class="btn btn-ghost" id="favBtn">${state.favs.has(l.id) ? '♥ Saved' : '♡ Save'}</button>
      </div>
      ${l.contact_name ? `<p class="muted">Contact: ${esc(l.contact_name)}</p>` : ''}
      ${inquiryHtml(l)}
      ${l.description ? `<div class="d-sec"><h3>About this place</h3><p>${esc(l.description)}</p></div>` : ''}
      ${l.amenities.length ? `<div class="d-sec"><h3>Amenities</h3><div class="tags">${l.amenities.map((a) => `<span class="badge">${esc(a.name)}</span>`).join('')}</div></div>` : ''}
      ${l.house_rules ? `<div class="d-sec"><h3>House rules</h3><p>${esc(l.house_rules)}</p></div>` : ''}
      <div class="d-sec">
        <h3>Reviews</h3>
        ${reviews}
        <form id="reviewForm" style="margin-top:12px">
          <div class="rate-pick" role="radiogroup" aria-label="Your rating">
            ${[1, 2, 3, 4, 5].map((n) => `<label><input type="radio" name="rating" value="${n}" ${n === 5 ? 'checked' : ''}> ${n} ★</label>`).join('')}
          </div>
          <label>Your review <textarea name="comment" maxlength="1000" placeholder="Noise, water pressure, owner, curfew…"></textarea></label>
          <p class="error" id="reviewErr"></p>
          <button class="btn btn-sm">Post review</button>
        </form>
      </div>
      ${reportHtml()}`;
  }

  function wireDetail(l) {
    $('#favBtn').onclick = async () => {
      if (!App.user && !(await App.openAuth('login'))) return;
      try {
        const { favorited } = await App.api(`/listings/${l.id}/favorite`, { method: 'POST' });
        favorited ? state.favs.add(l.id) : state.favs.delete(l.id);
        $('#favBtn').textContent = favorited ? '♥ Saved' : '♡ Save';
        render(false);
      } catch (ex) { App.toast(ex.message); }
    };

    $('#inqForm').onsubmit = async (e) => {
      e.preventDefault();
      const f = e.target;
      const err = $('#inqErr');
      const btn = f.querySelector('button');
      err.textContent = '';
      const body = { name: f.name.value.trim(), phone: f.phone.value.trim(), message: f.message.value.trim(), website: f.website.value };
      ['email', 'visit_date', 'move_in_date'].forEach((k) => { if (f[k].value) body[k] = f[k].value.trim(); });
      btn.disabled = true;
      try {
        await App.api(`/listings/${l.id}/inquiries`, { method: 'POST', body });
        $('#inquirySec').innerHTML = `<h3>Inquiry sent</h3><p class="ok-note">The owner has your message and will contact you at ${esc(body.phone)}. You can also call ${esc(l.contact_phone)} directly.</p>`;
      } catch (ex) {
        err.textContent = Object.values(ex.errors || {}).flat()[0] || ex.message;
      } finally { btn.disabled = false; }
    };

    $('#reportForm').onsubmit = async (e) => {
      e.preventDefault();
      if (!App.user && !(await App.openAuth('login'))) return;
      const f = e.target;
      try {
        await App.api(`/listings/${l.id}/reports`, { method: 'POST', body: { reason: f.reason.value, message: f.message.value.trim() || null } });
        App.toast('Thanks. An admin will look into this.', 4500);
        f.closest('details').open = false;
        f.reset();
      } catch (ex) {
        $('#reportErr').textContent = Object.values(ex.errors || {}).flat()[0] || ex.message;
      }
    };

    $('#reviewForm').onsubmit = async (e) => {
      e.preventDefault();
      if (!App.user && !(await App.openAuth('login'))) return;
      const f = e.target;
      try {
        await App.api(`/listings/${l.id}/reviews`, { method: 'POST', body: { rating: +f.rating.value, comment: f.comment.value.trim() || null } });
        App.toast('Review posted.');
        openDetail(l.id);
        load();
      } catch (ex) {
        $('#reviewErr').textContent = Object.values(ex.errors).flat()[0] || ex.message;
      }
    };
  }
})();
