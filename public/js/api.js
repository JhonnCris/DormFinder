/* Shared helpers: API client, token storage, auth dialog, toast. */
(() => {
  const KEY = 'dbf_token';

  const App = (window.App = {
    cfg: window.APP_CONFIG,
    token: localStorage.getItem(KEY),
    user: null,
    _subs: [],

    esc(s) {
      return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    },
    peso(n) {
      return '₱' + Number(n).toLocaleString('en-PH');
    },
    stars(n) {
      const r = Math.round(n || 0);
      return '★'.repeat(r) + '☆'.repeat(5 - r);
    },

    toast(msg, ms = 3200) {
      const t = document.getElementById('toast');
      t.textContent = msg;
      t.classList.add('show');
      clearTimeout(App._tt);
      App._tt = setTimeout(() => t.classList.remove('show'), ms);
    },

    onAuth(fn) {
      App._subs.push(fn);
    },
    _emit() {
      App._subs.forEach((fn) => fn(App.user));
    },

    async api(path, opts = {}) {
      const headers = { Accept: 'application/json' };
      if (App.token) headers.Authorization = 'Bearer ' + App.token;

      let body;
      if (opts.form) {
        body = opts.form; // FormData: browser sets the multipart boundary
      } else if (opts.body) {
        headers['Content-Type'] = 'application/json';
        body = JSON.stringify(opts.body);
      }

      const res = await fetch('/api' + path, { method: opts.method || 'GET', headers, body });
      if (res.status === 204) return null;

      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        if (res.status === 401 && App.token) App.setToken(null);
        const err = new Error(data.message || 'Something went wrong. Try again.');
        err.status = res.status;
        err.errors = data.errors || {};
        throw err;
      }
      return data;
    },

    setToken(t) {
      App.token = t;
      if (t) localStorage.setItem(KEY, t);
      else {
        localStorage.removeItem(KEY);
        App.user = null;
        App._renderSlot();
        App._emit();
      }
    },

    async loadUser() {
      if (App.token) {
        try {
          App.user = (await App.api('/me')).user;
        } catch {
          App.user = null;
        }
      }
      App._renderSlot();
      App._emit();
      return App.user;
    },

    async logout() {
      try { await App.api('/logout', { method: 'POST' }); } catch {}
      App.setToken(null);
      App.toast('You are logged out.');
    },

    /* ---- auth dialog ---- */
    _mode: 'login',
    openAuth(mode = 'login') {
      return new Promise((resolve) => {
        App._resolveAuth = resolve;
        App._setMode(mode);
        document.getElementById('authDialog').showModal();
      });
    },
    _setMode(mode) {
      App._mode = mode;
      const reg = mode === 'register';
      document.getElementById('authTitle').textContent = reg ? 'Create an account' : 'Log in';
      document.getElementById('authSubmit').textContent = reg ? 'Create account' : 'Log in';
      document.getElementById('nameRow').hidden = !reg;
      document.getElementById('roleRow').hidden = !reg;
      document.getElementById('authSwitchText').textContent = reg ? 'Already have an account?' : 'New here?';
      document.getElementById('authSwitch').textContent = reg ? 'Log in' : 'Create an account';
      document.querySelector('#authForm [name=password]').autocomplete = reg ? 'new-password' : 'current-password';
      document.getElementById('authErr').textContent = '';
    },

    _renderSlot() {
      const slot = document.getElementById('authSlot');
      if (!slot) return;
      if (App.user) {
        slot.innerHTML = `<span class="who">${App.esc(App.user.name)}</span><button class="btn btn-light btn-sm" id="logoutBtn">Log out</button>`;
        document.getElementById('logoutBtn').onclick = App.logout;
      } else {
        slot.innerHTML = `<button class="btn btn-light btn-sm" id="loginBtn">Log in</button>`;
        document.getElementById('loginBtn').onclick = () => App.openAuth('login');
      }
    },
  });

  document.getElementById('authSwitch').onclick = () => App._setMode(App._mode === 'login' ? 'register' : 'login');

  document.getElementById('authForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const f = e.target;
    const btn = document.getElementById('authSubmit');
    const err = document.getElementById('authErr');
    err.textContent = '';
    btn.disabled = true;

    const payload = { email: f.email.value.trim(), password: f.password.value };
    if (App._mode === 'register') {
      payload.name = f.name.value.trim();
      payload.role = f.role.value;
    }

    try {
      const res = await App.api(App._mode === 'register' ? '/register' : '/login', { method: 'POST', body: payload });
      App.setToken(res.token);
      App.user = res.user;
      App._renderSlot();
      App._emit();
      f.reset();
      document.getElementById('authDialog').close();
      App.toast('Welcome, ' + res.user.name + '.');
      App._resolveAuth?.(res.user);
    } catch (ex) {
      err.textContent = Object.values(ex.errors).flat()[0] || ex.message;
    } finally {
      btn.disabled = false;
    }
  });
})();
