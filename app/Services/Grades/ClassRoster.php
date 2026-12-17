<?php

namespace App\Services\Grades;

use App\Models\Enrollment;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Collection;

// Everyone enrolled in a subject, by student name, for the class list pages.
class ClassRoster
{
    /** @return Collection<int, Enrollment> */
    public function of(Subject $subject): Collection
    {
        return $subject->enrollments()
            ->join('students', 'students.id', '=', 'enrollments.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->orderBy('users.name')
            ->orderBy('enrollments.id')
            ->select('enrollments.*')
            ->with(['student.user', 'student.course'])
            ->get();
    }
}
