@props(['muted' => false, 'icon' => null])
<span {{ $attributes->class(['tag', 'tag-muted' => $muted]) }}>@if ($icon)<x-icon :name="$icon" />@endif{{ $slot }}</span>
