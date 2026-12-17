@props(['name', 'detail' => null, 'phoneDetail' => null])
{{--
    Avatar, name and one line of detail such as a student ID.
    phoneDetail shows only under 768 px, for a value that has its own column on wider screens.
--}}
<div {{ $attributes->class('person') }}>
    <x-avatar :name="$name" />
    <div>
        <div class="person-name">{{ $name }}</div>
        @if ($detail)
            <div class="person-detail">{{ $detail }}</div>
        @endif
        @if ($phoneDetail)
            <div class="person-detail d-md-none">{{ $phoneDetail }}</div>
        @endif
    </div>
</div>
