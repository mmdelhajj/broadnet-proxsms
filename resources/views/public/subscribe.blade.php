<!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Subscribe — {{ $group->name }}</title>
@vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head><body class="bg-light">
<div class="container py-4" style="max-width:420px;">
    <div class="card card-body">
        <h5 class="mb-3">Subscribe to {{ $group->name }}</h5>
        @include('partials.flash')
        <form method="POST" action="{{ route('public.subscribe', $token) }}">
            @csrf
            <input name="first_name" class="form-control mb-2" placeholder="First name">
            <input name="phone" class="form-control mb-2" placeholder="Phone *" required>
            <input name="email" type="email" class="form-control mb-3" placeholder="Email">
            <button class="btn btn-primary w-100">Subscribe</button>
        </form>
    </div>
</div>
</body></html>
