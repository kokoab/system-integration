@props(['label', 'name', 'type' => 'text', 'value' => null, 'help' => null])
@php
    $id = $attributes->get('id', $name);
    $hasError = $errors->has($name);
    // Never put a password back into the page.
    // Never put a password back into the page, and ignore a crafted array (name[]=x).
    $old = $type === 'password' ? null : old($name, $value);
    $current = is_array($old) ? null : $old;
    $describedBy = collect([$help ? "{$id}-help" : null, $hasError ? "{$id}-error" : null])->filter()->implode(' ');
@endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label">{{ $label }}</label>
    @if ($type === 'password')<div class="password-field">@endif
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}" value="{{ $current }}"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($hasError) aria-invalid="true" @endif
        {{ $attributes->except('id')->class(['form-control', 'is-invalid' => $hasError]) }}>
    @if ($type === 'password')
        <button type="button" class="btn btn-icon password-toggle" data-password-toggle="{{ $id }}" aria-label="Show password" aria-pressed="false" hidden>
            <x-icon name="eye" />
        </button>
        </div>
    @endif
    @if ($help)
        <div class="form-text text-soft" id="{{ $id }}-help">{{ $help }}</div>
    @endif
    <x-field-error :name="$name" :id="$id" />
</div>
