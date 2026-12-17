@props(['label', 'placeholder' => null, 'name' => 'search'])
{{-- A GET search form for the current page. The label stays visible. --}}
<form method="GET" action="{{ url()->current() }}" role="search" {{ $attributes->class('mb-3') }}>
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    <div class="search-field">
        <x-icon name="search" />
        <input type="search" name="{{ $name }}" id="{{ $name }}" value="{{ request($name) }}"
            placeholder="{{ $placeholder }}" class="form-control">
    </div>
    <button type="submit" class="visually-hidden">Search</button>
</form>
