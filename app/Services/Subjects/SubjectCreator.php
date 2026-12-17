<?php

namespace App\Services\Subjects;

use App\Models\Subject;
use App\Models\User;

class SubjectCreator
{
    /** @param array{code: string, title: string} $details */
    public function create(User $teacher, array $details): Subject
    {
        return $teacher->subjectsTaught()->create([
            'code' => $details['code'],
            'title' => $details['title'],
            'join_code' => $this->newJoinCode(),
        ]);
    }

    // Join codes keep strangers out of a subject, so they must not be guessable.
    // random_int() draws from the operating system's secure generator. rand(), mt_rand()
    // and Str::random() are not good enough for this.
    private function newJoinCode(): string
    {
        $alphabet = config('sis.join_code.alphabet');
        $lastPosition = strlen($alphabet) - 1;

        do {
            $code = '';

            for ($character = 0; $character < config('sis.join_code.length'); $character++) {
                $code .= $alphabet[random_int(0, $lastPosition)];
            }
        } while (Subject::where('join_code', $code)->exists());

        return $code;
    }
}
