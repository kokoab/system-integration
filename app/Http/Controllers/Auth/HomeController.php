<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

// Sends each person to their role's main page. There is no dashboard.
class HomeController extends Controller
{
    private const MAIN_PAGES = [
        'my-subjects.index' => Permission::ViewOwnSubjects,
        'subjects.index' => Permission::ManageOwnSubjects,
        'admin.students.index' => Permission::ViewStudents,
    ];

    public function __invoke(Request $request): RedirectResponse
    {
        foreach (self::MAIN_PAGES as $route => $permission) {
            if ($request->user()->can($permission->value)) {
                return redirect()->route($route);
            }
        }

        abort(403);
    }
}
