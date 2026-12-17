<x-layouts.guest title="Sign in">
    <h1 class="page-title mb-4">Sign in</h1>
    <form method="POST" action="{{ route('sign-in.store') }}" novalidate>
        @csrf
        <x-field label="ID number" name="id_number" autocomplete="username" autofocus required />
        <x-field label="Password" name="password" type="password" autocomplete="current-password" required />
        <x-button class="w-100 mt-2">Sign in</x-button>
    </form>
    <p class="mt-4 mb-0 text-center">New student? <a href="{{ route('register') }}">Register</a></p>
</x-layouts.guest>
