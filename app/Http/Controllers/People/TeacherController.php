<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Http\Requests\People\AddTeacherRequest;
use App\Services\People\TeacherDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function index(TeacherDirectory $directory): View
    {
        return view('people.teachers.index', ['teachers' => $directory->list()]);
    }

    public function store(AddTeacherRequest $request, TeacherDirectory $directory): RedirectResponse
    {
        $teacher = $directory->add($request->validated());

        return redirect()->route('admin.teachers.index')->with('status', "Added {$teacher->name}.");
    }
}
