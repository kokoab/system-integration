<?php

namespace App\Http\Controllers\Subjects;

use App\Http\Controllers\Controller;
use App\Http\Requests\Subjects\StoreSubjectRequest;
use App\Services\Subjects\SubjectCreator;
use App\Services\Subjects\SubjectLists;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherSubjectController extends Controller
{
    public function index(Request $request, SubjectLists $lists): View
    {
        return view('subjects.teacher-subjects', [
            'subjects' => $lists->forTeacher($request->user()),
        ]);
    }

    public function store(StoreSubjectRequest $request, SubjectCreator $creator): RedirectResponse
    {
        $subject = $creator->create($request->user(), $request->validated());

        return redirect()->route('subjects.show', $subject)->with('status', "Created {$subject->code} {$subject->title}");
    }
}
