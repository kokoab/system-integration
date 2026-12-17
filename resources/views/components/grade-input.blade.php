@props(['name', 'original', 'label'])
{{--
    One grade in the class list, edited in place. $original is the saved grade or null.
    The field looks like text until it is focused, so nothing moves when editing starts.
    After a validation error the typed value comes back, marked as edited, with the reason below.
--}}
@php
    // "grades[7]" in the form is "grades.7" for old input and errors.
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $value = old($key, $original);
    $edited = (string) $value !== (string) $original;
    $error = $errors->first($key);
    $id = 'grade-'.md5($name);
@endphp
<div @class(['grade-cell', 'is-edited' => $edited, 'is-invalid' => $error]) data-original="{{ $original }}">
    <input type="text" inputmode="decimal" name="{{ $name }}" id="{{ $id }}" value="{{ $value }}"
        aria-label="{{ $label }}" autocomplete="off"
        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->class('grade-input') }}>
    @if ($original !== null)
        <span class="grade-old" aria-hidden="true">{{ $original }}</span>
    @endif
    @if ($error)
        <div class="grade-error" id="{{ $id }}-error">{{ $error }}</div>
    @endif
</div>
