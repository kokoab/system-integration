@props(['value'])
@if ($value === null)
    <span class="text-soft">Not yet</span>
@else
    <span class="grade-posted">{{ number_format((float) $value, 2) }}</span>
@endif
