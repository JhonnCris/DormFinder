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
        const dialog = document.getElementById('authDialog');
        dialog.addEventListener('close', () => resolve(null), { once: true });
        dialog.showModal();
      });
    },
    _setMode(mode) {
      App._mode = mode;
      const reg = mode === 'register';
      const forgot = mode === 'forgot';
      document.getElementById('authTitle').textContent = forgot ? 'Reset your password' : reg ? 'Create an account' : 'Log in';
      document.getElementById('authSubmit').textContent = forgot ? 'Send reset link' : reg ? 'Create account' : 'Log in';
      document.getElementById('passRow').hidden = forgot;
      document.getElementById('forgotRow').hidden = mode !== 'login';
      document.getElementById('nameRow').hidden = !reg;
      document.getElementById('roleRow').hidden = !reg;
      document.getElementById('authSwitchText').textContent = mode === 'login' ? 'New here?' : 'Already have an account?';
      document.getElementById('authSwitch').textContent = mode === 'login' ? 'Create an account' : 'Log in';
      document.querySelector('#authForm [name=password]').autocomplete = reg ? 'new-password' : 'current-password';
      document.getElementById('authErr').textContent = '';
      document.getElementById('authErr').className = 'error';
    },

    openAccount() {
      const u = App.user;
      document.getElementById('accountInfo').textContent = `${u.email} · ${u.role}`;
      document.getElementById('verifyRow').hidden = u.verified;
      document.getElementById('pwMsg').textContent = '';
      document.getElementById('accountDialog').showModal();
    },

    _renderSlot() {
      const slot = document.getElementById('authSlot');
      if (!slot) return;
      if (App.user) {
        slot.innerHTML = `<button class="link who-btn" id="accountBtn">${App.esc(App.user.name)}</button><button class="btn btn-light btn-sm" id="logoutBtn">Log out</button>`;
        document.getElementById('logoutBtn').onclick = App.logout;
        document.getElementById('accountBtn').onclick = App.openAccount;
      } else {
        slot.innerHTML = `<button class="btn btn-light btn-sm" id="loginBtn">Log in</button>`;
        document.getElementById('loginBtn').onclick = () => App.openAuth('login');
      }
    },
  });

  document.getElementById('authSwitch').onclick = () => App._setMode(App._mode === 'login' ? 'register' : 'login');
  document.getElementById('forgotLink').onclick = () => App._setMode('forgot');

  document.getElementById('resendVerify').onclick = async () => {
    try { App.toast((await App.api('/email/verification-notification', { method: 'POST' })).message, 4500); }
    catch (ex) { App.toast(ex.message); }
  };

  document.getElementById('pwForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const f = e.target;
    const msg = document.getElementById('pwMsg');
    msg.className = 'error';
    msg.textContent = '';
    try {
      const res = await App.api('/me/password', { method: 'PATCH', body: { current_password: f.current_password.value, password: f.password.value } });
      f.reset();
      msg.className = 'ok-note';
      msg.textContent = res.message;
    } catch (ex) {
      msg.textContent = Object.values(ex.errors || {}).flat()[0] || ex.message;
    }
  });

  document.getElementById('authForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const f = e.target;
    const btn = document.getElementById('authSubmit');
    const err = document.getElementById('authErr');
    err.textContent = '';
    btn.disabled = true;

    if (App._mode === 'forgot') {
      try {
        const res = await App.api('/forgot-password', { method: 'POST', body: { email: f.email.value.trim() } });
        err.className = 'ok-note';
        err.textContent = res.message;
      } catch (ex) {
        err.className = 'error';
        err.textContent = Object.values(ex.errors || {}).flat()[0] || ex.message;
      } finally { btn.disabled = false; }
      return;
    }
    err.className = 'error';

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
      App.toast(App._mode === 'register' && !res.user.verified ? 'Welcome! We sent a link to verify your email.' : 'Welcome, ' + res.user.name + '.', 4500);
      App._resolveAuth?.(res.user);
    } catch (ex) {
      err.textContent = Object.values(ex.errors).flat()[0] || ex.message;
    } finally {
      btn.disabled = false;
    }
  });
})();
