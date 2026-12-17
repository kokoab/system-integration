@props(['icon', 'title'])
{{-- Shown inside the card that would hold the content. The slot holds the next action. --}}
<div {{ $attributes->class('empty-state') }}>
    <span class="icon-tile"><x-icon :name="$icon" /></span>
    <p class="section-title">{{ $title }}</p>
    {{ $slot }}
</div>
