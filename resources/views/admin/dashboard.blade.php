@extends('layouts.portal')
@section('title', 'Admin')

@section('content')
<div class="mb-4">
    <div class="page-title">Admin Dashboard</div>
    <div class="page-sub">Platform overview &amp; activity.</div>
</div>

<div class="row g-3 mb-4">
    @foreach([
        ['Customers', number_format($stats['customers']), 'primary', 'bi-people-fill'],
        ['Messages', number_format($stats['messages']), 'info', 'bi-chat-left-text-fill'],
        ['Delivered', number_format($stats['delivered']), 'success', 'bi-check2-circle'],
        ['Campaigns', number_format($stats['campaigns']), 'secondary', 'bi-megaphone-fill'],
        ['Gateways', number_format($stats['gateways']), 'dark', 'bi-hdd-network-fill'],
        ['Revenue', number_format($stats['revenue'], 2), 'success', 'bi-cash-stack'],
    ] as [$label, $value, $color, $icon])
        <div class="col-6 col-lg">
            <div class="stat-card stat-{{ $color }}">
                <div class="stat-icon"><i class="bi {{ $icon }}"></i></div>
                <div>
                    <div class="stat-value">{{ $value }}</div>
                    <div class="stat-label">{{ $label }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Recent customers</span>
        <a href="{{ route('admin.users.index') }}" class="small">All customers</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Name</th><th>Email</th><th>Status</th><th>Balance</th><th></th></tr></thead>
            <tbody>
            @foreach($recentCustomers as $c)
                <tr>
                    <td class="fw-medium">{{ $c->name }}</td>
                    <td class="text-secondary">{{ $c->email }}</td>
                    <td>@include('partials.status', ['status' => $c->status])</td>
                    <td>{{ number_format((float)$c->balance, 2) }}</td>
                    <td class="text-end">
                        <form method="POST" action="{{ route('admin.users.impersonate', $c) }}" class="d-inline">
                            @csrf<button class="btn btn-sm btn-success"><i class="bi bi-box-arrow-in-right me-1"></i>Open panel</button>
                        </form>
                        <a href="{{ route('admin.users.show', $c) }}" class="btn btn-sm btn-outline-secondary">Manage</a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
