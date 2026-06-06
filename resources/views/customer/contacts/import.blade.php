@extends('layouts.portal')
@section('title', 'Import Contacts')

@section('content')
<h3 class="mb-4">Import into “{{ $group->name }}”</h3>

<form method="POST" action="{{ route('contacts.import', $group) }}" enctype="multipart/form-data" class="card card-body" style="max-width:640px;">
    @csrf
    <div class="mb-3">
        <label class="form-label">CSV file</label>
        <input type="file" name="file" class="form-control" accept=".csv,.txt" required>
        <small class="text-muted">Columns: phone, first_name, last_name, email, + any custom fields.</small>
    </div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="has_header" value="1" id="hh" checked>
        <label class="form-check-label" for="hh">First row is a header</label>
    </div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="remove_duplicates" value="1" id="rd" checked>
        <label class="form-check-label" for="rd">Remove duplicates</label>
    </div>
    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="skip_blacklisted" value="1" id="sb" checked>
        <label class="form-check-label" for="sb">Skip blacklisted numbers</label>
    </div>
    <button class="btn btn-primary">Import</button>
</form>
@endsection
