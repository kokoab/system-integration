{{-- $subject, $enrollments: the subject and its roster (ClassRoster). --}}
@php($title = $subject->code.' '.$subject->title)
<x-layouts.app :title="$title">
    <x-page-header :title="$title" back-href="{{ route('admin.subjects.index') }}" back-label="Subjects">
        <x-slot:meta>
            <span class="text-soft">{{ $subject->teacher->name }}</span>
            <x-tag>Join code <span class="join-code">{{ $subject->join_code }}</span></x-tag>
        </x-slot:meta>
    </x-page-header>

    @if ($enrollments->isEmpty())
        <x-table-card>
            <x-slot:empty>
                <x-empty-state icon="users" title="No students yet" />
            </x-slot:empty>
        </x-table-card>
    @else
        <x-search label="Search students" placeholder="Name or student ID" filter />
        @include('grades._roster', ['enrollments' => $enrollments, 'editable' => false])
    @endif

    @push('scripts')
        <script src="{{ asset('js/class-list.js') }}"></script>
    @endpush
</x-layouts.app>
