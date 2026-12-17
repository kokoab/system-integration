<?php

namespace Tests\Feature\Subjects;

use App\Models\Enrollment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TeacherSubjectsTest extends TestCase
{
    public function test_a_teacher_sees_only_their_own_subjects(): void
    {
        $teacher = $this->signInAsTeacher();
        Subject::factory()->for($teacher, 'teacher')->create(['title' => 'Networking 1']);
        Subject::factory()->create(['title' => 'Someone Elses Subject']);

        $this->get(route('subjects.index'))
            ->assertOk()
            ->assertSee('Networking 1')
            ->assertDontSee('Someone Elses Subject');
    }

    public function test_the_list_shows_code_join_code_students_and_graded(): void
    {
        $teacher = $this->signInAsTeacher();
        $subject = Subject::factory()->for($teacher, 'teacher')->create(['code' => 'IT 221', 'title' => 'Networking 1', 'join_code' => 'K7P2QX']);
        Enrollment::factory()->count(3)->for($subject)->create();
        Enrollment::factory()->count(2)->for($subject)->graded('1.50')->create();
        // Another teacher's students must not count toward this subject.
        Enrollment::factory()->count(4)->create();

        $this->get(route('subjects.index'))
            ->assertSeeInOrder(['Networking 1', 'IT 221', 'K7P2QX', '5', '2 of 5'])
            ->assertSee(route('subjects.show', $subject), false);
    }

    public function test_the_list_is_sorted_by_title(): void
    {
        $teacher = $this->signInAsTeacher();
        Subject::factory()->for($teacher, 'teacher')->create(['title' => 'System Integration']);
        Subject::factory()->for($teacher, 'teacher')->create(['title' => 'Introduction to Computing']);

        $this->get(route('subjects.index'))->assertSeeInOrder(['Introduction to Computing', 'System Integration']);
    }

    public function test_a_teacher_without_subjects_gets_the_empty_state(): void
    {
        $this->signInAsTeacher();

        $this->get(route('subjects.index'))
            ->assertOk()
            ->assertSee('No subjects yet')
            ->assertSee('data-bs-target="#create-subject-dialog"', false);
    }

    public function test_a_teacher_creates_a_subject_with_a_generated_join_code(): void
    {
        $teacher = $this->signInAsTeacher();

        $response = $this->post(route('subjects.store'), ['code' => 'IT 221', 'title' => 'Networking 1']);

        $subject = Subject::sole();
        $response->assertRedirect(route('subjects.show', $subject))->assertSessionHas('status', 'Created IT 221 Networking 1');
        $this->assertSame($teacher->id, $subject->teacher_id);
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{6}$/', $subject->join_code);
    }

    public function test_a_forged_teacher_or_join_code_is_ignored(): void
    {
        $teacher = $this->signInAsTeacher();
        $other = User::factory()->teacher()->create();

        $this->post(route('subjects.store'), ['code' => 'IT 221', 'title' => 'Networking 1', 'teacher_id' => $other->id, 'join_code' => 'AAAAAA']);

        $subject = Subject::sole();
        $this->assertSame($teacher->id, $subject->teacher_id);
        $this->assertNotSame('AAAAAA', $subject->join_code);
    }

    public function test_missing_and_too_long_input_shows_messages_and_creates_nothing(): void
    {
        $this->signInAsTeacher();

        $this->post(route('subjects.store'), [])->assertSessionHasErrors([
            'code' => 'Enter the subject code.',
            'title' => 'Enter the subject title.',
        ]);
        $this->post(route('subjects.store'), ['code' => str_repeat('A', 21), 'title' => str_repeat('B', 151)])->assertSessionHasErrors([
            'code' => 'A subject code has up to 20 characters.',
            'title' => 'A subject title has up to 150 characters.',
        ]);

        $this->assertDatabaseCount('subjects', 0);
    }

    public function test_the_create_dialog_reopens_with_the_messages_after_an_error(): void
    {
        $this->signInAsTeacher();

        $this->from(route('subjects.index'))->post(route('subjects.store'), ['code' => '', 'title' => 'Networking 1']);

        $this->get(route('subjects.index'))
            ->assertSee('data-open-on-load', false)
            ->assertSee('Enter the subject code.')
            ->assertSee('value="Networking 1"', false);
    }

    public function test_the_list_does_not_query_once_per_row(): void
    {
        $teacher = $this->signInAsTeacher();
        Subject::factory()->count(20)->for($teacher, 'teacher')->create()->each(fn (Subject $subject) => Enrollment::factory()->count(2)->for($subject)->graded('1.50')->create());

        DB::enableQueryLog();
        $this->get(route('subjects.index'))->assertOk();

        $this->assertLessThanOrEqual(10, count(DB::getQueryLog()));
    }
}
