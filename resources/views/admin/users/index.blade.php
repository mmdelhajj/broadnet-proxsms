@extends('layouts.portal')
@section('title', 'Customers')

@section('content')
<h3 class="mb-4">Customers</h3>

<form method="GET" class="mb-3 d-flex" style="max-width:360px;">
    <input name="q" value="{{ $search }}" class="form-control me-2" placeholder="Search name / email">
    <button class="btn btn-outline-secondary">Search</button>
</form>

<div class="card">
    <table class="table mb-0 align-middle">
        <thead><tr><th>Name</th><th>Email</th><th>Status</th><th>Balance</th><th></th></tr></thead>
        <tbody>
        @forelse($users as $u)
            <tr>
                <td>{{ $u->name }} @if($u->parent_id)<span class="badge bg-light text-dark">sub</span>@endif</td>
                <td>{{ $u->email }}</td>
                <td><span class="badge bg-{{ $u->status === 'active' ? 'success' : 'danger' }}">{{ $u->status }}</span></td>
                <td>{{ number_format((float)$u->balance, 2) }}</td>
                <td class="text-end">
                    <form method="POST" action="{{ route('admin.users.impersonate', $u) }}" class="d-inline">
                        @csrf<button class="btn btn-sm btn-success">Open panel</button>
                    </form>
                    <a href="{{ route('admin.users.show', $u) }}" class="btn btn-sm btn-outline-primary">Manage</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-3">No customers.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
