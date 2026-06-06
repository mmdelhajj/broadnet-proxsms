@extends('layouts.portal')
@section('title', 'Contact Groups')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0">Contact Groups</h3>
    <a href="{{ route('groups.create') }}" class="btn btn-primary">New group</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Name</th><th>Contacts</th><th>Opt-in / Opt-out</th><th></th></tr></thead>
            <tbody>
            @forelse($groups as $g)
                <tr>
                    <td>{{ $g->name }}</td>
                    <td>{{ $g->contacts_count }}</td>
                    <td class="small text-muted">{{ $g->optin_keyword }} / {{ $g->optout_keyword }}</td>
                    <td class="text-end">
                        <a href="{{ route('contacts.index', $g) }}" class="btn btn-sm btn-outline-primary">Contacts</a>
                        <a href="{{ route('groups.edit', $g) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                        <form method="POST" action="{{ route('groups.destroy', $g) }}" class="d-inline" onsubmit="return confirm('Delete group and its contacts?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-3">No groups yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $groups->links() }}</div>
@endsection
