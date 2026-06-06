@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card">
                <div class="card-header">Two-Factor Verification</div>
                <div class="card-body">
                    @include('partials.flash')
                    <p>Enter the 6-digit code from your authenticator app.</p>
                    <form method="POST" action="{{ route('2fa.verify') }}">
                        @csrf
                        <input name="code" class="form-control mb-3" placeholder="123456" autocomplete="one-time-code" autofocus required>
                        <button class="btn btn-primary w-100">Verify</button>
                    </form>
                    <form method="POST" action="{{ route('logout') }}" class="mt-2">
                        @csrf<button class="btn btn-link">Log out</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
