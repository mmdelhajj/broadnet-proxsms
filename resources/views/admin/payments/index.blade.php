@extends('layouts.portal')
@section('title', 'Payment Gateways')

@section('content')
<h3 class="mb-4">Payment Gateways</h3>

<div class="row">
    <div class="col-md-5 mb-4">
        <form method="POST" action="{{ route('admin.payments.store') }}" class="card card-body">
            @csrf
            <h6>Add / configure gateway</h6>
            <div class="mb-2"><input name="name" class="form-control" placeholder="Display name" required></div>
            <div class="mb-2">
                <select name="driver" class="form-select">
                    @foreach($drivers as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                </select>
            </div>
            <div class="mb-2">
                <textarea name="settings_json" rows="4" class="form-control font-monospace"
                    placeholder='{"secret_key":"sk_test_..."}'></textarea>
                <small class="text-muted">Stored encrypted. Keys per driver: stripe→secret_key; paypal→client_id,secret; razorpay→key_id,key_secret; flutterwave→secret_key; manual→instructions.</small>
            </div>
            <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="pa" checked><label class="form-check-label" for="pa">Active</label></div>
            <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="test_mode" value="1" id="pt" checked><label class="form-check-label" for="pt">Test mode</label></div>
            <button class="btn btn-primary">Save gateway</button>
        </form>
    </div>

    <div class="col-md-7 mb-4">
        <div class="card">
            <div class="card-header">Configured gateways</div>
            <table class="table mb-0 align-middle">
                <thead><tr><th>Name</th><th>Driver</th><th>Active</th><th>Mode</th><th></th></tr></thead>
                <tbody>
                @forelse($gateways as $g)
                    <tr>
                        <td>{{ $g->name }}</td>
                        <td>{{ $g->driver }}</td>
                        <td>{!! $g->is_active ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>' !!}</td>
                        <td>{{ $g->test_mode ? 'test' : 'live' }}</td>
                        <td class="text-end">
                            <form method="POST" action="{{ route('admin.payments.destroy', $g) }}" onsubmit="return confirm('Delete gateway?')">
                                @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">None yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Pending invoices (confirm offline payments)</div>
    <table class="table mb-0 align-middle">
        <thead><tr><th>Number</th><th>Customer</th><th>Credit</th><th>Total</th><th>Gateway</th><th></th></tr></thead>
        <tbody>
        @forelse($pendingInvoices as $inv)
            <tr>
                <td>{{ $inv->number }}</td>
                <td>{{ $inv->user->name ?? '—' }}</td>
                <td>{{ number_format((float)$inv->credit_amount, 2) }}</td>
                <td>{{ number_format((float)$inv->total, 2) }} {{ $inv->currency }}</td>
                <td>{{ $inv->gateway }}</td>
                <td class="text-end">
                    <form method="POST" action="{{ route('admin.invoices.markPaid', $inv) }}">
                        @csrf<button class="btn btn-sm btn-success">Mark paid &amp; credit</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-3">No pending invoices.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
