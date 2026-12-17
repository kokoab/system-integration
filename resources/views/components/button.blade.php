@props(['variant' => 'primary', 'href' => null, 'icon' => null, 'type' => 'submit'])
@php
    $classes = match ($variant) {
        'primary' => 'btn btn-primary',
        'secondary' => 'btn btn-outline-secondary',
        'danger' => 'btn btn-danger',
        'link' => 'btn btn-link',
    };
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>@if ($icon)<x-icon :name="$icon" />@endif{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>@if ($icon)<x-icon :name="$icon" />@endif{{ $slot }}</button>
@endif
