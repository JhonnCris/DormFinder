/* Owner dashboard: my listings, post/edit with an OpenStreetMap pin picker, admin review queue. */
(() => {
  const C = App.cfg;
  const root = document.getElementById('ownerRoot');
  const esc = App.esc;
  let tab = 'mine';
  let editing = null;      // listing being edited, or null for a new one
  let amenities = [];

  const statusBadge = (s) => `<span class="badge ${esc(s)}">${esc({ pending: 'Waiting for review', approved: 'Live', rejected: 'Rejected' }[s] || s)}</span>`;
  const priceAge = (l) => {
    if (l.price_age_days == null) return 'Price not confirmed yet';
    const d = l.price_age_days;
    return 'Price confirmed ' + (d === 0 ? 'today' : d === 1 ? 'yesterday' : `${d} days ago`);
  };
  const firstError = (ex) => Object.values(ex.errors || {}).flat().join(' ') || ex.message;

  /* ---------- shell ---------- */
  async function render() {
    if (!App.user) {
      root.innerHTML = `
        <h1>Post your dorm or boarding house</h1>
        <p class="muted" style="max-width:60ch">Create an owner account, drop a pin on the exact spot, and students searching on the map can find you. New listings are checked by an admin before they go live.</p>
        <p style="margin-top:18px"><button class="btn" id="goRegister">Create an owner account</button> <button class="btn btn-ghost" id="goLogin">I already have one</button></p>`;
      document.getElementById('goRegister').onclick = () => App.openAuth('register');
      document.getElementById('goLogin').onclick = () => App.openAuth('login');
      return;
    }

    if (App.user.role === 'student') {
      root.innerHTML = `<h1>This is a student account</h1>
        <p class="muted">Only owner accounts can post places. Log out and create an owner account with a different email, or <a href="/">go back to the map</a>.</p>`;
      return;
    }

    if (!amenities.length) amenities = (await App.api('/amenities')).data;

    if (new URLSearchParams(location.search).get('verified')) {
      history.replaceState(null, '', '/owner');
      await App.loadUser();
      App.toast('Email verified. You can post listings now.', 4500);
    }

    let newCount = 0;
    try { newCount = (await App.api('/my/inquiries?status=new')).new_count; } catch {}

    const tabs = [
      ['mine', 'My listings'],
      ['inquiries', `Inquiries${newCount ? ` (${newCount} new)` : ''}`],
      ['form', editing ? 'Edit listing' : 'Post a listing'],
    ];
    if (App.user.role === 'admin') tabs.unshift(['overview', 'Overview']);
    if (App.user.role === 'admin') tabs.push(['queue', 'Review queue'], ['suggestions', 'Suggestions'], ['reports', 'Reports'], ['places', 'Owners & verification']);

    root.innerHTML = `
      <h1>Owner dashboard</h1>
      ${App.user.verified ? '' : '<div class="notice"><strong>Verify your email to post or edit listings.</strong> We sent a link to ' + esc(App.user.email) + '. <button class="link" id="resendBtn">Resend the link</button></div>'}
      <div class="tabs" role="tablist">${tabs.map(([k, label]) => `<button role="tab" data-tab="${k}" class="${tab === k ? 'on' : ''}">${label}</button>`).join('')}</div>
      <div id="tabBody"></div>`;
    const resend = document.getElementById('resendBtn');
    if (resend) resend.onclick = async () => {
      try { App.toast((await App.api('/email/verification-notification', { method: 'POST' })).message, 4500); }
      catch (ex) { App.toast(ex.message); }
    };
    root.querySelector('.tabs').onclick = (e) => {
      const b = e.target.closest('[data-tab]');
      if (!b) return;
      if (b.dataset.tab === 'form' && tab !== 'form') editing = null;
      tab = b.dataset.tab;
      render();
    };

    if (tab === 'overview') return renderOverview();
    if (tab === 'mine') return renderMine();
    if (tab === 'inquiries') return renderInquiries();
    if (tab === 'form') return renderForm();
    if (tab === 'queue') return renderQueue();
    if (tab === 'reports') return renderReports();
    if (tab === 'suggestions') return renderSuggestions();
    if (tab === 'places') return renderPlaces();
  }

  /* ---------- my listings ---------- */
  async function renderMine() {
    const body = document.getElementById('tabBody');
    body.innerHTML = '<p class="muted">Loading…</p>';
    const { data } = await App.api('/my/listings');

    if (!data.length) {
      body.innerHTML = `<div class="panelbox"><p>You have not posted anything yet.</p><button class="btn" id="firstPost">Post your first listing</button></div>`;
      document.getElementById('firstPost').onclick = () => { tab = 'form'; editing = null; render(); };
      return;
    }

    const unpriced = data.filter((l) => l.price_min == null);
    const staleCount = data.filter((l) => l.price_stale).length;
    const banner = staleCount
      ? `<div class="notice"><strong>${staleCount} of your listings ${staleCount === 1 ? 'has a price' : 'have prices'} not confirmed in over ${C.priceStaleDays} days.</strong> Students see a "may be outdated" warning until you confirm. Use "Price is still correct" below, or edit the price.</div>`
      : '';

    const claimBanner = unpriced.length
      ? `<div class="notice"><strong>${unpriced.length === 1 ? 'A place you claimed has' : unpriced.length + ' places you claimed have'} no price yet.</strong> Click Edit to add your rates, rooms, contact details and photos so students can contact you.</div>`
      : '';

    body.innerHTML = claimBanner + banner + `<div class="panelbox">${data.map((l) => `
      <div class="my-item">
        <div>
          <h3>${esc(l.name)}</h3>
          <div class="facts"><span>${esc(l.type_label)}</span><span>${l.price_min == null ? 'No price yet' : App.peso(l.price_min) + ' per month'}</span><span>${l.rooms_available ?? '?'} room(s) open</span> ${statusBadge(l.status)}</div>
          ${l.price_min == null ? '' : `<div class="facts"><span class="${l.price_stale ? 'stale-txt' : ''}">${priceAge(l)}</span> <button class="link" data-confirm="${l.id}">Price is still correct</button></div>`}
        </div>
        <div class="my-actions">
          <button class="btn btn-ghost btn-sm" data-edit="${l.id}">Edit</button>
          <button class="btn btn-danger btn-sm" data-del="${l.id}">Delete</button>
        </div>
      </div>`).join('')}</div>`;

    body.onclick = async (e) => {
      const ed = e.target.closest('[data-edit]');
      const del = e.target.closest('[data-del]');
      const cf = e.target.closest('[data-confirm]');
      if (cf) {
        try { await App.api(`/listings/${cf.dataset.confirm}/confirm-price`, { method: 'POST' }); App.toast('Thanks. The price is marked as confirmed today.'); renderMine(); }
        catch (ex) { App.toast(ex.message); }
      } else if (ed) {
        editing = data.find((x) => x.id === +ed.dataset.edit);
        tab = 'form';
        render();
      } else if (del) {
        const l = data.find((x) => x.id === +del.dataset.del);
        if (!confirm(`Delete "${l.name}"? This also removes its photos and reviews.`)) return;
        try { await App.api('/listings/' + l.id, { method: 'DELETE' }); App.toast('Listing deleted.'); renderMine(); }
        catch (ex) { App.toast(ex.message); }
      }
    };
  }

  /* ---------- post / edit form ---------- */
  async function renderForm() {
    const l = editing;
    const body = document.getElementById('tabBody');
    const v = (k, d = '') => esc(l?.[k] ?? d);
    const have = new Set((l?.amenities || []).map((a) => a.id));

    body.innerHTML = `
    <form id="lf" class="form panelbox" novalidate>
      <label>Place name <input name="name" required maxlength="120" value="${v('name')}" placeholder="e.g. Maria's Boarding House"></label>
      <div class="row2">
        <label>Type <select name="type">${Object.entries(C.types).map(([k, t]) => `<option value="${k}" ${l?.type === k ? 'selected' : ''}>${t}</option>`).join('')}</select></label>
        <label>Who can stay <select name="gender_policy">${Object.entries(C.genders).map(([k, t]) => `<option value="${k}" ${l?.gender_policy === k ? 'selected' : ''}>${t}</option>`).join('')}</select></label>
      </div>

      <div>
        <label>Find the address or a nearby landmark<div id="acSlot"></div></label>
        <p class="hint" id="prefillNote">Search an address with OpenStreetMap, then click the map or drag the pin to the exact entrance.</p>
        <div id="pickerMap" class="picker" style="margin-top:8px"></div>
        <p class="hint" id="pinText">Click the map or drag the pin to the exact entrance.</p>
        <input type="hidden" name="lat" value="${l?.lat ?? ''}"><input type="hidden" name="lng" value="${l?.lng ?? ''}">
        <input type="hidden" name="google_place_id" value="${v('google_place_id')}">
      </div>

      <label>Address <input name="address" required maxlength="255" value="${v('address')}"></label>
      <div class="row2">
        <label>Barangay <input name="barangay" maxlength="120" value="${v('barangay')}"></label>
        <label>Rooms or beds open now <input type="number" name="rooms_available" min="0" required value="${l?.rooms_available ?? 1}"></label>
      </div>
      <div class="row2">
        <label>Lowest monthly price (₱) <input type="number" name="price_min" min="0" step="50" required value="${v('price_min')}"></label>
        <label>Highest monthly price (₱, optional) <input type="number" name="price_max" min="0" step="50" value="${v('price_max')}"></label>
      </div>
      <p class="hint">Saving a new price marks it as confirmed today. Students see how recently you confirmed it.</p>
      <div class="row2">
        <label>Contact name <input name="contact_name" maxlength="120" value="${v('contact_name', App.user.name)}"></label>
        <label>Contact number <input name="contact_phone" required maxlength="30" inputmode="tel" value="${v('contact_phone', App.user.phone || '')}" placeholder="09XX XXX XXXX"></label>
      </div>
      <label>Facebook page link (optional) <input name="facebook_url" type="url" maxlength="255" value="${v('facebook_url')}" placeholder="https://facebook.com/..."></label>
      <label>Website (optional) <input name="website_url" type="url" maxlength="255" value="${v('website_url')}" placeholder="https://..."></label>
      <label>Description <textarea name="description" maxlength="3000">${v('description')}</textarea></label>
      <label>House rules <textarea name="house_rules" maxlength="2000" placeholder="Curfew, visitors, deposit, advance payment…">${v('house_rules')}</textarea></label>

      <fieldset class="amen-pick"><legend>Amenities</legend>
        ${amenities.map((a) => `<label class="check"><input type="checkbox" name="amenities[]" value="${a.id}" ${have.has(a.id) ? 'checked' : ''}> ${esc(a.name)}</label>`).join('')}
      </fieldset>

      ${l?.photos?.length ? `<div><label>Current photos (tick to remove)</label><div class="photo-edit">${l.photos.map((p) => `<figure><img src="${esc(p.url)}" alt="" referrerpolicy="no-referrer"><label class="check"><input type="checkbox" name="remove_photo_ids[]" value="${p.id}"> Remove</label></figure>`).join('')}</div></div>` : ''}
      <label>Add photos (up to 6 total, JPG/PNG/WebP, 4 MB each) <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple></label>
      <label>Or paste photo links (one per line, https only)
        <textarea name="photo_urls_text" rows="3" placeholder="https://...jpg"></textarea>
      </label>
      <p class="hint">Right-click a photo on your own Facebook page or website and choose "Copy image address". Only use photos you own or have permission to show.</p>

      <p class="error" id="formErr" role="alert"></p>
      <div><button class="btn" id="saveBtn">${l ? 'Save changes' : 'Submit for review'}</button></div>
    </form>`;

    const form = document.getElementById('lf');
    initPicker(form, l);

    form.onsubmit = async (e) => {
      e.preventDefault();
      const err = document.getElementById('formErr');
      const btn = document.getElementById('saveBtn');
      err.textContent = '';

      if (!form.lat.value || !form.lng.value) { err.textContent = 'Drop a pin on the map to set the exact location.'; return; }

      const fd = new FormData(form);
      if (!form.elements['photos[]'].files.length) fd.delete('photos[]');
      const links = fd.get('photo_urls_text').split(/\s+/).filter(Boolean);
      fd.delete('photo_urls_text');
      if (links.some((u) => !/^https:\/\//i.test(u))) { err.textContent = 'Photo links must start with https://'; return; }
      links.forEach((u) => fd.append('photo_urls[]', u));

      btn.disabled = true;
      try {
        if (l) { fd.append('_method', 'PUT'); await App.api('/listings/' + l.id, { method: 'POST', form: fd }); App.toast('Changes saved.'); }
        else { await App.api('/listings', { method: 'POST', form: fd }); App.toast(App.user.role === 'admin' ? 'Listing is live.' : 'Submitted. An admin will review it shortly.', 5000); }
        editing = null; tab = 'mine'; render();
      } catch (ex) {
        err.textContent = firstError(ex);
        err.scrollIntoView({ behavior: 'smooth', block: 'center' });
      } finally { btn.disabled = false; }
    };
  }

  async function initPicker(form, l) {
    const el = document.getElementById('pickerMap');
    const start = l ? [l.lat, l.lng] : [C.center.lat, C.center.lng];
    const map = L.map(el).setView(start, l ? 17 : 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);
    let marker = null;
    let lastNominatimRequest = 0;
    const allowNominatimRequest = () => {
      const now = Date.now();
      if (now - lastNominatimRequest < 1000) return false;
      lastNominatimRequest = now;
      return true;
    };
    const bindMarker = (nextMarker) => {
      marker = nextMarker;
      marker.on('dragend', (event) => setPoint(event.target.getLatLng(), { reverse: true }));
    };
    if (l) bindMarker(L.marker(start, { draggable: true, title: 'Drag to adjust' }).addTo(map));

    async function reverseGeocode(lat, lng) {
      if (form.address.value || !allowNominatimRequest()) return;
      try {
        const response = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`);
        const result = await response.json();
        if (!form.address.value && result.display_name) form.address.value = result.display_name;
      } catch {}
    }

    function setPoint(point, { reverse = false } = {}) {
      const lat = point.lat;
      const lng = point.lng;
      if (!marker) bindMarker(L.marker([lat, lng], { draggable: true, title: 'Drag to adjust' }).addTo(map));
      marker.setLatLng([lat, lng]);
      form.lat.value = lat.toFixed(7);
      form.lng.value = lng.toFixed(7);
      document.getElementById('pinText').textContent = `Pin set at ${lat.toFixed(5)}, ${lng.toFixed(5)}. Drag it to fine-tune.`;
      if (reverse) reverseGeocode(lat, lng);
    }

    if (l) setPoint({ lat: l.lat, lng: l.lng });
    map.on('click', (event) => setPoint(event.latlng, { reverse: true }));

    const search = document.createElement('div');
    search.className = 'address-search';
    search.innerHTML = '<input type="search" placeholder="Search an address or landmark in Davao" aria-label="Search an address"><button type="button" class="btn btn-ghost btn-sm">Search</button><span class="hint" aria-live="polite"></span>';
    document.getElementById('acSlot').appendChild(search);
    const input = search.querySelector('input');
    const button = search.querySelector('button');
    const status = search.querySelector('.hint');
    const findAddress = async () => {
      const query = input.value.trim();
      if (!query) return;
      if (!allowNominatimRequest()) {
        status.textContent = 'Please wait a moment before searching again.';
        return;
      }
      button.disabled = true;
      status.textContent = 'Searching…';
      try {
        const response = await fetch(`https://nominatim.openstreetmap.org/search?format=jsonv2&addressdetails=1&limit=1&countrycodes=ph&q=${encodeURIComponent(query + ', Davao')}`);
        const [result] = await response.json();
        if (!result) { status.textContent = 'No address found.'; return; }
        const point = { lat: Number(result.lat), lng: Number(result.lon) };
        map.setView([point.lat, point.lng], 17);
        setPoint(point);
        form.address.value = result.display_name || form.address.value;
        const address = result.address || {};
        if (!form.name.value && result.name) form.name.value = result.name;
        if (!form.barangay.value) form.barangay.value = address.suburb || address.neighbourhood || address.village || '';
        status.textContent = 'Address found. Check the pin and fields.';
      } catch {
        status.textContent = 'Search failed. You can still click the map to place the pin.';
      } finally { button.disabled = false; }
    };
    button.onclick = findAddress;
    input.onkeydown = (event) => { if (event.key === 'Enter') { event.preventDefault(); findAddress(); } };
  }

  /* ---------- inquiries inbox ---------- */
  const inqLabel = { new: 'New', contacted: 'Contacted', closed: 'Closed' };

  async function renderInquiries() {
    const body = document.getElementById('tabBody');
    body.innerHTML = '<p class="muted">Loading…</p>';
    const { data } = await App.api('/my/inquiries');

    if (!data.length) {
      body.innerHTML = '<div class="panelbox"><p class="muted">No inquiries yet. When a student messages you from a listing, it shows up here and you get an email.</p></div>';
      return;
    }

    body.innerHTML = `<div class="panelbox">${data.map((i) => `
      <div class="my-item">
        <div>
          <h3>${esc(i.name)} <span class="badge ${esc(i.status)}">${inqLabel[i.status]}</span></h3>
          <div class="facts"><span>About ${esc(i.listing)}</span><span>${esc(i.created_at)}</span>${i.visit_date ? `<span>Wants to visit ${esc(i.visit_date)}</span>` : ''}${i.move_in_date ? `<span>Move-in ${esc(i.move_in_date)}</span>` : ''}</div>
          <p class="facts"><a href="tel:${esc(i.phone.replace(/[^\d+]/g, ''))}">${esc(i.phone)}</a>${i.email ? `<a href="mailto:${esc(i.email)}">${esc(i.email)}</a>` : ''}</p>
          <p style="margin:6px 0 0;white-space:pre-line;max-width:60ch">${esc(i.message)}</p>
        </div>
        <div class="my-actions">
          ${i.status === 'new' ? `<button class="btn btn-sm" data-inq="${i.id}" data-st="contacted">Mark contacted</button>` : ''}
          ${i.status !== 'closed' ? `<button class="btn btn-ghost btn-sm" data-inq="${i.id}" data-st="closed">Close</button>` : `<button class="btn btn-ghost btn-sm" data-inq="${i.id}" data-st="new">Reopen</button>`}
        </div>
      </div>`).join('')}</div>`;

    body.onclick = async (e) => {
      const b = e.target.closest('[data-inq]');
      if (!b) return;
      try {
        await App.api(`/inquiries/${b.dataset.inq}/status`, { method: 'PATCH', body: { status: b.dataset.st } });
        render(); // refresh list and the "new" count in the tab
      } catch (ex) { App.toast(ex.message); }
    };
  }

  /* ---------- admin: reports ---------- */
  async function renderReports() {
    const body = document.getElementById('tabBody');
    body.innerHTML = '<p class="muted">Loading…</p>';
    const { data } = await App.api('/admin/reports?status=open');

    if (!data.length) { body.innerHTML = '<div class="panelbox"><p class="muted">No open reports.</p></div>'; return; }

    body.innerHTML = `<div class="panelbox">${data.map((r) => `
      <div class="my-item">
        <div>
          <h3>${esc(r.reason_label)}</h3>
          <div class="facts"><span>${esc(r.listing.name)}</span>${r.listing.claimed ? `<span>Owner: ${esc(r.owner)}</span>` : '<span>Unclaimed place</span>'}${r.listing_open_scams ? `<span class="stale-txt">${r.listing_open_scams} scam flag(s) from different people</span>` : ''}<span>Reported by ${esc(r.reporter)}</span><span>${esc(r.created_at)}</span></div>
          ${r.message ? `<p style="margin:6px 0 0;max-width:60ch">${esc(r.message)}</p>` : ''}
        </div>
        <div class="my-actions">
          ${r.reason === 'claim' ? `<button class="btn btn-sm" data-claim="${r.id}">Give listing to reporter</button>` : ''}
          <button class="btn btn-sm" data-rep="${r.id}" data-st="resolved">Resolved</button>
          <button class="btn btn-ghost btn-sm" data-rep="${r.id}" data-st="dismissed">Dismiss</button>
          <button class="btn btn-danger btn-sm" data-rep="${r.id}" data-hide="${r.listing.id}">Hide listing</button>
        </div>
      </div>`).join('')}</div>`;

    body.onclick = async (e) => {
      const c = e.target.closest('[data-claim]');
      if (c) {
        if (!confirm('Verify ownership first (call or message them). Transfer this listing to the reporter?')) return;
        try { await App.api(`/admin/reports/${c.dataset.claim}/approve-claim`, { method: 'POST' }); App.toast('Listing transferred.'); renderReports(); }
        catch (ex) { App.toast(ex.message); }
        return;
      }
      const b = e.target.closest('[data-rep]');
      if (!b) return;
      try {
        if (b.dataset.hide) {
          if (!confirm('Hide this listing from students? The owner can edit it and it returns to review.')) return;
          await App.api(`/admin/listings/${b.dataset.hide}/status`, { method: 'PATCH', body: { status: 'rejected' } });
        }
        await App.api(`/admin/reports/${b.dataset.rep}`, { method: 'PATCH', body: { status: b.dataset.hide ? 'resolved' : b.dataset.st } });
        App.toast('Report updated.');
        renderReports();
      } catch (ex) { App.toast(ex.message); }
    };
  }

  /* ---------- admin: overview + activity log ---------- */
  async function renderOverview() {
    const body = document.getElementById('tabBody');
    body.innerHTML = '<p class="muted">Loading…</p>';
    const [o, a] = await Promise.all([App.api('/admin/overview'), App.api('/admin/activity')]);
    const n = o.needs_attention, d = o.directory, w = o.activity;

    const stat = (label, value, go, warn) => `<button class="stat${warn && value ? ' warn' : ''}" ${go ? `data-go="${go}"` : 'disabled'}><strong>${value}</strong><span>${label}</span></button>`;

    body.innerHTML = `
      <h2 class="sec-h">Needs attention</h2>
      <div class="stats">
        ${stat('Listings to review', n.pending_listings, 'queue', true)}
        ${stat('Open reports', n.open_reports, 'reports', true)}
        ${stat('Ownership claims', n.open_claims, 'reports', true)}
        ${stat('Suggestions to review', n.pending_suggestions, 'suggestions', true)}
      </div>
      <h2 class="sec-h">Directory</h2>
      <div class="stats">
        ${stat('Live places', d.live_places)}${stat('Run by owners', d.owner_run, 'places')}${stat('Not yet claimed', d.unclaimed)}
        ${stat('Verified owners', d.verified_owners, 'places')}${stat('With a price', d.with_price)}${stat('Prices out of date', d.stale_prices, null, true)}
      </div>
      <h2 class="sec-h">Last 7 days</h2>
      <div class="stats">${stat('Inquiries sent', w.inquiries_7d)}${stat('New accounts', w.new_users_7d)}</div>
      <h2 class="sec-h">Recent admin activity</h2>
      <div class="panelbox">${a.data.length ? a.data.map((r) => `<div class="my-item"><div><strong>${esc(r.who)}</strong> ${esc(r.summary)}</div><span class="muted">${esc(r.when)}</span></div>`).join('') : '<p class="muted">No admin actions yet.</p>'}</div>`;

    body.onclick = (e) => {
      const g = e.target.closest('[data-go]');
      if (g) { tab = g.dataset.go; render(); }
    };
  }

  /* ---------- admin: community suggestions ---------- */
  async function renderSuggestions() {
    const body = document.getElementById('tabBody');
    body.innerHTML = '<p class="muted">Loading…</p>';
    const { data } = await App.api('/admin/suggestions');

    if (!data.length) { body.innerHTML = '<div class="panelbox"><p class="muted">No suggestions waiting. Prices and photos that students suggest for unclaimed places show up here.</p></div>'; return; }

    const show = (s) => [
      s.price_min != null ? `Price ${App.peso(s.price_min)}${s.price_max ? '–' + App.peso(s.price_max) : ''}` : null,
      s.rooms_available != null ? `${s.rooms_available} room(s) open` : null,
      s.contact_phone ? `Phone ${esc(s.contact_phone)}` : null,
    ].filter(Boolean).join(' · ') || 'No price or room details';

    body.innerHTML = `<div class="panelbox">${data.map((s) => `
      <div class="my-item">
        <div>
          <h3>${esc(s.listing.name)}</h3>
          <div class="facts"><span>${show(s.suggested)}</span><span>by ${esc(s.by)}</span><span>${esc(s.created_at)}</span></div>
          ${s.suggested.photo_url ? `<p class="facts"><img src="${esc(s.suggested.photo_url)}" alt="Suggested photo" referrerpolicy="no-referrer" style="max-height:90px;border-radius:6px"> <a href="${esc(s.suggested.photo_url)}" target="_blank" rel="noopener noreferrer">Open photo</a>${s.suggested.photo_credit ? `<span>Credit: ${esc(s.suggested.photo_credit)}</span>` : ''}</p>` : ''}
          ${s.suggested.note ? `<p style="margin:6px 0 0;max-width:60ch">${esc(s.suggested.note)}</p>` : ''}
        </div>
        <div class="my-actions">
          <button class="btn btn-sm" data-sg="${s.id}" data-act="approve">Approve</button>
          <button class="btn btn-ghost btn-sm" data-sg="${s.id}" data-act="reject">Reject</button>
        </div>
      </div>`).join('')}</div>`;

    body.onclick = async (e) => {
      const b = e.target.closest('[data-sg]');
      if (!b) return;
      try {
        await App.api(`/admin/suggestions/${b.dataset.sg}/${b.dataset.act}`, { method: 'POST' });
        App.toast(b.dataset.act === 'approve' ? 'Applied to the listing.' : 'Rejected.');
        renderSuggestions();
      } catch (ex) { App.toast(ex.message); }
    };
  }

  /* ---------- admin: verify owners ---------- */
  async function renderPlaces() {
    const body = document.getElementById('tabBody');
    body.innerHTML = '<p class="muted">Loading…</p>';
    const { data } = await App.api('/admin/listings?status=approved');
    const owned = data.filter((l) => l.claimed);

    if (!owned.length) { body.innerHTML = '<div class="panelbox"><p class="muted">No owner-run places yet.</p></div>'; return; }

    body.innerHTML = `<div class="panelbox"><p class="hint" style="margin-bottom:8px">Mark a place verified after you have confirmed by phone that the owner really runs it. Students see a "Verified owner" badge.</p>${owned.map((l) => `
      <div class="my-item">
        <div>
          <h3>${esc(l.name)} ${l.verified ? '<span class="badge approved">Verified owner</span>' : ''}</h3>
          <div class="facts"><span>Owner: ${esc(l.owner?.name)} (${esc(l.owner?.email)})</span>${l.contact_phone ? `<span>${esc(l.contact_phone)}</span>` : ''}${l.open_reports ? `<span class="stale-txt">${l.open_reports} open report(s)</span>` : ''}</div>
        </div>
        <div class="my-actions"><button class="btn ${l.verified ? 'btn-ghost' : ''} btn-sm" data-vf="${l.id}" data-v="${l.verified ? 0 : 1}">${l.verified ? 'Remove badge' : 'Mark verified'}</button></div>
      </div>`).join('')}</div>`;

    body.onclick = async (e) => {
      const b = e.target.closest('[data-vf]');
      if (!b) return;
      try {
        await App.api(`/admin/listings/${b.dataset.vf}/verify`, { method: 'PATCH', body: { verified: b.dataset.v === '1' } });
        renderPlaces();
      } catch (ex) { App.toast(ex.message); }
    };
  }

  /* ---------- admin queue ---------- */
  async function renderQueue() {
    const body = document.getElementById('tabBody');
    body.innerHTML = '<p class="muted">Loading…</p>';
    const { data } = await App.api('/admin/listings?status=pending');

    if (!data.length) { body.innerHTML = '<div class="panelbox"><p class="muted">Nothing is waiting for review.</p></div>'; return; }

    body.innerHTML = `<div class="panelbox">${data.map((l) => `
      <div class="my-item">
        <div>
          <h3>${esc(l.name)}</h3>
          <div class="facts"><span>${esc(l.type_label)}</span><span>${l.price_min == null ? 'No price' : App.peso(l.price_min)}</span><span>${esc(l.address)}</span><span>Owner: ${esc(l.owner?.name)} (${esc(l.owner?.email)})</span>${l.open_reports ? `<span class="stale-txt">${l.open_reports} open report(s) — check these before approving</span>` : ''}</div>
          ${l.photos?.length ? `<p class="facts">${l.photos.map((p) => `<img src="${esc(p.url)}" alt="Submitted photo" referrerpolicy="no-referrer" style="height:64px;border-radius:6px">`).join('')}</p>` : ''}
          <p class="facts"><a target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat=${l.lat}&mlon=${l.lng}#map=18/${l.lat}/${l.lng}">Check the pin on OpenStreetMap</a></p>
        </div>
        <div class="my-actions">
          <button class="btn btn-sm" data-st="approved" data-id="${l.id}">Approve</button>
          <button class="btn btn-danger btn-sm" data-st="rejected" data-id="${l.id}">Reject</button>
        </div>
      </div>`).join('')}</div>`;

    body.onclick = async (e) => {
      const b = e.target.closest('[data-st]');
      if (!b) return;
      try {
        await App.api(`/admin/listings/${b.dataset.id}/status`, { method: 'PATCH', body: { status: b.dataset.st } });
        App.toast(b.dataset.st === 'approved' ? 'Approved. It is live on the map.' : 'Rejected.');
        renderQueue();
      } catch (ex) { App.toast(ex.message); }
    };
  }

  App.onAuth((u) => { tab = u?.role === 'admin' ? 'overview' : 'mine'; editing = null; render().catch((ex) => App.toast(ex.message)); });
  App.loadUser();
})();
