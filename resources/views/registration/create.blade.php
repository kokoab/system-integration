<x-layouts.guest title="Create account" wide>
    <x-slot:above>
        <p class="guest-signature" data-mirror="name">Your name</p>
    </x-slot:above>
    <h1 class="page-title mb-4">Create account</h1>
    <form method="POST" action="{{ route('register.store') }}" novalidate>
        @csrf
        <x-field label="Full name" name="name" autocomplete="name" maxlength="100" autofocus required />
        <div class="row">
            <div class="col-sm-6">
                <x-field label="Student ID" name="id_number" autocomplete="username" help="For example, 2026-01458" maxlength="10" inputmode="numeric" required />
            </div>
            <div class="col-sm-6">
                <x-select label="Course" name="course_id" placeholder="Choose" :options="$courses" required />
            </div>
        </div>
        <x-field label="Password" name="password" type="password" autocomplete="new-password" help="At least 8 characters" maxlength="72" required />
        <x-field label="Confirm password" name="password_confirmation" type="password" autocomplete="new-password" maxlength="72" required />
        <x-button class="w-100 mt-2">Create account</x-button>
    </form>
    <p class="mt-3 mb-0 text-center"><a href="{{ route('sign-in') }}">Sign in</a></p>
</x-layouts.guest>
