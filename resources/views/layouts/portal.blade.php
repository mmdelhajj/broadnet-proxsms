<!DOCTYPE html>
<html lang="{{ str_replace('_','-',app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ \App\Models\Setting::get('app_name', config('app.name')) }}</title>
    <script>(function(){var t=localStorage.getItem('theme')||'light';document.documentElement.setAttribute('data-bs-theme',t);})();</script>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body>
@php
    $u = auth()->user();
    $brand = \App\Models\Setting::get('app_name', config('app.name'));
    $customerNav = [
        'Main' => [
            ['dashboard', 'Dashboard', 'bi-grid-1x2-fill'],
            ['quicksend.create', 'Quick Send', 'bi-send-fill'],
            ['campaigns.index', 'Campaigns', 'bi-megaphone-fill'],
            ['drips.index', 'Drip Campaigns', 'bi-diagram-3-fill'],
        ],
        'Audience' => [
            ['groups.index', 'Contacts', 'bi-people-fill'],
            ['sender-ids.index', 'Sender IDs', 'bi-person-badge-fill'],
            ['numbers.index', 'Numbers', 'bi-telephone-fill'],
            ['keywords.index', 'Keywords', 'bi-key-fill'],
            ['templates.index', 'Templates', 'bi-file-earmark-text-fill'],
            ['automations.index', 'Automations', 'bi-robot'],
        ],
        'Account' => [
            ['history.index', 'History', 'bi-clock-history'],
            ['announcements.index', 'Announcements', 'bi-broadcast'],
            ['billing.index', 'Billing', 'bi-wallet2'],
            ['payments.create', 'Buy Credits', 'bi-credit-card-fill'],
            ['referrals.index', 'Referrals', 'bi-gift-fill'],
            ['api-tokens.index', 'Developers', 'bi-code-slash'],
        ],
    ];
    $adminNav = [
        'Overview' => [
            ['admin.dashboard', 'Dashboard', 'bi-speedometer2'],
            ['admin.users.index', 'Customers', 'bi-people-fill'],
        ],
        'Messaging' => [
            ['admin.gateways.index', 'Sending Servers', 'bi-hdd-network-fill'],
            ['admin.sender-ids.index', 'Sender IDs', 'bi-person-badge-fill'],
            ['admin.announcements.index', 'Announcements', 'bi-broadcast'],
        ],
        'Billing' => [
            ['admin.plans.index', 'Plans', 'bi-collection-fill'],
            ['admin.payments.index', 'Payments', 'bi-credit-card-fill'],
        ],
        'System' => [
            ['admin.languages.index', 'Languages', 'bi-translate'],
            ['admin.email-templates.index', 'Email Templates', 'bi-envelope-fill'],
            ['admin.scheduler.index', 'Scheduler', 'bi-clock-history'],
            ['admin.blacklist.index', 'Blacklist', 'bi-shield-fill-x'],
            ['admin.settings.edit', 'Settings', 'bi-gear-fill'],
        ],
    ];
    $nav = $u->isAdmin() ? $adminNav : $customerNav;
@endphp

