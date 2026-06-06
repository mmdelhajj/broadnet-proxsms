<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Models\Setting::get('app_name', config('app.name')) }} — Bulk SMS Marketing Platform</title>
    <script>(function(){var t=localStorage.getItem('theme')||'light';document.documentElement.setAttribute('data-bs-theme',t);})();</script>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body>
@php($brand = \App\Models\Setting::get('app_name', config('app.name')))
<nav class="navbar navbar-expand-md bg-white border-bottom sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ url('/') }}">
            <span class="brand-mark" style="width:32px;height:32px;border-radius:8px;background:linear-gradient(135deg,var(--brand),#1d4ed8);display:grid;place-items:center;color:#fff"><i class="bi bi-chat-dots-fill"></i></span>
            {{ $brand }}
        </a>
        <div class="ms-auto d-flex gap-2">
            @auth
                <a href="{{ route('home') }}" class="btn btn-primary">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-outline-secondary">Login</a>
                @if (Route::has('register'))<a href="{{ route('register') }}" class="btn btn-primary">Get started</a>@endif
            @endauth
        </div>
    </div>
</nav>

<section class="landing-hero py-5">
    <div class="container py-5 text-center">
        <span class="badge badge-soft-primary rounded-pill mb-3 px-3 py-2"><i class="bi bi-stars me-1"></i>All-in-one messaging platform</span>
        <h1 class="display-4 fw-bold mb-3">Bulk SMS, MMS, WhatsApp &amp; Voice<br>marketing at scale</h1>
        <p class="lead text-secondary mb-4 mx-auto" style="max-width:640px;">
            Reach your customers everywhere with campaigns, drip sequences, two-way SMS,
            250+ gateways, billing, and a powerful API — all in one place.
        </p>
        <div class="d-flex gap-2 justify-content-center">
            <a href="{{ route('register') }}" class="btn btn-primary btn-lg px-4">Start free <i class="bi bi-arrow-right ms-1"></i></a>
            <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-lg px-4">Sign in</a>
        </div>
    </div>
</section>

<section class="container py-5">
    <div class="row g-4">
        @foreach([
            ['bi-megaphone-fill','Campaign Builder','Send via contact groups or CSV — queued and delivered one by one.'],
            ['bi-diagram-3-fill','Drip Campaigns','Multi-step automated sequences with smart delays.'],
            ['bi-hdd-network-fill','250+ Gateways','Twilio, Vonage, Plivo, Broadnet and any custom provider.'],
            ['bi-chat-left-dots-fill','Two-way SMS','Receive replies, keywords and opt-outs automatically.'],
            ['bi-graph-up-arrow','Analytics','Delivery reports, charts and exportable history.'],
            ['bi-code-slash','Developer API','Token-authenticated REST API with full docs.'],
        ] as [$icon,$title,$desc])
            <div class="col-md-4">
                <div class="card h-100 p-3">
                    <div class="stat-icon mb-3" style="background:rgba(37,99,235,.12);color:var(--brand);width:46px;height:46px;border-radius:12px;display:grid;place-items:center;font-size:1.3rem"><i class="bi {{ $icon }}"></i></div>
                    <h5 class="fw-semibold">{{ $title }}</h5>
                    <p class="text-secondary mb-0">{{ $desc }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>

<footer class="border-top py-4 text-center text-secondary small">
    © {{ date('Y') }} {{ $brand }}. All rights reserved.
</footer>
</body>
</html>
