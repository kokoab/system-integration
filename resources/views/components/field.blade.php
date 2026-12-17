@props(['label', 'name', 'type' => 'text', 'value' => null, 'help' => null])
@php
    $id = $attributes->get('id', $name);
    $hasError = $errors->has($name);
    // Never put a password back into the page.
    $current = $type === 'password' ? null : old($name, $value);
    $describedBy = collect([$help ? "{$id}-help" : null, $hasError ? "{$id}-error" : null])->filter()->implode(' ');
@endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label">{{ $label }}</label>
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}" value="{{ $current }}"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($hasError) aria-invalid="true" @endif
        {{ $attributes->except('id')->class(['form-control', 'is-invalid' => $hasError]) }}>
    @if ($help)
        <div class="form-text text-soft" id="{{ $id }}-help">{{ $help }}</div>
    @endif
    <x-field-error :name="$name" :id="$id" />
</div>
