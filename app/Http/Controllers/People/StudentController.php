<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Http\Requests\People\UpdateStudentRequest;
use App\Models\Course;
use App\Models\Student;
use App\Services\People\StudentDirectory;
use App\Support\SearchTerm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request, StudentDirectory $directory): View
    {
        $term = SearchTerm::from($request);

        return view('people.students.index', [
            'students' => $directory->search($term),
            'studentCount' => $directory->count(),
            'term' => $term,
        ]);
    }

    public function edit(Student $student): View
    {
        return view('people.students.edit', [
            'student' => $student->load('user'),
            'courses' => Course::options(),
        ]);
    }

    public function update(UpdateStudentRequest $request, Student $student, StudentDirectory $directory): RedirectResponse
    {
        $directory->update($student, $request->validated());

        return redirect()->route('admin.students.index')->with('status', 'Student saved.');
    }
}
