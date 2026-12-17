@props(['name', 'detail', 'from', 'to'])
{{-- One changed posted grade in the confirmation: person, old grade struck through, new grade large. --}}
<div class="grade-change">
    <x-person :name="$name" :detail="$detail" />
    <div class="grade-change-values">
        <span class="grade-old-value"><span class="visually-hidden">From </span>{{ $from }}</span>
        <x-icon name="arrow-right" />
        <span class="grade-new-value"><span class="visually-hidden">to </span>{{ $to }}</span>
    </div>
</div>
