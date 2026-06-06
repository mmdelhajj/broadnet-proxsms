@extends('layouts.portal')
@section('title', 'Referrals')

@section('content')
<h3 class="mb-4">Referrals &amp; Wallet</h3>

<div class="row mb-4">
    <div class="col-md-6 mb-3">
        <div class="card card-body">
            <small class="text-muted">Your referral link</small>
            <input class="form-control my-2" value="{{ $link }}" readonly onclick="this.select()">
            <small class="text-muted">Code: <strong>{{ $owner->referral_code }}</strong></small>
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <div class="card card-body">
            <small class="text-muted">Wallet balance</small>
            <div class="h3">{{ number_format((float) $owner->wallet_balance, 2) }} {{ $owner->currency }}</div>
            <form method="POST" action="{{ route('referrals.redeem') }}" class="input-group">
                @csrf
                <input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="Amount to redeem">
                <button class="btn btn-success">Redeem to SMS balance</button>
            </form>
            <small class="text-muted mt-1">Total earned: {{ number_format((float) $rewards, 2) }}</small>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Referred customers ({{ $referred->count() }})</div>
    <table class="table mb-0 align-middle">
        <thead><tr><th>Name</th><th>Email</th><th>Joined</th></tr></thead>
        <tbody>
        @forelse($referred as $r)
            <tr><td>{{ $r->name }}</td><td>{{ $r->email }}</td><td class="small">{{ $r->created_at->format('Y-m-d') }}</td></tr>
        @empty
            <tr><td colspan="3" class="text-center text-muted py-3">No referrals yet — share your link!</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
