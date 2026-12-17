<x-layouts.app title="Teachers">
    <x-page-header title="Teachers" :count="$teachers->total() ?: null">
        {{-- With no teachers the empty state holds the one primary button. --}}
        @if ($teachers->total())
            <x-slot:actions>
                <x-button icon="plus" type="button" data-bs-toggle="modal" data-bs-target="#add-teacher">Add teacher</x-button>
            </x-slot:actions>
        @endif
    </x-page-header>

    <x-table-card>
        <x-slot:head>
            <th scope="col">Teacher</th>
            <th scope="col" class="d-none d-md-table-cell">Employee ID</th>
            <th scope="col" class="text-end">Subjects</th>
        </x-slot:head>
        @foreach ($teachers as $teacher)
            <tr>
                <td><x-person :name="$teacher->name" :phone-detail="$teacher->id_number" /></td>
                <td class="d-none d-md-table-cell">{{ $teacher->id_number }}</td>
                <td class="text-end">{{ $teacher->subjects_taught_count }}</td>
            </tr>
        @endforeach
        <x-slot:empty>
            @if ($teachers->total() === 0)
                <x-empty-state icon="presentation" title="No teachers yet">
                    <x-button icon="plus" type="button" data-bs-toggle="modal" data-bs-target="#add-teacher">Add teacher</x-button>
                </x-empty-state>
            @else
                {{-- A stale link or the back button can lead past the last page. --}}
                <x-empty-state icon="presentation" title="No teachers on this page">
                    <x-button variant="secondary" :href="route('admin.teachers.index')">Go to the first page</x-button>
                </x-empty-state>
            @endif
        </x-slot:empty>
        @if ($teachers->hasPages())
            <x-slot:footer><x-paging :paginator="$teachers" /></x-slot:footer>
        @endif
    </x-table-card>

    <x-dialog id="add-teacher" title="Add teacher" icon="user-plus" wide :open="$errors->any()">
        <form method="POST" action="{{ route('admin.teachers.store') }}" id="add-teacher-form" novalidate>
            @csrf
            <x-field label="Employee ID" name="id_number" id="teacher-id-number" help="T, then 4 digits, for example T-1001" maxlength="6" required />
            <x-field label="Full name" name="name" id="teacher-name" maxlength="100" required />
            <x-field label="Password" name="password" id="teacher-password" type="password" autocomplete="new-password" help="At least 8 characters" maxlength="72" required />
            <x-field label="Confirm password" name="password_confirmation" id="teacher-password-confirmation" type="password" autocomplete="new-password" maxlength="72" required />
        </form>
        <x-slot:footer>
            <x-button variant="secondary" type="button" data-bs-dismiss="modal">Cancel</x-button>
            <x-button form="add-teacher-form">Add teacher</x-button>
        </x-slot:footer>
    </x-dialog>
</x-layouts.app>
