@php
    // Opens from the registration page's link, and again after a wrong code.
    $joinDialogOpen = request()->boolean('join') || $errors->has('join_code');
@endphp
<x-layouts.app title="My subjects">
    <x-page-header title="My subjects">
        <x-slot:actions>
            <x-button icon="plus" type="button" data-bs-toggle="modal" data-bs-target="#join-dialog">Join a subject</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-table-card>
        <x-slot:head>
            <th scope="col">Subject</th>
            <th scope="col" class="d-none d-md-table-cell">Teacher</th>
            <th scope="col" class="grade-column text-end">Grade</th>
        </x-slot:head>
        @foreach ($enrollments as $enrollment)
            <tr>
                <td>
                    <div>{{ $enrollment->subject->title }}</div>
                    {{-- On a phone the teacher moves under the title and the column goes. --}}
                    <div class="text-soft">{{ $enrollment->subject->code }}<span class="d-md-none">, {{ $enrollment->subject->teacher->name }}</span></div>
                </td>
                <td class="d-none d-md-table-cell"><x-person :name="$enrollment->subject->teacher->name" /></td>
                <td class="grade-column text-end"><x-grade :value="$enrollment->grade" /></td>
            </tr>
        @endforeach
        <x-slot:empty>
            <x-empty-state icon="book-open" title="No subjects yet">
                <x-button variant="secondary" type="button" data-bs-toggle="modal" data-bs-target="#join-dialog">Join a subject</x-button>
            </x-empty-state>
        </x-slot:empty>
    </x-table-card>

    <x-dialog id="join-dialog" title="Join a subject" icon="plus" :open="$joinDialogOpen">
        <form method="POST" action="{{ route('my-subjects.store') }}" id="join-form" novalidate>
            @csrf
            <x-field label="Join code" name="join_code" autocomplete="off" class="text-uppercase" maxlength="6" />
        </form>
        <x-slot:footer>
            <x-button variant="secondary" type="button" data-bs-dismiss="modal">Cancel</x-button>
            <x-button type="submit" form="join-form">Join</x-button>
        </x-slot:footer>
    </x-dialog>
</x-layouts.app>
