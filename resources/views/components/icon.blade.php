@props(['name'])
{{-- Lucide icon from the local sprite. Decorative: the text beside it carries the meaning. --}}
<svg {{ $attributes->class('icon') }} aria-hidden="true" focusable="false"><use href="{{ asset('vendor/lucide/sprite.svg') }}#{{ $name }}"></use></svg>
