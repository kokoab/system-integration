@props(['title', 'count' => null, 'backHref' => null, 'backLabel' => null, 'sticky' => false])
{{--
    Page title with an optional count, back link, meta slot (beside the title, for example a join code)
    and actions on the right. Sticky keeps it in view while the page scrolls.
--}}
<div @class(['page-header-sticky' => $sticky])>
    @if ($backHref)
        <a href="{{ $backHref }}" class="back-link"><x-icon name="chevron-left" />{{ $backLabel }}</a>
    @endif
    <div class="page-header">
        <div class="page-header-title">
            <h1 class="page-title">{{ $title }}</h1>
            @if ($count !== null)
                <span class="page-count">{{ is_numeric($count) ? number_format($count) : $count }}</span>
            @endif
            @isset($meta)
                {{ $meta }}
            @endisset
        </div>
        @isset($actions)
            <div class="d-flex flex-wrap gap-2">{{ $actions }}</div>
        @endisset
    </div>
</div>
