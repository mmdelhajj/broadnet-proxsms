@extends('layouts.portal')
@section('title', 'Billing')

@section('content')
<h3 class="mb-4">Billing</h3>

<div class="row mb-4">
    <div class="col-md-4">
        <div class="card text-bg-primary"><div class="card-body">
            <small>Current balance</small>
            <div class="h2 mb-0">{{ number_format((float)$balance, 2) }} {{ $currency }}</div>
        </div></div>
    </div>
    <div class="col-md-8">
        <form method="POST" action="{{ route('billing.topup') }}" class="card card-body">
            @csrf
            <label class="form-label">Top up balance (manual / offline)</label>
            <div class="input-group">
                <input type="number" step="0.01" min="1" name="amount" class="form-control" placeholder="Amount" required>
                <button class="btn btn-success">Add credit</button>
            </div>
            <small class="text-muted mt-1">Card/PayPal checkout is wired in the Payments module; this records a manual top-up.</small>
        </form>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">Transfer credits to another account</div>
    <div class="card-body">
        <form method="POST" action="{{ route('billing.transfer') }}" class="row g-2">
            @csrf
            <div class="col-md-5"><input name="email" type="email" class="form-control" placeholder="Recipient email" required></div>
            <div class="col-md-3"><input name="amount" type="number" step="0.01" min="0.01" class="form-control" placeholder="Amount" required></div>
            <div class="col-md-3"><input name="note" class="form-control" placeholder="Note (optional)"></div>
            <div class="col-md-1"><button class="btn btn-outline-primary w-100">Send</button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">Transactions</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>Date</th><th>Type</th><th>Amount</th><th>Balance after</th><th>Description</th></tr></thead>
            <tbody>
            @forelse($transactions as $t)
                <tr>
                    <td class="small">{{ $t->created_at->format('Y-m-d H:i') }}</td>
                    <td>{{ $t->type }}</td>
                    <td class="{{ $t->amount < 0 ? 'text-danger' : 'text-success' }}">{{ number_format((float)$t->amount, 4) }}</td>
                    <td>{{ number_format((float)$t->balance_after, 4) }}</td>
                    <td class="small">{{ $t->description }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-3">No transactions.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $transactions->links() }}</div>
@endsection
