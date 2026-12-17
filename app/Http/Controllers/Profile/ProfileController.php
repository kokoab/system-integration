<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\StudentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// The student's own profile for both clients: the website gets the page, the student app gets JSON.
class ProfileController extends Controller
{
    public function edit(Request $request): View|StudentResource
    {
        $user = $request->user()->load('student.course');

        return $request->expectsJson() ? new StudentResource($user) : view('profile.edit', ['user' => $user]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse|JsonResponse
    {
        $request->user()->update($request->safe()->only('name'));
        $message = 'Profile saved.';

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'student' => new StudentResource($request->user()->load('student.course'))])
            : redirect()->route('profile.edit')->with('status', $message);
    }
}
