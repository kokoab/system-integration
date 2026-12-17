<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SignInRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SignInController extends Controller
{
    public function create(): View
    {
        return view('auth.sign-in');
    }

    public function store(SignInRequest $request): RedirectResponse
    {
        if (! Auth::attempt($request->credentials())) {
            // One message for an unknown ID and a wrong password, so IDs can't be discovered here.
            return back()
                ->withErrors(['id_number' => 'Wrong ID number or password.'])
                ->onlyInput('id_number');
        }

        // A new session ID after signing in prevents session fixation.
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('sign-in');
    }
}
