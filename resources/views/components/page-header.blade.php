@props(['title', 'count' => null, 'backHref' => null, 'backLabel' => null])
{{-- Page title with an optional count, back link and actions on the right. --}}
<div>
    @if ($backHref)
        <a href="{{ $backHref }}" class="back-link"><x-icon name="chevron-left" />{{ $backLabel }}</a>
    @endif
    <div class="page-header">
        <div class="page-header-title">
            <h1 class="page-title">{{ $title }}</h1>
            @if ($count !== null)
                <span class="page-count">{{ is_numeric($count) ? number_format($count) : $count }}</span>
            @endif
        </div>
        @isset($actions)
            <div class="d-flex flex-wrap gap-2">{{ $actions }}</div>
        @endisset
    </div>
</div>
