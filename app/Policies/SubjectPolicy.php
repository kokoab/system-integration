<?php

namespace App\Policies;

use App\Models\Subject;
use App\Models\User;

// Ownership on top of the role's permission: a teacher works only in their own subjects.
class SubjectPolicy
{
    public function enterGrades(User $user, Subject $subject): bool
    {
        return $subject->isTaughtBy($user);
    }
}
