@extends('layouts.portal')
@section('title', 'Blacklist')

@section('content')
<h3 class="mb-4">Global Blacklist</h3>

<form method="POST" action="{{ route('admin.blacklist.store') }}" class="card card-body mb-3" style="max-width:640px;">
    @csrf
    <label class="form-label">Add numbers</label>
    <textarea name="phones" rows="2" class="form-control mb-2" placeholder="+15551230001, ..." required></textarea>
    <input name="reason" class="form-control mb-2" placeholder="Reason (optional)">
    <button class="btn btn-danger">Add to blacklist</button>
</form>

<form method="GET" class="mb-3 d-flex" style="max-width:360px;">
    <input name="q" value="{{ $search }}" class="form-control me-2" placeholder="Search phone">
    <button class="btn btn-outline-secondary">Search</button>
</form>

<div class="card">
    <table class="table mb-0 align-middle">
        <thead><tr><th>Phone</th><th>Scope</th><th>Reason</th><th>Added</th><th></th></tr></thead>
        <tbody>
        @forelse($entries as $e)
            <tr>
                <td>{{ $e->phone }}</td>
                <td>{!! $e->user_id ? '<span class="badge bg-info">Customer</span>' : '<span class="badge bg-dark">Global</span>' !!}</td>
                <td class="small">{{ $e->reason }}</td>
                <td class="small">{{ $e->created_at->format('Y-m-d') }}</td>
                <td class="text-end">
                    <form method="POST" action="{{ route('admin.blacklist.destroy', $e) }}" onsubmit="return confirm('Remove?')">
                        @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Remove</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-3">Blacklist is empty.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $entries->links() }}</div>
@endsection
