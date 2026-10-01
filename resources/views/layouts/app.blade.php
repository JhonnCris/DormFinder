<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dorm/BH Finder – Davao')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="@yield('body_class')">
<header class="topbar">
    <a class="brand" href="{{ route('finder') }}">Dorm/BH Finder <span>Davao</span></a>
    <nav>
        <a href="{{ route('finder') }}">Find a place</a>
        <a href="{{ route('owner') }}">For owners</a>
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
        <label>Password <input name="password" type="password" required minlength="8" autocomplete="current-password"></label>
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
</body>
</html>
