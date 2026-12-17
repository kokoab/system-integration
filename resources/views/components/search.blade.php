@props(['label', 'placeholder' => null, 'name' => 'search', 'filter' => false])
{{--
    The search box above a list. Two modes:
    - default: a GET form that reloads the page with ?search=..., for paged lists;
    - filter: hides rows on the page as you type, without reloading, so typed but unsaved
      input (such as grades) is kept. Rows carry data-search="<text to match>", and an element
      with data-no-match shows when nothing matches. It needs JavaScript, so it stays hidden without it.
--}}
@if ($filter)
    <div role="search" {{ $attributes->class('search-form mb-3') }} data-filter hidden>
        <label for="{{ $name }}" class="form-label">{{ $label }}</label>
        <div class="search-field">
            <x-icon name="search" />
            <input type="search" id="{{ $name }}" placeholder="{{ $placeholder }}" class="form-control" autocomplete="off" maxlength="100">
        </div>
    </div>
@else
    @php
        // A crafted URL such as ?search[]=x must not break the page.
        $term = request($name);
    @endphp
    <form method="GET" action="{{ url()->current() }}" role="search" {{ $attributes->class('search-form mb-3') }}>
        <label for="{{ $name }}" class="form-label">{{ $label }}</label>
        <div class="search-field">
            <x-icon name="search" />
            <input type="search" name="{{ $name }}" id="{{ $name }}" value="{{ is_string($term) ? $term : '' }}"
                placeholder="{{ $placeholder }}" class="form-control" maxlength="{{ \App\Support\SearchTerm::MAX }}">
        </div>
        <button type="submit" class="visually-hidden">Search</button>
    </form>
@endif
