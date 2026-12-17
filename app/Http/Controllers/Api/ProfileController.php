<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\StudentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// The student's own profile: the same rules as the website, so only the name can change.
class ProfileController extends Controller
{
    public function show(Request $request): StudentResource
    {
        return new StudentResource($request->user()->load('student.course'));
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $request->user()->update($request->safe()->only('name'));

        return response()->json([
            'message' => 'Profile saved.',
            'student' => new StudentResource($request->user()->load('student.course')),
        ]);
    }
}
