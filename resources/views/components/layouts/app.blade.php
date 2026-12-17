@props(['title'])
{{-- Signed-in pages: sidebar, small-screen top bar and the page content. --}}
<x-layouts.document :title="$title">
    <div class="app-shell">
        <x-sidebar :user="auth()->user()" />
        <div class="app-main">
            <header class="topbar d-lg-none">
                <a href="{{ route('home') }}" class="brand p-0"><img src="{{ asset('images/logo.svg') }}" alt="" width="28" height="28">Talaan</a>
                <button type="button" class="btn btn-icon" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Open menu">
                    <x-icon name="menu" />
                </button>
            </header>
            <main class="app-content">{{ $slot }}</main>
        </div>
    </div>
    <x-flash />
</x-layouts.document>
