<?php

namespace Tests\Feature\Subjects;

use App\Models\Subject;
use App\Models\User;
use App\Services\Subjects\SubjectCreator;
use Tests\TestCase;

class JoinCodeTest extends TestCase
{
    public function test_codes_have_six_characters_from_the_alphabet_only(): void
    {
        $creator = new SubjectCreator;
        $teacher = User::factory()->teacher()->create();
        $alphabet = config('sis.join_code.alphabet');

        foreach (range(1, 100) as $ignored) {
            $code = $this->newJoinCode($creator, $teacher);

            $this->assertSame(6, strlen($code));
            $this->assertSame(6, strspn($code, $alphabet));
        }
    }

    public function test_two_codes_differ(): void
    {
        $creator = new SubjectCreator;
        $teacher = User::factory()->teacher()->create();

        $this->assertNotSame($this->newJoinCode($creator, $teacher), $this->newJoinCode($creator, $teacher));
    }

    public function test_a_code_that_already_exists_is_never_returned(): void
    {
        // Two symbols and one character: only "B" is left, so every pick of "A" must be redone.
        config(['sis.join_code.alphabet' => 'AB', 'sis.join_code.length' => 1]);
        Subject::factory()->create(['join_code' => 'A']);
        $creator = new SubjectCreator;
        $teacher = User::factory()->teacher()->create();

        foreach (range(1, 50) as $ignored) {
            $subject = $creator->create($teacher, ['code' => 'IT 221', 'title' => 'Networking 1']);

            $this->assertSame('B', $subject->join_code);
            // Free the code again, or the two-symbol alphabet would run out and the loop never end.
            $subject->delete();
        }
    }

    public function test_codes_come_from_random_int_not_a_seedable_generator(): void
    {
        // mt_srand makes rand() and mt_rand() repeat. A code from random_int() ignores the seed.
        $creator = new SubjectCreator;
        $teacher = User::factory()->teacher()->create();

        mt_srand(1);
        $firstSubject = $creator->create($teacher, ['code' => 'IT 221', 'title' => 'Networking 1']);
        $first = $firstSubject->join_code;
        // Free the code, so a repeated pick isn't redone only because it exists.
        $firstSubject->delete();
        mt_srand(1);
        $second = $this->newJoinCode($creator, $teacher);

        $this->assertNotSame($first, $second);
    }

    private function newJoinCode(SubjectCreator $creator, User $teacher): string
    {
        return $creator->create($teacher, ['code' => 'IT 221', 'title' => 'Networking 1'])->join_code;
    }
}
