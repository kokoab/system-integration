<?php

namespace Tests\Feature\Subjects;

use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Subject;
use Tests\TestCase;

class JoinSubjectTest extends TestCase
{
    public function test_a_student_joins_with_a_code_and_sees_what_they_joined(): void
    {
        $student = $this->signInAsStudent();
        $subject = Subject::factory()->create(['code' => 'IT 221', 'title' => 'Networking 1', 'join_code' => 'K7P2QX']);

        $this->post(route('my-subjects.store'), ['join_code' => 'K7P2QX'])
            ->assertRedirect(route('my-subjects.index'))
            ->assertSessionHas('status', 'Joined IT 221 Networking 1');

        $this->assertDatabaseHas('enrollments', ['subject_id' => $subject->id, 'student_id' => $student->student->id, 'grade' => null]);
    }

    public function test_lower_case_and_padded_input_joins(): void
    {
        $student = $this->signInAsStudent();
        $subject = Subject::factory()->create(['join_code' => 'K7P2QX']);

        $this->post(route('my-subjects.store'), ['join_code' => '  k7p2qx '])->assertSessionHasNoErrors();

        $this->assertSame(1, $student->student->enrollments()->where('subject_id', $subject->id)->count());
    }

    public function test_an_unknown_code_says_so_and_joins_nothing(): void
    {
        $this->signInAsStudent();
        Subject::factory()->create(['join_code' => 'K7P2QX']);

        $this->from(route('my-subjects.index'))
            ->post(route('my-subjects.store'), ['join_code' => 'ZZZZZZ'])
            ->assertRedirect(route('my-subjects.index'))
            ->assertSessionHasErrors(['join_code' => 'No subject has this join code.']);

        $this->assertDatabaseCount('enrollments', 0);
    }

    public function test_joining_twice_gives_the_message_and_leaves_one_row(): void
    {
        $student = $this->signInAsStudent();
        $subject = Subject::factory()->create(['join_code' => 'K7P2QX']);

        $this->post(route('my-subjects.store'), ['join_code' => 'K7P2QX']);
        $this->post(route('my-subjects.store'), ['join_code' => 'k7p2qx'])
            ->assertSessionHasErrors(['join_code' => 'You already joined this subject.']);

        $this->assertSame(1, Enrollment::where('subject_id', $subject->id)->where('student_id', $student->student->id)->count());
    }

    public function test_two_students_can_join_the_same_subject(): void
    {
        $subject = Subject::factory()->create(['join_code' => 'K7P2QX']);

        $this->signInAsStudent();
        $this->post(route('my-subjects.store'), ['join_code' => 'K7P2QX'])->assertSessionHasNoErrors();
        $this->signInAsStudent();
        $this->post(route('my-subjects.store'), ['join_code' => 'K7P2QX'])->assertSessionHasNoErrors();

        $this->assertSame(2, $subject->enrollments()->count());
    }

    public function test_a_forged_student_id_or_grade_is_ignored(): void
    {
        $student = $this->signInAsStudent();
        $someoneElse = Student::factory()->create();
        $subject = Subject::factory()->create(['join_code' => 'K7P2QX']);

        $this->post(route('my-subjects.store'), [
            'join_code' => 'K7P2QX',
            'student_id' => $someoneElse->id,
            'grade' => '1.00',
        ])->assertSessionHasNoErrors();

        $enrollment = Enrollment::where('subject_id', $subject->id)->sole();
        $this->assertSame($student->student->id, $enrollment->student_id);
        $this->assertNull($enrollment->grade);
        $this->assertSame(0, $someoneElse->enrollments()->count());
    }

    public function test_a_missing_or_malformed_code_is_refused_with_a_message(): void
    {
        $this->signInAsStudent();
        Subject::factory()->create(['join_code' => 'K7P2QX']);

        $this->post(route('my-subjects.store'), [])->assertSessionHasErrors(['join_code' => 'Enter the join code.']);
        $this->post(route('my-subjects.store'), ['join_code' => 'K7P'])->assertSessionHasErrors(['join_code' => 'A join code has 6 characters.']);
        $this->post(route('my-subjects.store'), ['join_code' => 'K7P2QXX'])->assertSessionHasErrors(['join_code' => 'A join code has 6 characters.']);
        $this->post(route('my-subjects.store'), ['join_code' => ['K7P2QX']])->assertSessionHasErrors('join_code');

        $this->assertDatabaseCount('enrollments', 0);
    }

    public function test_the_eleventh_attempt_in_a_minute_is_stopped(): void
    {
        $this->signInAsStudent();

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->post(route('my-subjects.store'), ['join_code' => 'ZZZZZZ'])->assertSessionHasErrors('join_code');
        }

        $this->post(route('my-subjects.store'), ['join_code' => 'ZZZZZZ'])->assertStatus(429);
    }
}
