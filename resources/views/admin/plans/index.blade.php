@extends('layouts.portal')
@section('title', 'Plans')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0">Price Plans</h3>
    <a href="{{ route('admin.plans.create') }}" class="btn btn-primary">New plan</a>
</div>

<div class="card">
    <table class="table mb-0 align-middle">
        <thead><tr><th>Name</th><th>Price</th><th>Credits</th><th>Speed</th><th>Types</th><th>Active</th><th></th></tr></thead>
        <tbody>
        @forelse($plans as $p)
            <tr>
                <td>{{ $p->name }} @if($p->is_popular)<span class="badge bg-warning text-dark">Popular</span>@endif</td>
                <td>{{ number_format((float)$p->price, 2) }}</td>
                <td>{{ number_format((float)$p->included_credits, 2) }}</td>
                <td>{{ $p->speed_limit }}/min</td>
                <td class="small">{{ implode(', ', $p->allowed_sms_types ?: ['plain']) }}</td>
                <td>{!! $p->is_active ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>' !!}</td>
                <td class="text-end">
                    <a href="{{ route('admin.plans.edit', $p) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                    <form method="POST" action="{{ route('admin.plans.destroy', $p) }}" class="d-inline" onsubmit="return confirm('Delete plan?')">
                        @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-3">No plans.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $plans->links() }}</div>
@endsection
