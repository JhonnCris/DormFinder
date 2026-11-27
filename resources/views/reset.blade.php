@extends('layouts.app')

@section('title', 'Reset password – Dorm/BH Finder')
@section('body_class', 'page-owner')

@section('content')
<main class="owner-wrap" style="max-width:460px">
    <h1>Choose a new password</h1>
    <form id="resetForm" class="form panelbox" style="margin-top:16px" novalidate>
        <label>Email <input name="email" type="email" required autocomplete="email"></label>
        <label>New password (at least 8 characters) <input name="password" type="password" required minlength="8" autocomplete="new-password"></label>
        <p id="resetMsg" class="error" role="alert"></p>
        <button class="btn" id="resetBtn">Save new password</button>
    </form>
</main>
@endsection

@push('scripts')
<script>
(() => {
  const params = new URLSearchParams(location.search);
  const form = document.getElementById('resetForm');
  const msg = document.getElementById('resetMsg');
  form.email.value = params.get('email') || '';

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('resetBtn');
    msg.className = 'error';
    msg.textContent = '';
    btn.disabled = true;
    try {
      const res = await App.api('/reset-password', {
        method: 'POST',
        body: { token: params.get('token') || '', email: form.email.value.trim(), password: form.password.value },
      });
      form.reset();
      msg.className = 'ok-note';
      msg.textContent = res.message;
      setTimeout(() => App.openAuth('login'), 800);
    } catch (ex) {
      msg.textContent = Object.values(ex.errors || {}).flat()[0] || ex.message;
    } finally { btn.disabled = false; }
  });
  App.loadUser();
})();
</script>
@endpush
