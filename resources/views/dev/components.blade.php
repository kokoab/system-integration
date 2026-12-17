{{-- Every shared component in one place, for checking them together. Local only. --}}
<x-layouts.document title="Components">
    <main class="app-content">
        <x-page-header title="Components" count="16" back-href="#" back-label="Back">
            <x-slot:actions>
                <x-button variant="secondary" icon="search" type="button">Secondary</x-button>
                <x-button icon="plus" type="button">Primary</x-button>
            </x-slot:actions>
        </x-page-header>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card p-4">
                    <h2 class="section-title mb-3">Fields</h2>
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
            </div>
            <div class="col-lg-7">
                <x-table-card>
                    <x-slot:head>
                        <th>Student</th><th>Course</th><th class="grade-column">Grade</th>
                    </x-slot:head>
                    <tr><td><x-person name="Lia Mercado" detail="2026-01458" /></td><td>BSIT</td><td class="grade-column"><x-grade value="1.50" /></td></tr>
                    <tr><td><x-person name="Maria Cristina Evangelista-Villanueva" detail="2026-01463" /></td><td>BSIT</td><td class="grade-column"><x-grade :value="null" /></td></tr>
                    <x-slot:footer><span>1 to 2 of 2</span><span><x-tag>K7P2QX</x-tag> <x-tag muted icon="check">Muted</x-tag></span></x-slot:footer>
                </x-table-card>
                <x-table-card class="mt-4">
                    <x-slot:head><th>Subject</th></x-slot:head>
                    <x-slot:empty>
                        <x-empty-state icon="book-open" title="No subjects yet">
                            <x-button icon="plus" type="button">Join a subject</x-button>
                        </x-empty-state>
                    </x-slot:empty>
                </x-table-card>
                <x-alert class="mt-4">Can't connect. Check your connection.</x-alert>
                <x-button type="button" data-bs-toggle="modal" data-bs-target="#demo-dialog">Open dialog</x-button>
            </div>
        </div>

        <x-dialog id="demo-dialog" title="Join a subject" icon="key-round">
            <x-field label="Join code" name="demo_code" />
            <x-slot:footer>
                <x-button variant="secondary" type="button" data-bs-dismiss="modal">Cancel</x-button>
                <x-button type="button">Join</x-button>
            </x-slot:footer>
        </x-dialog>
    </main>
</x-layouts.document>
