@extends('layouts.portal')
@section('title', 'Automations')

@section('content')
<h3 class="mb-4">Automations</h3>
<p class="text-muted">Birthday/event messages sent automatically based on a contact date field (runs daily).</p>

<form method="POST" action="{{ route('automations.store') }}" class="card card-body mb-3" style="max-width:680px;">
    @csrf
    <div class="row g-2 mb-2">
        <div class="col"><input name="name" class="form-control" placeholder="Birthday greeting" required></div>
        <div class="col">
            <select name="group_id" class="form-select" required>
                <option value="">Select group…</option>
                @foreach($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach
            </select>
        </div>
        <div class="col"><input name="date_field" class="form-control" value="birthday" placeholder="date field"></div>
    </div>
    <textarea name="body" rows="2" class="form-control mb-2" placeholder="Happy birthday {first_name}!" required></textarea>
    <input name="sender_id" class="form-control mb-2" placeholder="Sender ID (optional)">
    <button class="btn btn-primary">Create automation</button>
</form>

<div class="card">
    <table class="table mb-0 align-middle">
        <thead><tr><th>Name</th><th>Trigger</th><th>Field</th><th>Active</th><th>Last run</th><th></th></tr></thead>
        <tbody>
        @forelse($automations as $a)
            <tr>
                <td>{{ $a->name }}</td><td>{{ $a->trigger }}</td><td>{{ $a->date_field }}</td>
                <td>{!! $a->is_active ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>' !!}</td>
                <td class="small">{{ optional($a->last_run_on)->format('Y-m-d') ?? '—' }}</td>
                <td class="text-end">
                    <form method="POST" action="{{ route('automations.destroy', $a) }}" onsubmit="return confirm('Remove?')">
                        @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Remove</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-3">No automations.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
