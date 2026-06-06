@extends('layouts.portal')
@section('title', 'Buy Credits')

@section('content')
<h3 class="mb-4">Buy Credits</h3>

@if($gateways->isEmpty())
    <div class="alert alert-warning">No payment gateways are enabled yet. Use Billing → manual top-up, or ask an admin to enable a gateway.</div>
@else
<form method="POST" action="{{ route('payments.checkout') }}" class="card card-body mb-4" style="max-width:560px;">
    @csrf
    <div class="mb-3">
        <label class="form-label">Amount of credit to buy</label>
        <input type="number" step="0.01" min="1" name="amount" class="form-control" value="{{ old('amount', 10) }}" required>
        <small class="text-muted">Tax is added at checkout based on your region settings.</small>
    </div>
    <div class="mb-3">
        <label class="form-label">Pay with</label>
        <select name="gateway_id" class="form-select" required>
            @foreach($gateways as $g)
                <option value="{{ $g->id }}">{{ $g->name }} ({{ $g->driver }}){{ $g->test_mode ? ' — test' : '' }}</option>
            @endforeach
        </select>
    </div>
    <button class="btn btn-primary">Continue to payment</button>
</form>
@endif

<div class="card">
    <div class="card-header">Recent invoices</div>
    <table class="table mb-0 align-middle">
        <thead><tr><th>Number</th><th>Credit</th><th>Tax</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
        @forelse($invoices as $inv)
            <tr>
                <td>{{ $inv->number }}</td>
                <td>{{ number_format((float)$inv->credit_amount, 2) }}</td>
                <td>{{ number_format((float)$inv->tax, 2) }} ({{ rtrim(rtrim((string)$inv->tax_percent,'0'),'.') }}%)</td>
                <td>{{ number_format((float)$inv->total, 2) }} {{ $inv->currency }}</td>
                <td><span class="badge bg-{{ $inv->status === 'paid' ? 'success' : ($inv->status === 'pending' ? 'warning' : 'secondary') }}">{{ $inv->status }}</span></td>
                <td class="small">{{ $inv->created_at->format('Y-m-d') }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-3">No invoices yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
