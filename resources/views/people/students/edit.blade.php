<x-layouts.app title="Edit student">
    <x-page-header title="Edit student" :back-href="route('admin.students.index')" back-label="Students" />
    <div class="row">
        <div class="col-xl-6">
            <div class="card p-4">
                <form method="POST" action="{{ route('admin.students.update', $student) }}" novalidate>
                    @csrf
                    @method('PUT')
                    <x-field label="Full name" name="name" :value="$student->user->name" maxlength="100" autofocus required />
                    <x-field label="Student ID" name="id_number" :value="$student->user->id_number" maxlength="10" required />
                    <x-select label="Course" name="course_id" placeholder="Choose" :options="$courses" :selected="$student->course_id" required />
                    <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
                        <x-button variant="secondary" :href="route('admin.students.index')">Cancel</x-button>
                        <x-button>Save changes</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
