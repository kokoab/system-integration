{{-- Every shared component on one page, for checking them together. Local only. --}}
@php
    $paginator = new Illuminate\Pagination\LengthAwarePaginator(range(1, 20), 121, 20, 1, ['path' => url()->current()]);
@endphp
<x-layouts.document title="Components">
    <header class="topbar"><x-brand /><span>Component gallery</span></header>
    <main class="app-content">
        <x-page-header title="Components" count="23 parts" back-href="#" back-label="Back" sticky>
            <x-slot:meta><x-tag>Join code <span class="join-code">K7P2QX</span></x-tag></x-slot:meta>
            <x-slot:actions>
                <x-button variant="secondary" icon="search" type="button">Secondary</x-button>
                <x-button icon="plus" type="button">Primary</x-button>
            </x-slot:actions>
        </x-page-header>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card p-4 mb-4">
                    <h2 class="section-title mb-3">Fields and buttons</h2>
                    <x-field label="Full name" name="demo_name" value="Maria Cristina Evangelista-Villanueva" />
                    <x-field label="Password" name="demo_password" type="password" help="At least 8 characters" />
                    <x-select label="Course" name="demo_course" placeholder="Choose a course" :options="['1' => 'BS Information Technology', '2' => 'Bachelor of Secondary Education']" />
                    <x-search label="Search students" placeholder="Name or student ID" />
                    <div class="d-flex flex-wrap gap-2">
                        <x-button variant="danger" type="button">Danger</x-button>
                        <x-button variant="link" type="button">Link</x-button>
                        <button type="button" class="btn btn-outline-secondary btn-icon" aria-label="Close"><x-icon name="x" /></button>
                    </div>
                </div>
                <div class="card p-4">
                    <h2 class="section-title mb-3">People and tags</h2>
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                        <x-avatar name="Lia Mercado" />
                        <x-avatar name="Lia Mercado" size="lg" />
                        <x-avatar name="Lia Mercado" size="xl" />
                        <span class="signature">Lia Mercado</span>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <x-tag>Join code <span class="join-code">K7P2QX</span></x-tag>
                        <x-tag muted icon="check">Saved</x-tag>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <x-table-card class="mb-4">
                    <x-slot:head>
                        <th scope="col">Student</th><th scope="col">Course</th><th scope="col" class="grade-column">Grade</th>
                    </x-slot:head>
                    <tr><td><x-person name="Lia Mercado" detail="2026-01458" /></td><td>BSIT</td><td class="grade-column"><x-grade value="1.50" /></td></tr>
                    <tr><td><x-person name="Maria Cristina Evangelista-Villanueva" detail="2026-01463" /></td><td>BSIT</td><td class="grade-column"><x-grade :value="null" /></td></tr>
                    <tr><td><x-person name="Rey Uy" detail="2026-01499" /></td><td>BSTM</td><td class="grade-column"><x-grade-input name="demo_grades[1]" original="2.00" label="Grade for Rey Uy" /></td></tr>
                    <tr><td><x-person name="Bea Ocampo" detail="2026-01320" /></td><td>BEEd</td><td class="grade-column"><x-grade-input name="demo_grades[2]" :original="null" label="Grade for Bea Ocampo" /></td></tr>
                    <x-slot:footer><x-paging :paginator="$paginator" /></x-slot:footer>
                </x-table-card>
                <x-table-card class="mb-4">
                    <x-slot:head><th scope="col">Subject</th></x-slot:head>
                    <x-slot:empty>
                        <x-empty-state icon="book-open" title="No subjects yet">
                            <x-button icon="plus" type="button">Join a subject</x-button>
                        </x-empty-state>
                    </x-slot:empty>
                </x-table-card>
                <x-alert>Can't connect. Check your connection.</x-alert>
                <div class="d-flex flex-wrap gap-2">
                    <x-button type="button" data-bs-toggle="modal" data-bs-target="#demo-dialog">Open dialog</x-button>
                    <x-button variant="secondary" type="button" data-bs-toggle="modal" data-bs-target="#demo-wide-dialog">Open wide dialog</x-button>
                    <x-button variant="link" href="/this-page-does-not-exist">Error page</x-button>
                </div>
            </div>
        </div>

        <x-dialog id="demo-dialog" title="Join a subject" icon="key-round">
            <x-field label="Join code" name="demo_code" />
            <x-slot:footer>
                <x-button variant="secondary" type="button" data-bs-dismiss="modal">Cancel</x-button>
                <x-button type="button">Join</x-button>
            </x-slot:footer>
        </x-dialog>

        <x-dialog id="demo-wide-dialog" title="2 posted grades will change" icon="pencil" wide>
            <x-grade-change name="Jerome Abad" detail="2025-00412" from="1.50" to="1.75" />
            <x-grade-change name="Patricia Mae Arceo" detail="2025-00455" from="2.00" to="1.75" />
            <x-slot:footer>
                <x-button variant="secondary" type="button" data-bs-dismiss="modal">Keep editing</x-button>
                <x-button type="button">Save grades</x-button>
            </x-slot:footer>
        </x-dialog>

        <div class="flash" role="status"><x-icon name="circle-check" />Joined IT 221 Networking 1</div>
    </main>
</x-layouts.document>
