@props(['title'])
{{-- The HTML page around every layout: head, fonts, styles and scripts. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/talaan.css') }}">
</head>
<body {{ $attributes }}>
    {{ $slot }}
    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/talaan.js') }}"></script>
    {{-- A page that needs its own script pushes it here, for example the class list. --}}
    @stack('scripts')
</body>
</html>
