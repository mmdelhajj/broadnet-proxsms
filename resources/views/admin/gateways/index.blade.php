@extends('layouts.portal')
@section('title', 'Sending Servers')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0">Sending Servers (SMS Gateways)</h3>
    <a href="{{ route('admin.gateways.create') }}" class="btn btn-primary">Add gateway</a>
</div>

<div class="card">
    <table class="table mb-0 align-middle">
        <thead><tr><th>Name</th><th>Driver</th><th>Types</th><th>Countries</th><th>Priority</th><th>Active</th><th></th></tr></thead>
        <tbody>
        @forelse($gateways as $g)
            <tr>
                <td>{{ $g->name }}</td>
                <td>{{ $drivers[$g->driver] ?? $g->driver }}</td>
                <td class="small">{{ implode(', ', $g->sms_types ?: ['any']) }}</td>
                <td class="small">{{ implode(', ', $g->countries ?: ['any']) }}</td>
                <td>{{ $g->priority }}</td>
                <td>{!! $g->is_active ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>' !!}</td>
                <td class="text-end">
                    <a href="{{ route('admin.gateways.edit', $g) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                    <form method="POST" action="{{ route('admin.gateways.destroy', $g) }}" class="d-inline" onsubmit="return confirm('Delete gateway?')">
                        @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-3">No gateways.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $gateways->links() }}</div>
@endsection
