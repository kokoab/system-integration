@props(['name', 'large' => false])
@php
    $words = preg_split('/\s+/', trim($name));
    $initials = mb_strtoupper(mb_substr($words[0], 0, 1).(count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
@endphp
<span {{ $attributes->class(['avatar', 'avatar-lg' => $large]) }} aria-hidden="true">{{ $initials }}</span>
