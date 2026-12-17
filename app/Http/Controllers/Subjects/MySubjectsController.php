<?php

namespace App\Http\Controllers\Subjects;

use App\Http\Controllers\Controller;
use App\Http\Requests\Subjects\JoinSubjectRequest;
use App\Http\Resources\EnrollmentResource;
use App\Models\Student;
use App\Services\Subjects\CannotJoinSubject;
use App\Services\Subjects\SubjectJoiner;
use App\Services\Subjects\SubjectLists;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// My subjects for both clients: the website gets the page, the student app gets JSON.
class MySubjectsController extends Controller
{
    public function index(Request $request, SubjectLists $lists): View|AnonymousResourceCollection
    {
        $enrollments = $lists->forStudent($this->student($request));

        return $request->expectsJson()
            ? EnrollmentResource::collection($enrollments)
            : view('subjects.my-subjects', ['enrollments' => $enrollments]);
    }

    public function store(JoinSubjectRequest $request, SubjectJoiner $joiner): RedirectResponse|JsonResponse
    {
        try {
            $subject = $joiner->join($this->student($request), $request->validated('join_code'));
        } catch (CannotJoinSubject $problem) {
            // The website goes back to the form with the message; the app gets a 422 with it.
            throw ValidationException::withMessages(['join_code' => $problem->getMessage()]);
        }

        $message = "Joined {$subject->code} {$subject->title}";

        return $request->expectsJson()
            ? response()->json(['message' => $message], 201)
            : redirect()->route('my-subjects.index')->with('status', $message);
    }

    // Always the signed-in student's own record, never an ID from the request.
    private function student(Request $request): Student
    {
        return $request->user()->student ?? abort(403);
    }
}
