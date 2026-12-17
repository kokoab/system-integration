<?php

namespace App\Http\Controllers\Subjects;

use App\Http\Controllers\Controller;
use App\Http\Requests\Subjects\JoinSubjectRequest;
use App\Models\Student;
use App\Services\Subjects\CannotJoinSubject;
use App\Services\Subjects\SubjectJoiner;
use App\Services\Subjects\SubjectLists;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MySubjectsController extends Controller
{
    public function index(Request $request, SubjectLists $lists): View
    {
        return view('subjects.my-subjects', [
            'enrollments' => $lists->forStudent($this->student($request)),
        ]);
    }

    public function store(JoinSubjectRequest $request, SubjectJoiner $joiner): RedirectResponse
    {
        try {
            $subject = $joiner->join($this->student($request), $request->validated('join_code'));
        } catch (CannotJoinSubject $problem) {
            return back()->withErrors(['join_code' => $problem->getMessage()])->withInput();
        }

        return redirect()->route('my-subjects.index')->with('status', "Joined {$subject->code} {$subject->title}");
    }

    // Always the signed-in student's own record, never an ID from the request.
    private function student(Request $request): Student
    {
        return $request->user()->student ?? abort(403);
    }
}
