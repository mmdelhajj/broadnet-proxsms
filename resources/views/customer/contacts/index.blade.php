@extends('layouts.portal')
@section('title', $group->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">{{ $group->name }} — Contacts</h3>
    <div>
        <a href="{{ route('contacts.import.form', $group) }}" class="btn btn-outline-primary">Import CSV</a>
        <a href="{{ route('contacts.export', $group) }}" class="btn btn-outline-secondary">Export CSV</a>
    </div>
</div>

<form method="GET" class="mb-3 d-flex" style="max-width:360px;">
    <input name="q" value="{{ $search }}" class="form-control me-2" placeholder="Search name / phone / email">
    <button class="btn btn-outline-secondary">Search</button>
</form>

<form method="POST" action="{{ route('contacts.store', $group) }}" class="card card-body mb-3">
    @csrf
    <div class="row g-2">
        <div class="col"><input name="phone" class="form-control" placeholder="Phone *" required></div>
        <div class="col"><input name="first_name" class="form-control" placeholder="First name"></div>
        <div class="col"><input name="last_name" class="form-control" placeholder="Last name"></div>
        <div class="col"><input name="email" type="email" class="form-control" placeholder="Email"></div>
        <div class="col-auto"><button class="btn btn-primary">Add</button></div>
    </div>
</form>

<details class="mb-3">
    <summary class="btn btn-outline-secondary btn-sm">Paste contacts</summary>
    <form method="POST" action="{{ route('contacts.paste', $group) }}" class="card card-body mt-2">
        @csrf
        <label class="form-label">One per line: <code>phone,first_name,last_name,email</code></label>
        <textarea name="rows" rows="4" class="form-control mb-2" placeholder="+15551230001,Ann,Lee,ann@x.com"></textarea>
        <button class="btn btn-primary btn-sm">Import pasted</button>
    </form>
</details>

<form method="POST" action="{{ route('contacts.bulkDestroy', $group) }}" id="bulk-form"
      onsubmit="return confirm('Delete selected contacts?')">
    @csrf
    <div class="d-flex justify-content-end mb-2 gap-2">
        <button class="btn btn-sm btn-outline-danger" type="submit">Delete selected</button>
        <button class="btn btn-sm btn-danger" type="submit" name="all" value="1"
                onclick="return confirm('Delete ALL contacts in this group?')">Delete all</button>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm mb-0 align-middle">
                <thead><tr><th><input type="checkbox" onclick="document.querySelectorAll('.cb').forEach(c=>c.checked=this.checked)"></th><th>Phone</th><th>Name</th><th>Email</th><th>Subscribed</th><th></th></tr></thead>
                <tbody>
                @forelse($contacts as $c)
                    <tr>
                        <td><input class="cb" type="checkbox" name="ids[]" value="{{ $c->id }}"></td>
                        <td>{{ $c->phone }}</td>
                        <td>{{ $c->first_name }} {{ $c->last_name }}</td>
                        <td>{{ $c->email }}</td>
                        <td>{!! $c->subscribed ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>' !!}</td>
                        <td class="text-end small text-muted">select →</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">No contacts.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</form>
<div class="mt-3">{{ $contacts->links() }}</div>
@endsection
