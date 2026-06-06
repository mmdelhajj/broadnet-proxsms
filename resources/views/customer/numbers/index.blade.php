@extends('layouts.portal')
@section('title', 'Phone Numbers')

@section('content')
<h3 class="mb-4">Phone Numbers</h3>

<form method="POST" action="{{ route('numbers.store') }}" class="card card-body mb-3" style="max-width:520px;">
    @csrf
    <div class="row g-2">
        <div class="col"><input name="number" class="form-control" placeholder="+15551230000" required></div>
        <div class="col-3"><input name="country" class="form-control" placeholder="US" maxlength="2"></div>
        <div class="col-auto"><button class="btn btn-primary">Add</button></div>
    </div>
    <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="no_expiry" value="1" id="ne" checked><label class="form-check-label" for="ne">No expiry</label></div>
</form>

<div class="card">
    <table class="table mb-0 align-middle">
        <thead><tr><th>Number</th><th>Country</th><th>Status</th><th>Expiry</th><th></th></tr></thead>
        <tbody>
        @forelse($numbers as $n)
            <tr>
                <td>{{ $n->number }}</td><td>{{ $n->country }}</td>
                <td><span class="badge bg-success">{{ $n->status }}</span></td>
                <td>{{ $n->no_expiry ? 'Never' : optional($n->expires_at)->format('Y-m-d') }}</td>
                <td class="text-end">
                    <form method="POST" action="{{ route('numbers.destroy', $n) }}" onsubmit="return confirm('Remove number?')">
                        @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Remove</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-3">No numbers.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $numbers->links() }}</div>
@endsection
