@extends('layouts.portal')
@section('title', 'Keywords')

@section('content')
<h3 class="mb-4">Keywords (opt-in / opt-out)</h3>
<p class="text-muted">Built-in STOP/START always work. Add custom keywords below.</p>

<form method="POST" action="{{ route('keywords.store') }}" class="card card-body mb-3" style="max-width:640px;">
    @csrf
    <div class="row g-2">
        <div class="col"><input name="keyword" class="form-control" placeholder="JOIN" required></div>
        <div class="col-3">
            <select name="type" class="form-select">
                <option value="optout">Opt-out</option>
                <option value="optin">Opt-in</option>
            </select>
        </div>
        <div class="col">
            <select name="group_id" class="form-select">
                <option value="">Any group</option>
                @foreach($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach
            </select>
        </div>
    </div>
    <input name="response" class="form-control mt-2" placeholder="Auto-reply (optional)">
    <button class="btn btn-primary mt-2">Add keyword</button>
</form>

<div class="card">
    <table class="table mb-0 align-middle">
        <thead><tr><th>Keyword</th><th>Type</th><th>Group</th><th></th></tr></thead>
        <tbody>
        @forelse($keywords as $k)
            <tr>
                <td>{{ $k->keyword }}</td>
                <td><span class="badge bg-{{ $k->type === 'optout' ? 'danger' : 'success' }}">{{ $k->type }}</span></td>
                <td>{{ optional($groups->firstWhere('id', $k->group_id))->name ?? 'Any' }}</td>
                <td class="text-end">
                    <form method="POST" action="{{ route('keywords.destroy', $k) }}" onsubmit="return confirm('Remove?')">
                        @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Remove</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-center text-muted py-3">No keywords.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
