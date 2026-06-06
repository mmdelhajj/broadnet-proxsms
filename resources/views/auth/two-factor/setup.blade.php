@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="card">
                <div class="card-header">Two-Factor Authentication</div>
                <div class="card-body">
                    @include('partials.flash')

                    @if($user->two_factor_enabled)
                        <p class="text-success">Two-factor authentication is <strong>enabled</strong> on your account.</p>
                        <form method="POST" action="{{ route('2fa.disable') }}">
                            @csrf
                            <button class="btn btn-outline-danger">Disable 2FA</button>
                        </form>
                    @else
                        <p>Scan this QR code with Google Authenticator / Authy, then enter a code to enable 2FA.</p>
                        <div class="text-center mb-3">
                            @if($qr)
                                <img src="{{ $qr }}" alt="2FA QR" style="max-width:220px;">
                            @endif
                            <div class="small text-muted mt-2">Manual key: <code>{{ $secret }}</code></div>
                        </div>
                        <form method="POST" action="{{ route('2fa.enable') }}" class="d-flex" style="max-width:320px;">
                            @csrf
                            <input name="code" class="form-control me-2" placeholder="6-digit code" autocomplete="one-time-code" required>
                            <button class="btn btn-primary">Enable</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
