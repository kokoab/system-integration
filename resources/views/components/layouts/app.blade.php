@props(['title'])
{{-- Signed-in pages: sidebar, small-screen top bar and the page content. --}}
<x-layouts.document :title="$title">
    <a href="#main" class="skip-link">Skip to content</a>
    <div class="app-shell">
        <x-sidebar :user="auth()->user()" />
        <div class="app-main">
            <header class="topbar d-lg-none">
                <x-brand class="p-0" />
                <button type="button" class="btn btn-icon" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Open menu">
                    <x-icon name="menu" />
                </button>
            </header>
            <main class="app-content" id="main" tabindex="-1">{{ $slot }}</main>
        </div>
    </div>
    <x-flash />
</x-layouts.document>
