@props(['id', 'title', 'icon', 'danger' => false, 'open' => false, 'wide' => false])
{{--
    A Bootstrap dialog. Slots: the body (the actual record or form) and footer (actions).
    Set open when it must reappear, for example after a validation error.
    480 px for a decision, wide (560 px) for a form or a list.
--}}
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-title" aria-hidden="true"
    @if ($open) data-open-on-load @endif>
    <div @class(['modal-dialog modal-dialog-centered', 'modal-wide' => $wide])>
        <div class="modal-content">
            <div class="modal-header">
                <span @class(['icon-tile', 'icon-tile-danger' => $danger])><x-icon :name="$icon" /></span>
                <h2 class="modal-title me-auto" id="{{ $id }}-title">{{ $title }}</h2>
                <button type="button" class="btn btn-outline-secondary btn-icon" data-bs-dismiss="modal" aria-label="Close">
                    <x-icon name="x" />
                </button>
            </div>
            <div class="modal-body">{{ $slot }}</div>
            @isset($footer)
                <div class="modal-footer">{{ $footer }}</div>
            @endisset
        </div>
    </div>
</div>
@if ($open)
    {{-- Without JavaScript the dialog can't open, so show the same content as a card. --}}
    <noscript>
        <div class="card mt-4">
            <div class="modal-header"><h2 class="modal-title">{{ $title }}</h2></div>
            <div class="modal-body">{{ $slot }}</div>
            @isset($footer)
                <div class="modal-footer">{{ $footer }}</div>
            @endisset
        </div>
    </noscript>
@endif
