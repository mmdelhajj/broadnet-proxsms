@extends('layouts.portal')
@section('title', $user->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">{{ $user->name }}</h3>
    <div class="d-flex gap-2">
        <form method="POST" action="{{ route('admin.users.impersonate', $user) }}">
            @csrf<button class="btn btn-success">Open customer panel</button>
        </form>
        <form method="POST" action="{{ route('admin.users.loginLink', $user) }}">
            @csrf<button class="btn btn-outline-secondary">Login link (new window)</button>
        </form>
    </div>
</div>

@if(session('login_link'))
    <div class="alert alert-info">
        <div class="fw-bold mb-1">Customer login link (valid 15 min) — open in an <u>incognito window</u> to stay logged in as admin here:</div>
        <div class="input-group">
            <input class="form-control" value="{{ session('login_link') }}" readonly onclick="this.select()">
            <a href="{{ session('login_link') }}" target="_blank" class="btn btn-primary">Open</a>
        </div>
    </div>
@endif

<div class="row g-3 mb-4">
    @foreach(['Email' => $user->email, 'Status' => $user->status, 'Balance' => number_format((float)$user->balance, 2), 'Campaigns' => $user->campaigns_count, 'Contacts' => $user->contacts_count, 'Messages' => $user->messages_count] as $k => $v)
        <div class="col"><div class="card card-body"><small class="text-muted">{{ $k }}</small><div class="h6 mb-0">{{ $v }}</div></div></div>
    @endforeach
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <div class="card card-body">
            <h6>Account status</h6>
            @if($user->status === 'active')
                <form method="POST" action="{{ route('admin.users.suspend', $user) }}">@csrf<button class="btn btn-danger">Suspend</button></form>
            @else
                <form method="POST" action="{{ route('admin.users.activate', $user) }}">@csrf<button class="btn btn-success">Activate</button></form>
            @endif
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <div class="card card-body">
            <h6>Adjust balance</h6>
            <form method="POST" action="{{ route('admin.users.credit', $user) }}">
                @csrf
                <div class="input-group">
                    <input type="number" step="0.01" name="amount" class="form-control" placeholder="Amount (negative to debit)" required>
                    <button class="btn btn-primary">Apply</button>
                </div>
                <input name="note" class="form-control mt-2" placeholder="Note (optional)">
            </form>
        </div>
    </div>
</div>
@endsection
