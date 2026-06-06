<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Install · SendDesk</title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body class="bg-light">
<div class="container py-5" style="max-width:680px;">
    <h2 class="mb-4">SendDesk Installer</h2>
    @include('partials.flash')
    @yield('content')
</div>
</body>
</html>
