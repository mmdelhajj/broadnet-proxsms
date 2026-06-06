<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Maintenance · {{ \App\Models\Setting::get('app_name', config('app.name')) }}</title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body class="bg-light">
<div class="container py-5 text-center">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <h1 class="display-6">We’ll be right back</h1>
            <p class="lead text-muted">{{ \App\Models\Setting::get('app_name', config('app.name')) }} is undergoing scheduled maintenance.</p>
        </div>
    </div>
</div>
</body>
</html>
