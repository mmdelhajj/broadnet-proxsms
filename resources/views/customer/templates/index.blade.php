@extends('layouts.portal')
@section('title', 'Templates')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0">SMS Templates</h3>
    <a href="{{ route('templates.create') }}" class="btn btn-primary">New template</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Name</th><th>Body</th><th>Scope</th><th></th></tr></thead>
            <tbody>
            @forelse($templates as $t)
                <tr>
                    <td>{{ $t->name }}</td>
                    <td class="small text-truncate" style="max-width:360px">{{ $t->body }}</td>
                    <td>{!! $t->user_id ? '<span class="badge bg-info">Mine</span>' : '<span class="badge bg-secondary">Global</span>' !!}</td>
                    <td class="text-end">
                        @if($t->user_id)
                            <a href="{{ route('templates.edit', $t) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <form method="POST" action="{{ route('templates.destroy', $t) }}" class="d-inline" onsubmit="return confirm('Delete template?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-3">No templates.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $templates->links() }}</div>
@endsection
