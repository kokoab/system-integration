@props(['blue' => false])
{{-- The Talaan logo and name. White on the blue sidebar and top bar, blue on the sign-in card. --}}
<a href="{{ url('/') }}" {{ $attributes->class(['brand', 'brand-blue' => $blue]) }}>
    <img src="{{ asset($blue ? 'images/logo-blue.svg' : 'images/logo.svg') }}" alt="" width="28" height="28">Talaan
</a>
