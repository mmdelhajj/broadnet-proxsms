@extends('layouts.app')

@section('content')
<h3 class="fw-bold mb-1">Create your account</h3>
<p class="text-secondary mb-4">Start sending in minutes.</p>

@include('partials.flash')

<form method="POST" action="{{ route('register') }}">
    @csrf
    <div class="mb-3">
        <label for="name" class="form-label">Full name</label>
        <input id="name" type="text" class="form-control @error('name') is-invalid @enderror"
               name="name" value="{{ old('name') }}" required autocomplete="name" autofocus placeholder="Jane Doe">
        @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
    </div>

    <div class="mb-3">
        <label for="email" class="form-label">Email address</label>
        <input id="email" type="email" class="form-control @error('email') is-invalid @enderror"
               name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="you@company.com">
        @error('email')<span class="invalid-feedback">{{ $message }}</span>@enderror
    </div>

    <div class="row">
        <div class="col mb-3">
            <label for="password" class="form-label">Password</label>
            <input id="password" type="password" class="form-control @error('password') is-invalid @enderror"
                   name="password" required autocomplete="new-password" placeholder="••••••••">
            @error('password')<span class="invalid-feedback">{{ $message }}</span>@enderror
        </div>
        <div class="col mb-3">
            <label for="password-confirm" class="form-label">Confirm</label>
            <input id="password-confirm" type="password" class="form-control"
                   name="password_confirmation" required autocomplete="new-password" placeholder="••••••••">
        </div>
    </div>

    <button type="submit" class="btn btn-primary w-100 py-2">Create account <i class="bi bi-arrow-right ms-1"></i></button>

    <p class="text-center text-secondary mt-4 mb-0">
        Already have an account? <a href="{{ route('login') }}" class="fw-medium">Sign in</a>
    </p>
</form>
@endsection
