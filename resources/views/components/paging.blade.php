@props(['paginator'])
{{-- "1 to 20 of 121" and the page links, for a table-card footer. --}}
<span>{{ number_format($paginator->firstItem() ?? 0) }} to {{ number_format($paginator->lastItem() ?? 0) }} of {{ number_format($paginator->total()) }}</span>
{{ $paginator->onEachSide(1)->withQueryString()->links() }}
