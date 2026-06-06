<!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Unsubscribe — {{ $group->name }}</title>
@vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head><body class="bg-light">
<div class="container py-4" style="max-width:420px;">
    <div class="card card-body">
        <h5 class="mb-3">Unsubscribe from {{ $group->name }}</h5>
        @include('partials.flash')
        <form method="POST" action="{{ route('public.unsubscribe', $token) }}">
            @csrf
            <input name="phone" class="form-control mb-3" placeholder="Phone *" required>
            <button class="btn btn-danger w-100">Unsubscribe</button>
        </form>
    </div>
</div>
</body></html>
