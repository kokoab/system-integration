<?php

namespace App\Http\Controllers\Api;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SignInRequest;
use App\Http\Resources\StudentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

// Signing in and out of the student app: a token instead of the website's session cookie.
class SessionController extends Controller
{
    public function store(SignInRequest $request): JsonResponse
    {
        // Checks the ID number and password without starting a session.
        if (! Auth::once($request->credentials())) {
            return response()->json(['message' => 'Wrong ID number or password.', 'errors' => ['id_number' => ['Wrong ID number or password.']]], 422);
        }

        $user = Auth::user();

        if (! $user->can(Permission::ViewOwnSubjects->value)) {
            return response()->json(['message' => 'Teachers and administrators sign in on the website.'], 403);
        }

        return response()->json([
            'token' => $user->createToken('talaan-app')->plainTextToken,
            'student' => new StudentResource($user->load('student.course')),
        ]);
    }

    // Ends only this phone's token; other devices stay signed in.
    public function destroy(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
