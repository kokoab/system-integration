<x-layouts.app title="Profile">
    <x-page-header title="Profile" />
    <div class="row"><div class="col-xl-8">
    <div class="card p-4">
        <div class="d-flex align-items-center gap-3 mb-4">
            <x-avatar :name="$user->name" size="xl" />
            <div>
                <p class="signature mb-1">{{ $user->name }}</p>
                <div class="d-flex flex-wrap column-gap-4 text-soft">
                    <span class="d-flex align-items-center gap-2"><x-icon name="graduation-cap" />{{ $user->student->course->name }}</span>
                    <span class="d-flex align-items-center gap-2"><x-icon name="contact" />{{ $user->id_number }}</span>
                </div>
            </div>
        </div>
        <form method="POST" action="{{ route('profile.update') }}" novalidate>
            @csrf
            @method('PUT')
            <x-field label="Full name" name="name" :value="$user->name" autocomplete="name" maxlength="100" required />
            <x-button>Save changes</x-button>
        </form>
    </div>
    </div></div>
</x-layouts.app>
