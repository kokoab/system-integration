<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

// Sends each person to their main page: the first sidebar item their role may open.
// There is no dashboard.
class HomeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        foreach (config('navigation') as $item) {
            if ($request->user()->can($item['permission']->value)) {
                return redirect()->route($item['route']);
            }
        }

        abort(403);
    }
}
