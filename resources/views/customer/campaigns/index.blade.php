@extends('layouts.portal')
@section('title', 'Campaigns')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0">Campaigns</h3>
    <a href="{{ route('campaigns.create') }}" class="btn btn-primary">New campaign</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Name</th><th>Type</th><th>Status</th><th>Total</th><th>Delivered</th><th>Failed</th><th></th></tr></thead>
            <tbody>
            @forelse($campaigns as $c)
                <tr>
                    <td>{{ $c->name }}</td>
                    <td>{{ $c->type }}</td>
                    <td><span class="badge bg-secondary">{{ $c->status }}</span></td>
                    <td>{{ $c->total }}</td>
                    <td>{{ $c->delivered }}</td>
                    <td>{{ $c->failed }}</td>
                    <td class="text-end"><a href="{{ route('campaigns.show', $c) }}" class="btn btn-sm btn-outline-primary">View</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-3">No campaigns yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $campaigns->links() }}</div>
@endsection
