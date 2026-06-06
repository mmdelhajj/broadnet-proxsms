@extends('layouts.portal')
@section('title', 'Drip Campaigns')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0">Drip Campaigns</h3>
    <a href="{{ route('drips.create') }}" class="btn btn-primary">New drip</a>
</div>

<div class="card">
    <table class="table mb-0 align-middle">
        <thead><tr><th>Name</th><th>Steps</th><th>Enrolled</th><th>Active</th><th></th></tr></thead>
        <tbody>
        @forelse($drips as $d)
            <tr>
                <td>{{ $d->name }}</td>
                <td>{{ $d->steps_count }}</td>
                <td>{{ $d->enrollments_count }}</td>
                <td>{!! $d->is_active ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>' !!}</td>
                <td class="text-end">
                    <form method="POST" action="{{ route('drips.destroy', $d) }}" onsubmit="return confirm('Delete drip?')">
                        @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-3">No drip campaigns.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $drips->links() }}</div>
@endsection
