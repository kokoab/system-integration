<x-layouts.app title="Students">
    <x-page-header title="Students" :count="$studentCount ?: null" />

    <x-search label="Search students" placeholder="Name or student ID" />

    <x-table-card>
        <x-slot:head>
            <th scope="col">Student</th>
            <th scope="col" class="d-none d-md-table-cell">Student ID</th>
            <th scope="col" class="d-none d-md-table-cell">Course</th>
            <th scope="col" class="d-none d-md-table-cell text-end">Subjects</th>
            <th scope="col"><span class="visually-hidden">Edit</span></th>
        </x-slot:head>
        @foreach ($students as $student)
            <tr>
                <td>
                    <x-row-link :href="route('admin.students.edit', $student)">
                        <x-person :name="$student->user->name" :phone-detail="$student->user->id_number" />
                    </x-row-link>
                </td>
                <td class="d-none d-md-table-cell">{{ $student->user->id_number }}</td>
                <td class="d-none d-md-table-cell">{{ $student->course->code }}</td>
                <td class="d-none d-md-table-cell text-end">{{ $student->enrollments_count }}</td>
                <x-row-chevron />
            </tr>
        @endforeach
        <x-slot:empty>
            @if ($term !== '')
                <x-empty-state icon="search-x" :title="'No students match “'.$term.'”'">
                    <x-button variant="secondary" :href="route('admin.students.index')">Clear search</x-button>
                </x-empty-state>
            @elseif ($studentCount === 0)
                <x-empty-state icon="users" title="No students yet" />
            @else
                {{-- A stale link or the back button can lead past the last page. --}}
                <x-empty-state icon="users" title="No students on this page">
                    <x-button variant="secondary" :href="route('admin.students.index')">Go to the first page</x-button>
                </x-empty-state>
            @endif
        </x-slot:empty>
        @if ($students->hasPages())
            <x-slot:footer><x-paging :paginator="$students" /></x-slot:footer>
        @endif
    </x-table-card>
</x-layouts.app>
