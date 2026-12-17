@props(['title', 'wide' => false])
{{--
    Sign in, register and error pages: a white card on the blue cover, no sidebar.
    The optional "above" slot holds the student's name in Playwrite; then the logo moves to the corner.
    It never reads the signed-in user or the database, so it works when MySQL is down.
--}}
<x-layouts.document :title="$title" class="guest-page">
    <main class="guest-shell">
        @isset($above)
            <x-brand class="guest-corner-brand" />
        @endisset
        <div @class(['guest-stack', 'guest-stack-wide' => $wide])>
            @isset($above)
                {{ $above }}
            @else
                <x-brand class="mb-3" />
            @endisset
            <div class="card guest-card">{{ $slot }}</div>
        </div>
    </main>
    <x-flash />
</x-layouts.document>
