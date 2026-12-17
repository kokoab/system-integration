<?php

namespace App\Http\Controllers\Grades;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Services\Grades\ClassRoster;
use Illuminate\Contracts\View\View;

// An administrator's read-only view of any class list.
class AdminClassListController extends Controller
{
    public function show(Subject $subject, ClassRoster $roster): View
    {
        return view('grades.admin-class-list', [
            'subject' => $subject->load('teacher'),
            'enrollments' => $roster->of($subject),
        ]);
    }
}
