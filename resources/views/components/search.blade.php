@props(['label', 'placeholder' => null, 'name' => 'search'])
{{-- A GET search form for the current page. The label stays visible. --}}
@php
    // A crafted URL such as ?search[]=x must not break the page.
    $term = request($name);
@endphp
<form method="GET" action="{{ url()->current() }}" role="search" {{ $attributes->class('search-form mb-3') }}>
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    <div class="search-field">
        <x-icon name="search" />
        <input type="search" name="{{ $name }}" id="{{ $name }}" value="{{ is_string($term) ? $term : '' }}"
            placeholder="{{ $placeholder }}" class="form-control">
    </div>
    <button type="submit" class="visually-hidden">Search</button>
</form>
