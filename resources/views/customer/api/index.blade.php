@extends('layouts.portal')
@section('title', 'API Tokens')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0">Developer API</h3>
    <a href="{{ route('api-docs') }}" class="btn btn-outline-secondary">API docs</a>
</div>

@if(session('new_token'))
    <div class="alert alert-success">
        <strong>Your new token (copy now):</strong>
        <code class="d-block mt-2" style="word-break:break-all">{{ session('new_token') }}</code>
    </div>
@endif

<form method="POST" action="{{ route('api-tokens.store') }}" class="card card-body mb-3" style="max-width:480px;">
    @csrf
    <label class="form-label">Create a token</label>
    <div class="input-group">
        <input name="name" class="form-control" placeholder="Token name (e.g. server)" required>
        <button class="btn btn-primary">Generate</button>
    </div>
</form>

<div class="card">
    <table class="table mb-0 align-middle">
        <thead><tr><th>Name</th><th>Last used</th><th>Created</th><th></th></tr></thead>
        <tbody>
        @forelse($tokens as $t)
            <tr>
                <td>{{ $t->name }}</td>
                <td class="small">{{ optional($t->last_used_at)->diffForHumans() ?? 'never' }}</td>
                <td class="small">{{ $t->created_at->format('Y-m-d') }}</td>
                <td class="text-end">
                    <form method="POST" action="{{ route('api-tokens.destroy', $t->id) }}" onsubmit="return confirm('Revoke token?')">
                        @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Revoke</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-center text-muted py-3">No tokens yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
