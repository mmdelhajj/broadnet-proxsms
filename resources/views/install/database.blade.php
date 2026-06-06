@extends('install.layout')

@section('content')
<form method="POST" action="{{ route('install.database') }}" class="card card-body">
    @csrf
    <h5>Step 2 — Database</h5>
    <div class="row g-2">
        <div class="col-8 mb-2"><label class="form-label">Host</label><input name="db_host" class="form-control" value="{{ old('db_host', '127.0.0.1') }}" required></div>
        <div class="col-4 mb-2"><label class="form-label">Port</label><input name="db_port" class="form-control" value="{{ old('db_port', '3306') }}" required></div>
    </div>
    <div class="mb-2"><label class="form-label">Database</label><input name="db_database" class="form-control" value="{{ old('db_database') }}" required></div>
    <div class="mb-2"><label class="form-label">Username</label><input name="db_username" class="form-control" value="{{ old('db_username') }}" required></div>
    <div class="mb-3"><label class="form-label">Password</label><input type="password" name="db_password" class="form-control"></div>
    <button class="btn btn-primary">Test &amp; run migrations</button>
</form>
@endsection
