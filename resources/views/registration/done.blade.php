<x-layouts.guest title="Account created">
    <x-slot:above>
        <p class="guest-signature">{{ $user->name }}</p>
    </x-slot:above>
    <div class="d-flex align-items-center gap-3 mb-4">
        <span class="icon-tile"><x-icon name="check" /></span>
        <h1 class="page-title mb-0">Account created</h1>
    </div>
    <dl class="mb-4">
        <div class="d-flex justify-content-between gap-3 mb-3">
            <dt class="fw-normal text-soft d-flex align-items-center gap-2"><x-icon name="contact" />Student ID</dt>
            <dd class="mb-0 text-end">{{ $user->id_number }}</dd>
        </div>
        <div class="d-flex justify-content-between gap-3">
            <dt class="fw-normal text-soft d-flex align-items-center gap-2"><x-icon name="graduation-cap" />Course</dt>
            <dd class="mb-0 text-end">{{ $user->student->course->name }}</dd>
        </div>
    </dl>
    <x-button class="w-100" :href="route('my-subjects.index', ['join' => 1])">Join a subject</x-button>
</x-layouts.guest>
