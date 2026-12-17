<x-layouts.app title="Subjects">
    <x-page-header title="Subjects">
        <x-slot:actions>
            <x-button icon="plus" type="button" data-bs-toggle="modal" data-bs-target="#create-subject-dialog">Create subject</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-table-card>
        <x-slot:head>
            <th scope="col">Subject</th>
            <th scope="col" class="d-none d-md-table-cell">Join code</th>
            <th scope="col" class="d-none d-md-table-cell text-end">Students</th>
            <th scope="col" class="text-end">Graded</th>
            <th scope="col"><span class="visually-hidden">Open</span></th>
        </x-slot:head>
        @foreach ($subjects as $subject)
                        <tr>
                <td>
                    <x-row-link :href="route('subjects.show', $subject)">{{ $subject->title }}</x-row-link>
                    {{-- On a phone the join code moves under the title and the column goes. --}}
                    <div class="text-soft">{{ $subject->code }}<span class="d-md-none"> · <span class="join-code">{{ $subject->join_code }}</span></span></div>
                </td>
                <td class="d-none d-md-table-cell"><span class="join-code">{{ $subject->join_code }}</span></td>
                <td class="d-none d-md-table-cell text-end">{{ $subject->students_count }}</td>
                <td class="text-end text-nowrap">{{ $subject->graded_count }} of {{ $subject->students_count }}</td>
                <x-row-chevron />
            </tr>
        @endforeach
        <x-slot:empty>
            <x-empty-state icon="book-open" title="No subjects yet">
                <x-button variant="secondary" type="button" data-bs-toggle="modal" data-bs-target="#create-subject-dialog">Create subject</x-button>
            </x-empty-state>
        </x-slot:empty>
    </x-table-card>

    <x-dialog id="create-subject-dialog" title="Create subject" icon="plus" :open="$errors->any()">
        <form method="POST" action="{{ route('subjects.store') }}" id="create-subject-form" novalidate>
            @csrf
            <x-field label="Code" name="code" id="subject-code" autocomplete="off" maxlength="20" help="For example, IT 221" />
            <x-field label="Title" name="title" id="subject-title" autocomplete="off" maxlength="150" />
        </form>
        <x-slot:footer>
            <x-button variant="secondary" type="button" data-bs-dismiss="modal">Cancel</x-button>
            <x-button type="submit" form="create-subject-form">Create subject</x-button>
        </x-slot:footer>
    </x-dialog>
</x-layouts.app>
