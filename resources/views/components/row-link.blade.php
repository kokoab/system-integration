@props(['href'])
{{--
    The main text of a list row that opens a page, such as a name or subject title.
    The whole row is clickable (stretched link), and the link's text is its name for screen readers.
    Pair it with <x-row-chevron /> as the last cell.
--}}
<a href="{{ $href }}" {{ $attributes->class('row-link stretched-link') }}>{{ $slot }}</a>
