@props(['label', 'name', 'options', 'selected' => null, 'placeholder' => null])
{{-- $options: value => label --}}
@php
    $id = $attributes->get('id', $name);
    $hasError = $errors->has($name);
    $old = old($name, $selected);
    $current = is_array($old) ? '' : (string) $old;
@endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label">{{ $label }}</label>
    <select name="{{ $name }}" id="{{ $id }}"
        @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->except('id')->class(['form-select', 'is-invalid' => $hasError]) }}>
        @if ($placeholder)
            <option value="" disabled @selected($current === '')>{{ $placeholder }}</option>
        @endif
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected($current === (string) $value)>{{ $text }}</option>
        @endforeach
    </select>
    <x-field-error :name="$name" :id="$id" />
</div>
