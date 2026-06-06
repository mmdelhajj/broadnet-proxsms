@extends('layouts.portal')
@section('title', 'Email Templates')

@section('content')
<h3 class="mb-4">Email Templates</h3>

<div class="card">
    <table class="table mb-0 align-middle">
        <thead><tr><th>Name</th><th>Key</th><th>Subject</th><th>Enabled</th><th></th></tr></thead>
        <tbody>
        @forelse($templates as $t)
            <tr>
                <td>{{ $t->name }}</td>
                <td><code>{{ $t->key }}</code></td>
                <td class="small">{{ $t->subject }}</td>
                <td>{!! $t->enabled ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>' !!}</td>
                <td class="text-end"><a href="{{ route('admin.email-templates.edit', $t) }}" class="btn btn-sm btn-outline-secondary">Edit</a></td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-3">No templates.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
