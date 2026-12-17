{{--
    The class list table, shared by the teacher's page (grades are fields) and the administrator's
    page (grades are read only). The grade column comes second for teachers, so entering grades
    sits next to the name, and last for administrators. Variables: $enrollments, $editable.
--}}
<x-table-card>
    <x-slot:head>
        <th scope="col">Student</th>
        @if ($editable)
            <th scope="col" class="grade-column">Grade</th>
        @endif
        <th scope="col" class="d-none d-md-table-cell">Student ID</th>
        <th scope="col" class="d-none d-md-table-cell">Course</th>
        @unless ($editable)
            <th scope="col" class="grade-column">Grade</th>
        @endunless
    </x-slot:head>

    @foreach ($enrollments as $enrollment)
        @php($user = $enrollment->student->user)
        {{-- data-search is what the search box on the page matches (the filter search in talaan.js). --}}
        <tr data-search="{{ mb_strtolower($user->name.' '.$user->id_number) }}">
            <td>
                {{-- On a phone the ID sits under the name and the ID and Course columns are hidden. --}}
                <x-person :name="$user->name" :detail="$user->id_number" class="d-md-none" />
                <x-person :name="$user->name" class="d-none d-md-flex" />
            </td>
            @if ($editable)
                <td class="grade-column">
                    <x-grade-input :name="'grades['.$enrollment->id.']'" :original="$enrollment->grade" :label="'Grade for '.$user->name" />
                </td>
            @endif
            <td class="d-none d-md-table-cell">{{ $user->id_number }}</td>
            <td class="d-none d-md-table-cell">{{ $enrollment->student->course->code }}</td>
            @unless ($editable)
                <td class="grade-column"><x-grade :value="$enrollment->grade" /></td>
            @endunless
        </tr>
    @endforeach
</x-table-card>
<p class="text-soft mt-3" data-no-match hidden>No student matches that search.</p>
