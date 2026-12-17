<?php

namespace Tests\Feature\Subjects;

use App\Models\Enrollment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MySubjectsTest extends TestCase
{
    public function test_a_student_sees_their_subjects_by_title_with_code_teacher_and_grade(): void
    {
        $student = $this->signInAsStudent();
        $teacher = User::factory()->teacher()->create(['name' => 'Ana Soriano']);
        $ethics = Subject::factory()->for($teacher, 'teacher')->create(['code' => 'GE 108', 'title' => 'Ethics']);
        $networking = Subject::factory()->for($teacher, 'teacher')->create(['code' => 'IT 221', 'title' => 'Networking 1']);
        Enrollment::factory()->for($student->student)->for($networking)->graded('1.75')->create();
        Enrollment::factory()->for($student->student)->for($ethics)->create();

        $this->get(route('my-subjects.index'))
            ->assertOk()
            ->assertSeeInOrder(['Ethics', 'GE 108', 'Networking 1', 'IT 221'])
            ->assertSee('Ana Soriano')
            ->assertSee('1.75')
            ->assertSee('Not yet');
    }

    public function test_a_student_sees_only_their_own_grades(): void
    {
        $student = $this->signInAsStudent();
        $classmate = User::factory()->student()->create(['name' => 'Rey Uy']);
        $subject = Subject::factory()->create(['title' => 'Ethics']);
        Enrollment::factory()->for($student->student)->for($subject)->graded('2.25')->create();
        Enrollment::factory()->for($classmate->student)->for($subject)->graded('1.00')->create();
        $private = Subject::factory()->create(['title' => 'Capstone Project 1']);
        Enrollment::factory()->for($classmate->student)->for($private)->graded('1.25')->create();

        $this->get(route('my-subjects.index'))
            ->assertSee('2.25')
            ->assertDontSee('1.00')
            ->assertDontSee('Capstone Project 1')
            ->assertDontSee('Rey Uy');
    }

    public function test_a_student_without_subjects_gets_the_empty_state_with_the_join_action(): void
    {
        $this->signInAsStudent();

        $this->get(route('my-subjects.index'))
            ->assertOk()
            ->assertSee('No subjects yet')
            ->assertSee('data-bs-target="#join-dialog"', false);
    }

    public function test_the_join_dialog_opens_from_the_link_and_after_an_error_but_not_otherwise(): void
    {
        $this->signInAsStudent();

        $this->get(route('my-subjects.index'))->assertDontSee('data-open-on-load', false);
        $this->get(route('my-subjects.index', ['join' => 1]))->assertSee('data-open-on-load', false);

        $this->from(route('my-subjects.index'))->post(route('my-subjects.store'), ['join_code' => 'ZZZZZZ']);
        $this->get(route('my-subjects.index'))
            ->assertSee('data-open-on-load', false)
            ->assertSee('No subject has this join code.')
            ->assertSee('value="ZZZZZZ"', false);
    }

    public function test_the_list_does_not_query_once_per_row(): void
    {
        $student = $this->signInAsStudent();
        Enrollment::factory()->count(8)->for($student->student)->create();

        DB::enableQueryLog();
        $this->get(route('my-subjects.index'))->assertOk();
        $queries = count(DB::getQueryLog());

        $this->assertLessThanOrEqual(10, $queries);
    }
}