<div class="app">
    <div class="sidebar-backdrop" id="sb-backdrop" onclick="toggleSidebar()"></div>

    <aside class="sidebar" id="sidebar">
        <a href="{{ route('home') }}" class="brand">
            <span class="brand-mark"><i class="bi bi-chat-dots-fill"></i></span>
            {{ $brand }}
        </a>
        @foreach($nav as $section => $items)
            <div class="nav-section">{{ $section }}</div>
            @foreach($items as [$route, $label, $icon])
                @continue(! Route::has($route))
                <a class="nav-link {{ request()->routeIs($route) ? 'active' : '' }}" href="{{ route($route) }}">
                    <i class="bi {{ $icon }}"></i><span>{{ $label }}</span>
                </a>
            @endforeach
        @endforeach
        <div class="py-3"></div>
    </aside>

    <div class="app-main">
        <header class="topbar">
            <button class="btn btn-sm btn-light d-lg-none" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
            <div class="flex-grow-1"></div>

            <button class="btn btn-sm btn-light" onclick="toggleTheme()" title="Toggle dark mode">
                <i class="bi bi-moon-stars-fill" id="theme-icon"></i>
            </button>

            @unless($u->isAdmin())
                <span class="balance-pill"><i class="bi bi-coin me-1"></i>{{ number_format((float) $u->accountOwner()->balance, 2) }} {{ $u->accountOwner()->currency }}</span>

                @php($unread = $u->unreadAnnouncementCount())
                <a href="{{ route('announcements.index') }}" class="position-relative btn btn-sm btn-light" title="Announcements">
                    <i class="bi bi-bell{{ $unread ? '-fill' : '' }}"></i>
                    @if($unread)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:.6rem">
                            {{ $unread > 9 ? '9+' : $unread }}
                        </span>
                    @endif
                </a>
            @endunless

            @php($langs = \App\Models\Language::active())
            @if($langs->count() > 1)
                <div class="dropdown">
                    <a class="text-secondary dropdown-toggle" data-bs-toggle="dropdown" href="#">
                        {{ optional($langs->firstWhere('code', app()->getLocale()))->flag ?? '🌐' }}
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        @foreach($langs as $l)
                            <li><a class="dropdown-item" href="{{ route('locale.switch', $l->code) }}">{{ $l->flag }} {{ $l->name }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="dropdown">
                <a class="d-flex align-items-center gap-2 dropdown-toggle text-decoration-none text-dark" data-bs-toggle="dropdown" href="#">
                    <span class="avatar">{{ strtoupper(mb_substr($u->name,0,1)) }}</span>
                    <span class="d-none d-md-inline fw-medium">{{ $u->name }}</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('2fa.setup') }}"><i class="bi bi-shield-lock me-2"></i>Security / 2FA</a></li>
                    @if($u->isAdmin())
                        <li><a class="dropdown-item" href="{{ route('admin.settings.edit') }}"><i class="bi bi-gear me-2"></i>Settings</a></li>
                    @endif
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main class="content">
            @if(session()->has('impersonator_id'))
                <div class="alert alert-warning d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-incognito me-2"></i>You are impersonating <strong>{{ $u->name }}</strong>.</span>
                    <a href="{{ route('impersonate.stop') }}" class="btn btn-sm btn-dark">Return to admin</a>
                </div>
            @endif
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>

<div id="cookie-banner" class="position-fixed bottom-0 start-0 end-0 bg-dark text-white p-3 d-none" style="z-index:1080;">
    <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="small"><i class="bi bi-cookie me-2"></i>We use cookies for essential functionality and preferences.</span>
        <span>
            <button class="btn btn-sm btn-outline-light" onclick="cookieConsent('declined')">Decline</button>
            <button class="btn btn-sm btn-light" onclick="cookieConsent('accepted')">Accept</button>
        </span>
    </div>
</div>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('show');
    document.getElementById('sb-backdrop').classList.toggle('show');
}
function applyThemeIcon() {
    var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    var i = document.getElementById('theme-icon');
    if (i) i.className = dark ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
}
function toggleTheme() {
    var cur = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-bs-theme', cur);
    localStorage.setItem('theme', cur);
    applyThemeIcon();
}
applyThemeIcon();
(function () {
    const b = document.getElementById('cookie-banner');
    if (!localStorage.getItem('cookie_consent')) b.classList.remove('d-none');
    window.cookieConsent = function (v) { localStorage.setItem('cookie_consent', v); b.classList.add('d-none'); };
})();

// Shared AI message writer — handles every .ai-generate box on the page.
@if(Route::has('ai.generate'))
document.addEventListener('click', async function (e) {
    const btn = e.target.closest('.ai-btn');
    if (!btn) return;
    const box = btn.closest('.ai-generate');
    const target = document.getElementById(box.getAttribute('data-target'));
    const prompt = box.querySelector('.ai-prompt').value.trim();
    if (!target || !prompt) return;
    const orig = btn.textContent;
    btn.disabled = true; btn.textContent = '…';
    try {
        const res = await fetch("{{ route('ai.generate') }}", {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify({ prompt })
        });
        const data = await res.json();
        if (data.ok) { target.value = data.text; target.dispatchEvent(new Event('input')); }
        else alert(data.error || 'AI failed');
    } catch (err) { alert('AI request failed'); }
    btn.disabled = false; btn.textContent = orig;
});
@endif
</script>
</body>
</html>
