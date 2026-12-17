<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Subjects\JoinSubjectRequest;
use App\Http\Resources\EnrollmentResource;
use App\Models\Student;
use App\Services\Subjects\CannotJoinSubject;
use App\Services\Subjects\SubjectJoiner;
use App\Services\Subjects\SubjectLists;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

// The same lists and rules as the website's My subjects page, answered in JSON.
class MySubjectsController extends Controller
{
    public function index(Request $request, SubjectLists $lists): AnonymousResourceCollection
    {
        return EnrollmentResource::collection($lists->forStudent($this->student($request)));
    }

    public function store(JoinSubjectRequest $request, SubjectJoiner $joiner): JsonResponse
    {
        try {
            $subject = $joiner->join($this->student($request), $request->validated('join_code'));
        } catch (CannotJoinSubject $problem) {
            return response()->json(['message' => $problem->getMessage(), 'errors' => ['join_code' => [$problem->getMessage()]]], 422);
        }

        return response()->json(['message' => "Joined {$subject->code} {$subject->title}"], 201);
    }

    // Always the signed-in student's own record, never an ID from the request.
    private function student(Request $request): Student
    {
        return $request->user()->student ?? abort(403);
    }
}
