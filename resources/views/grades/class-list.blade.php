{{-- $subject, $enrollments: the subject and its roster (ClassRoster). --}}
@php
    $title = $subject->code.' '.$subject->title;
    $changes = session('grade_changes', []);
@endphp
<x-layouts.app :title="$title">
    <x-page-header :title="$title" back-href="{{ route('subjects.index') }}" back-label="Subjects" sticky>
        @if ($enrollments->isNotEmpty())
            <x-slot:meta>
                <x-tag>Join code <span class="join-code">{{ $subject->join_code }}</span></x-tag>
            </x-slot:meta>
            <x-slot:actions>
                <x-button form="grades-form" data-save-grades>Save grades</x-button>
            </x-slot:actions>
        @endif
    </x-page-header>

    @error('grades')
        <x-alert class="mb-3">{{ $message }}</x-alert>
    @enderror

    @if ($enrollments->isEmpty())
        <x-table-card>
            <x-slot:empty>
                <x-empty-state icon="users" title="No students yet">
                    <p class="text-soft mb-1">Join code</p>
                    <p class="join-code key-figure mb-0">{{ $subject->join_code }}</p>
                </x-empty-state>
            </x-slot:empty>
        </x-table-card>
    @else
        <x-search label="Search students" placeholder="Name or student ID" filter />
        <form method="POST" action="{{ route('grades.update', $subject) }}" id="grades-form" novalidate @if (old('grades')) data-has-old-input @endif>
            @csrf
            @method('PUT')
            @include('grades._roster', ['enrollments' => $enrollments, 'editable' => true])
        </form>
    @endif

    @if ($changes)
        <x-dialog id="confirm-grades" icon="pencil" :title="trans_choice('{1} :count posted grade will change|[2,*] :count posted grades will change', count($changes))" wide open>
            @foreach ($changes as $change)
                <x-grade-change :name="$change['name']" :detail="$change['detail']" :from="$change['from']" :to="$change['to']" />
            @endforeach
            <x-slot:footer>
                <x-button variant="secondary" type="button" data-bs-dismiss="modal">Keep editing</x-button>
                <x-button form="grades-form" name="confirmed" value="1">Save grades</x-button>
            </x-slot:footer>
        </x-dialog>
    @endif

    @push('scripts')
        <script src="{{ asset('js/class-list.js') }}"></script>
    @endpush
</x-layouts.app>
