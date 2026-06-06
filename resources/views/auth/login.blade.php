@extends('layouts.app')

@section('content')
<h3 class="fw-bold mb-1">Welcome back</h3>
<p class="text-secondary mb-4">Sign in to your account to continue.</p>

@include('partials.flash')

<form method="POST" action="{{ route('login') }}">
    @csrf
    <div class="mb-3">
        <label for="email" class="form-label">Email address</label>
        <input id="email" type="email" class="form-control @error('email') is-invalid @enderror"
               name="email" value="{{ old('email') }}" required autocomplete="email" autofocus placeholder="you@company.com">
        @error('email')<span class="invalid-feedback">{{ $message }}</span>@enderror
    </div>

    <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input id="password" type="password" class="form-control @error('password') is-invalid @enderror"
               name="password" required autocomplete="current-password" placeholder="••••••••">
        @error('password')<span class="invalid-feedback">{{ $message }}</span>@enderror
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
            <label class="form-check-label" for="remember">Remember me</label>
        </div>
        @if (Route::has('password.request'))
            <a class="small" href="{{ route('password.request') }}">Forgot password?</a>
        @endif
    </div>

    <button type="submit" class="btn btn-primary w-100 py-2">Sign in <i class="bi bi-arrow-right ms-1"></i></button>

    @if (Route::has('register'))
        <p class="text-center text-secondary mt-4 mb-0">
            Don't have an account? <a href="{{ route('register') }}" class="fw-medium">Create one</a>
        </p>
    @endif
</form>
@endsection
