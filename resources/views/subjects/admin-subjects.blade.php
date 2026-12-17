<x-layouts.app title="Subjects">
    <x-page-header title="Subjects" :count="$totalSubjects > 0 ? $totalSubjects : null" />

    @if ($totalSubjects === 0)
        <x-table-card>
            <x-slot:head><th scope="col">Subject</th></x-slot:head>
            <x-slot:empty>
                <x-empty-state icon="book-open" title="No subjects yet" />
            </x-slot:empty>
        </x-table-card>
    @else
        <x-search label="Search subjects" placeholder="Code, title or teacher" />

        <x-table-card>
            <x-slot:head>
                <th scope="col">Subject</th>
                <th scope="col" class="d-none d-md-table-cell">Teacher</th>
                <th scope="col" class="d-none d-md-table-cell text-end">Students</th>
                <th scope="col" class="text-end">Graded</th>
                <th scope="col"><span class="visually-hidden">Open</span></th>
            </x-slot:head>
            @foreach ($subjects as $subject)
                <tr>
                    <td>
                        <x-row-link :href="route('admin.subjects.show', $subject)">{{ $subject->title }}</x-row-link>
                        {{-- On a phone the teacher moves under the title and the column goes. --}}
                        <div class="text-soft">{{ $subject->code }}<span class="d-md-none">, {{ $subject->teacher->name }}</span></div>
                    </td>
                    <td class="d-none d-md-table-cell"><x-person :name="$subject->teacher->name" /></td>
                    <td class="d-none d-md-table-cell text-end">{{ $subject->students_count }}</td>
                    <td class="text-end text-nowrap">{{ $subject->graded_count }} of {{ $subject->students_count }}</td>
                    <x-row-chevron />
                </tr>
            @endforeach
            @if ($search !== '')
                <x-slot:empty>
                    <x-empty-state icon="search-x" :title="'No subjects match “'.$search.'”'">
                        <x-button variant="secondary" :href="route('admin.subjects.index')">Clear search</x-button>
                    </x-empty-state>
                </x-slot:empty>
            @endif
            @if ($subjects->total() > 0)
                <x-slot:footer><x-paging :paginator="$subjects" /></x-slot:footer>
            @endif
        </x-table-card>
    @endif
</x-layouts.app>
