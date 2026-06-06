@extends('install.layout')

@section('content')
<form method="POST" action="{{ route('install.admin') }}" class="card card-body">
    @csrf
    <h5>Step 3 — Create admin</h5>
    <div class="mb-2"><label class="form-label">Name</label><input name="name" class="form-control" value="{{ old('name') }}" required></div>
    <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="{{ old('email') }}" required></div>
    <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" minlength="8" required></div>
    <button class="btn btn-primary">Finish installation</button>
</form>
@endsection
