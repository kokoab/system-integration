@props(['name', 'size' => 'md'])
{{-- md 40 px in rows, lg 56 px in dialogs, xl 64 px in a person's own card. --}}
@php
    $words = preg_split('/\s+/', trim($name));
    $initials = mb_strtoupper(mb_substr($words[0], 0, 1).(count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
@endphp
<span {{ $attributes->class(['avatar', 'avatar-lg' => $size === 'lg', 'avatar-xl' => $size === 'xl']) }} aria-hidden="true">{{ $initials }}</span>
