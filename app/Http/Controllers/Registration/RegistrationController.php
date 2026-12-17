<?php

namespace App\Http\Controllers\Registration;

use App\Http\Controllers\Controller;
use App\Http\Requests\Registration\RegisterRequest;
use App\Models\Course;
use App\Services\Registration\StudentRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function create(): View
    {
        return view('registration.create', [
            'courses' => Course::options(),
        ]);
    }

    public function store(RegisterRequest $request, StudentRegistration $registration): RedirectResponse
    {
        $user = $registration->register($request->validated());

        Auth::login($user);
        // A new session ID after signing in prevents session fixation.
        $request->session()->regenerate();

        // The confirmation is shown once, right after registering.
        return redirect()->route('register.done')->with('registered', true);
    }

    public function done(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('registered')) {
            return redirect()->route('home');
        }

        return view('registration.done', ['user' => $request->user()->load('student.course')]);
    }
}
