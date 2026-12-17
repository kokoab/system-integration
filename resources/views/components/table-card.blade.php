{{--
    A table inside a card. Slots: head (the <th> cells), the rows, empty (shown when there are
    no rows) and footer (paging). Wide tables scroll inside the card, never the whole page.
--}}
<div {{ $attributes->class('card table-card') }}>
    @if ($slot->hasActualContent() || ! isset($empty))
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr>{{ $head }}</tr></thead>
                <tbody>{{ $slot }}</tbody>
            </table>
        </div>
    @else
        {{ $empty }}
    @endif
    @isset($footer)
        <div class="table-footer">{{ $footer }}</div>
    @endisset
</div>
