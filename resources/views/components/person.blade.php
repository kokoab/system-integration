@props(['name', 'detail' => null])
{{-- Avatar, name and one line of detail such as a student ID. --}}
<div {{ $attributes->class('person') }}>
    <x-avatar :name="$name" />
    <div class="min-w-0">
        <div class="person-name">{{ $name }}</div>
        @if ($detail)
            <div class="person-detail">{{ $detail }}</div>
        @endif
    </div>
</div>
