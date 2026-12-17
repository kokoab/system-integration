<?php

namespace App\Services\Subjects;

use App\Models\Student;
use App\Models\Subject;
use Illuminate\Database\UniqueConstraintViolationException;

class SubjectJoiner
{
    /** @throws CannotJoinSubject */
    public function join(Student $student, string $joinCode): Subject
    {
        $subject = Subject::where('join_code', $joinCode)->first()
            ?? throw new CannotJoinSubject('No subject has this join code.');

        try {
            $student->enrollments()->create(['subject_id' => $subject->id]);
        } catch (UniqueConstraintViolationException) {
            // The database allows one row per student and subject. Catching its refusal,
            // instead of looking first, also covers two clicks arriving at the same moment.
            throw new CannotJoinSubject('You already joined this subject.');
        }

        return $subject;
    }
}
