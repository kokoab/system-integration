{{-- Laravel paging links in Talaan's style. Set as the default in AppServiceProvider. --}}
@if ($paginator->hasPages())
    <nav aria-label="Pages">
        <ul class="pagination">
            <li class="page-item {{ $paginator->onFirstPage() ? 'disabled' : '' }}">
                <a class="page-link" href="{{ $paginator->previousPageUrl() ?? '#' }}" aria-label="Previous page" @if ($paginator->onFirstPage()) aria-disabled="true" tabindex="-1" @endif><x-icon name="chevron-left" /></a>
            </li>
            {{-- Small screens show "Page 2 of 7" between the arrows instead of every number. --}}
            <li class="page-item disabled d-sm-none"><span class="page-link px-3">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span></li>
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="page-item disabled d-none d-sm-block"><span class="page-link">{{ $element }}</span></li>
                @else
                    @foreach ($element as $page => $url)
                        <li class="page-item d-none d-sm-block {{ $page == $paginator->currentPage() ? 'active' : '' }}">
                            <a class="page-link" href="{{ $url }}" @if ($page == $paginator->currentPage()) aria-current="page" @endif>{{ $page }}</a>
                        </li>
                    @endforeach
                @endif
            @endforeach
            <li class="page-item {{ $paginator->hasMorePages() ? '' : 'disabled' }}">
                <a class="page-link" href="{{ $paginator->nextPageUrl() ?? '#' }}" aria-label="Next page" @unless ($paginator->hasMorePages()) aria-disabled="true" tabindex="-1" @endunless><x-icon name="chevron-right" /></a>
            </li>
        </ul>
    </nav>
@endif
