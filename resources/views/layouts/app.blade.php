<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dorm/BH Finder – Davao')</title>
    <meta name="description" content="Find dorms, boarding houses and bedspaces near Davao City campuses. Real locations on a map, honest prices, and direct contact with owners.">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#0A4242">
    <link rel="icon" href="{{ asset('icon-192.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('icon-192.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600;700&family=Vollkorn:wght@600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="@yield('body_class')">
<a class="skip" href="#main">Skip to content</a>
<header class="topbar">
    <a class="brand" href="{{ route('finder') }}">Dorm/BH Finder <span>Davao</span></a>
    <nav aria-label="Primary navigation">
        <a href="{{ route('finder') }}" @if (request()->routeIs('finder')) aria-current="page" @endif>Find a place</a>
        <a href="{{ route('owner') }}" @if (request()->routeIs('owner')) aria-current="page" @endif>For owners</a>
        <span id="authSlot"></span>
    </nav>
</header>

@yield('content')

<dialog id="authDialog" class="dialog">
    <form method="dialog" class="dialog-close"><button aria-label="Close">×</button></form>
    <h2 id="authTitle">Log in</h2>
    <form id="authForm" novalidate>
        <label id="nameRow" hidden>Full name <input name="name" autocomplete="name"></label>
        <label>Email <input name="email" type="email" required autocomplete="email"></label>
        <label id="passRow">Password <input name="password" type="password" required minlength="8" autocomplete="current-password"></label>
        <label id="roleRow" hidden>I am a
            <select name="role">
                <option value="student">Student or tenant looking for a place</option>
                <option value="owner">Owner who wants to post a place</option>
            </select>
        </label>
        <p id="authErr" class="error" role="alert"></p>
        <button class="btn" id="authSubmit">Log in</button>
    </form>
    <p class="switch"><span id="authSwitchText">New here?</span> <button type="button" class="link" id="authSwitch">Create an account</button></p>
    <p class="switch" id="forgotRow"><button type="button" class="link" id="forgotLink">Forgot your password?</button></p>
</dialog>

<dialog id="accountDialog" class="dialog">
    <form method="dialog" class="dialog-close"><button aria-label="Close">×</button></form>
    <h2>Your account</h2>
    <p class="muted" id="accountInfo" style="margin:0 0 12px"></p>
    <p id="verifyRow" class="notice" hidden>Your email is not verified yet. <button type="button" class="link" id="resendVerify">Resend the link</button></p>
    <form id="pwForm" novalidate>
        <h3 style="font-size:16px;margin-bottom:8px">Change password</h3>
        <label>Current password <input name="current_password" type="password" required autocomplete="current-password"></label>
        <label>New password (at least 8 characters) <input name="password" type="password" required minlength="8" autocomplete="new-password"></label>
        <p id="pwMsg" class="error" role="alert"></p>
        <button class="btn" id="pwBtn">Change password</button>
    </form>
</dialog>

<div id="toast" class="toast" role="status" aria-live="polite"></div>

@php
    $appConfig = [
        'center' => config('davao.center'),
        'zoom' => config('davao.zoom'),
        'bounds' => config('davao.bounds'),
        'priceStaleDays' => config('davao.price_stale_days'),
        'schools' => config('davao.schools'),
        'types' => \App\Models\Listing::TYPES,
        'genders' => \App\Models\Listing::GENDERS,
    ];
@endphp
<script>
    window.APP_CONFIG = @json($appConfig);
</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
<script src="{{ asset('js/api.js') }}"></script>
@stack('scripts')
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
    }
</script>
</body>
</html>
