<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ \App\Models\Setting::get('app_name', config('app.name')) }}</title>
    <script>(function(){var t=localStorage.getItem('theme')||'light';document.documentElement.setAttribute('data-bs-theme',t);})();</script>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body>
@php($brand = \App\Models\Setting::get('app_name', config('app.name')))
<div class="auth-wrap">
    <aside class="auth-aside">
        <div>
            <h2 class="fw-bold mb-3"><i class="bi bi-chat-dots-fill me-2"></i>{{ $brand }}</h2>
            <p class="lead opacity-75 mb-4">The all-in-one platform for Bulk SMS, MMS, WhatsApp &amp; Voice marketing.</p>
            <div class="auth-feature"><i class="bi bi-send-check-fill"></i><div><strong>Send at scale</strong><div class="opacity-75 small">Campaigns, scheduling, drip sequences &amp; two-way SMS.</div></div></div>
            <div class="auth-feature"><i class="bi bi-hdd-network-fill"></i><div><strong>250+ gateways</strong><div class="opacity-75 small">Twilio, Vonage, Plivo, Broadnet &amp; any custom provider.</div></div></div>
            <div class="auth-feature"><i class="bi bi-graph-up-arrow"></i><div><strong>Real-time reporting</strong><div class="opacity-75 small">Delivery analytics, billing &amp; API access.</div></div></div>
        </div>
    </aside>
    <div class="auth-form-side">
        <div class="auth-card">
            @yield('content')
        </div>
    </div>
</div>
</body>
</html>
