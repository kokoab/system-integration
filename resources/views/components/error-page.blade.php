@props(['title', 'icon' => 'circle-alert', 'actionHref' => null, 'actionLabel' => null])
{{-- Every error page uses this. No user or database access, so it works when MySQL is down. --}}
<x-layouts.guest :title="$title">
    <div class="empty-state p-0">
        <span class="icon-tile"><x-icon :name="$icon" /></span>
        <h1 class="section-title">{{ $title }}</h1>
        @if ($actionHref)
            <x-button :href="$actionHref">{{ $actionLabel }}</x-button>
        @endif
    </div>
</x-layouts.guest>
