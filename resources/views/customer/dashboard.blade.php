@extends('layouts.portal')
@section('title', 'Dashboard')

@section('content')
<div class="mb-4">
    <div class="page-title">Welcome back, {{ explode(' ', $user->name)[0] }} 👋</div>
    <div class="page-sub">Here's what's happening with your messaging.</div>
</div>

<div class="row g-3 mb-4">
    @foreach([
        ['Sent', $stats['sent'], 'primary', 'bi-send-fill'],
        ['Delivered', $stats['delivered'], 'success', 'bi-check2-circle'],
        ['Failed', $stats['failed'], 'danger', 'bi-x-circle'],
        ['Contacts', $stats['contacts'], 'info', 'bi-people-fill'],
        ['Campaigns', $stats['campaigns'], 'secondary', 'bi-megaphone-fill'],
    ] as [$label, $value, $color, $icon])
        <div class="col-6 col-lg">
            <div class="stat-card stat-{{ $color }}">
                <div class="stat-icon"><i class="bi {{ $icon }}"></i></div>
                <div>
                    <div class="stat-value">{{ number_format($value) }}</div>
                    <div class="stat-label">{{ $label }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Messages — last 7 days</span>
                <a href="{{ route('history.index') }}" class="small">View history</a>
            </div>
            <div class="card-body"><canvas id="weekChart" height="110"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">Quick actions</div>
            <div class="list-group list-group-flush">
                <a href="{{ route('quicksend.create') }}" class="list-group-item list-group-item-action d-flex align-items-center gap-2"><i class="bi bi-send-fill text-primary"></i> Quick Send</a>
                <a href="{{ route('campaigns.create') }}" class="list-group-item list-group-item-action d-flex align-items-center gap-2"><i class="bi bi-megaphone-fill text-primary"></i> New Campaign</a>
                <a href="{{ route('groups.create') }}" class="list-group-item list-group-item-action d-flex align-items-center gap-2"><i class="bi bi-people-fill text-primary"></i> Add Contacts</a>
                <a href="{{ route('payments.create') }}" class="list-group-item list-group-item-action d-flex align-items-center gap-2"><i class="bi bi-credit-card-fill text-primary"></i> Buy Credits</a>
            </div>
        </div>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header">Recent messages</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>To</th><th>Type</th><th>Status</th><th>Segments</th><th>When</th></tr></thead>
            <tbody>
            @forelse($recent as $m)
                <tr>
                    <td class="fw-medium">{{ $m->to }}</td>
                    <td>{{ ucfirst($m->type) }}</td>
                    <td>@include('partials.status', ['status' => $m->status])</td>
                    <td>{{ $m->segments }}</td>
                    <td class="text-secondary small">{{ $m->created_at->diffForHumans() }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-4"><i class="bi bi-inbox fs-3 d-block mb-2 opacity-50"></i>No messages yet. Try Quick Send.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
(function () {
    const ctx = document.getElementById('weekChart');
    if (!ctx || !window.Chart) return;
    const g = ctx.getContext('2d').createLinearGradient(0,0,0,220);
    g.addColorStop(0,'rgba(37,99,235,.25)'); g.addColorStop(1,'rgba(37,99,235,0)');
    new Chart(ctx, {
        type: 'line',
        data: { labels: @json($chart['labels']),
            datasets: [{ label:'Messages', data:@json($chart['values']), borderColor:'#2563eb',
                backgroundColor:g, fill:true, tension:.4, pointRadius:3, pointBackgroundColor:'#2563eb' }] },
        options: { plugins:{legend:{display:false}}, scales:{ y:{beginAtZero:true, grid:{color:'#eef2f7'}}, x:{grid:{display:false}} } }
    });
})();
</script>
@endsection
