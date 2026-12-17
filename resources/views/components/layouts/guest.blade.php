@props(['title'])
{{--
    Sign in, register and error pages: a centered card with no sidebar.
    It never reads the signed-in user or the database, so it works when MySQL is down.
--}}
<x-layouts.document :title="$title">
    <main class="guest-shell">
        <div class="card guest-card">
            <x-brand blue />
            {{ $slot }}
        </div>
    </main>
    <x-flash />
</x-layouts.document>
