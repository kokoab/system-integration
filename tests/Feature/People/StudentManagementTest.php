<?php

namespace Tests\Feature\People;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use App\Services\People\StudentDirectory;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAsAdministrator();
    }

    private function studentNamed(string $name, string $idNumber): Student
    {
        return User::factory()->student()->create(['name' => $name, 'id_number' => $idNumber])->student;
    }

    public function test_the_list_shows_each_student_with_id_course_and_subjects(): void
    {
        $student = $this->studentNamed('Lia Mercado', '2026-01458');
        Enrollment::factory()->count(3)->for($student)->create();

        $this->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('Lia Mercado')
            ->assertSee('2026-01458')
            ->assertSee($student->course->code)
            ->assertSee(route('admin.students.edit', $student), false)
            ->assertViewHas('students', fn ($students) => $students->first()->enrollments_count === 3);
    }

    public function test_each_row_draws_the_student_once_and_links_the_whole_row(): void
    {
        $student = $this->studentNamed('Lia Mercado', '2026-01458');

        $page = $this->get(route('admin.students.index'))->getContent();

        $this->assertSame(1, substr_count($page, 'Lia Mercado'));
        $this->assertSame(1, substr_count($page, route('admin.students.edit', $student)));
        $this->assertStringContainsString('stretched-link', $page);
    }

    public function test_the_list_pages_twenty_at_a_time(): void
    {
        Student::factory()->count(25)->create();

        $this->get(route('admin.students.index'))->assertViewHas('students', fn ($students) => $students->count() === 20 && $students->total() === 25);
        $this->get(route('admin.students.index', ['page' => 2]))->assertViewHas('students', fn ($students) => $students->count() === 5);
    }

    public function test_the_list_costs_the_same_number_of_queries_for_two_students_or_twenty(): void
    {
        Student::factory()->count(2)->create();
        // The first request also loads the permission cache, so measure the second.
        $this->get(route('admin.students.index'))->assertOk();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('admin.students.index'))->assertOk();
        $small = count(DB::getQueryLog());

        Student::factory()->count(18)->create();
        DB::flushQueryLog();
        $this->get(route('admin.students.index'))->assertOk();

        $this->assertSame($small, count(DB::getQueryLog()));
    }

    public function test_search_finds_a_student_by_name_or_student_id_in_any_case(): void
    {
        $this->studentNamed('Lia Mercado', '2026-01458');
        $this->studentNamed('Rey Uy', '2026-01460');

        $this->get(route('admin.students.index', ['search' => 'mercado']))
            ->assertSee('Lia Mercado')
            ->assertDontSee('Rey Uy');
        $this->get(route('admin.students.index', ['search' => '01460']))
            ->assertSee('Rey Uy')
            ->assertDontSee('Lia Mercado');
    }

    public function test_search_ignores_teachers(): void
    {
        User::factory()->teacher()->create(['name' => 'Mercado Teacher', 'id_number' => 'T-5000']);
        $this->studentNamed('Lia Mercado', '2026-01458');

        $this->get(route('admin.students.index', ['search' => 'Teacher']))->assertDontSee('Mercado Teacher');
    }

    public function test_percent_and_underscore_in_a_search_mean_themselves(): void
    {
        $this->studentNamed('Lia Mercado', '2026-01458');
        $this->studentNamed('50% Cruz', '2026-01459');
        $this->studentNamed('Ana_Cruz', '2026-01460');
        $this->studentNamed('Anax Cruz', '2026-01461');

        $this->get(route('admin.students.index', ['search' => '50%']))
            ->assertSee('50% Cruz')
            ->assertDontSee('Lia Mercado');
        $this->get(route('admin.students.index', ['search' => '%']))
            ->assertSee('50% Cruz')
            ->assertDontSee('Lia Mercado')
            ->assertDontSee('Anax Cruz');
        $this->get(route('admin.students.index', ['search' => 'Ana_']))
            ->assertSee('Ana_Cruz')
            ->assertDontSee('Anax Cruz');
    }

    public function test_hostile_search_input_gives_no_results_not_an_error(): void
    {
        $this->studentNamed('Lia Mercado', '2026-01458');

        $this->get(route('admin.students.index', ['search' => "' OR 1=1 --"]))->assertOk()->assertDontSee('Lia Mercado');
        $this->get(route('admin.students.index', ['search' => ['x']]))->assertOk();
    }

    public function test_the_empty_and_no_results_states_say_what_happened(): void
    {
        $this->get(route('admin.students.index'))->assertOk()->assertSee('No students yet');

        $this->studentNamed('Lia Mercado', '2026-01458');
        $this->get(route('admin.students.index', ['search' => 'mercadoo']))
            ->assertOk()
            ->assertSee('No students match')
            ->assertSee('mercadoo')
            ->assertSee('Clear search')
            ->assertViewHas('studentCount', 1);
    }

    public function test_a_page_past_the_end_does_not_say_there_are_no_students(): void
    {
        Student::factory()->count(3)->create();

        $this->get(route('admin.students.index', ['page' => 99]))
            ->assertOk()
            ->assertDontSee('No students yet')
            ->assertSee('No students on this page')
            ->assertSee('Go to the first page');
    }

    public function test_the_search_word_is_escaped_in_the_page(): void
    {
        $this->get(route('admin.students.index', ['search' => '<script>alert(1)</script>']))
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_the_edit_page_shows_the_current_values_and_every_course(): void
    {
        $student = $this->studentNamed('Lia Mercado', '2026-01458');

        $this->get(route('admin.students.edit', $student))
            ->assertOk()
            ->assertSee('Edit student')
            ->assertSee('Lia Mercado')
            ->assertSee('2026-01458')
            ->assertSee('Bachelor of Secondary Education');
    }

    public function test_the_administrator_changes_name_student_id_and_course(): void
    {
        $student = $this->studentNamed('Lia Mercado', '2026-01458');
        $course = Course::query()->where('id', '!=', $student->course_id)->firstOrFail();

        $this->put(route('admin.students.update', $student), [
            'name' => 'Lia Santos Mercado',
            'id_number' => '2026-09999',
            'course_id' => $course->id,
        ])->assertRedirect(route('admin.students.index'))
            ->assertSessionHas('status', 'Student saved.');

        $student->refresh()->load('user');
        $this->assertSame('Lia Santos Mercado', $student->user->name);
        $this->assertSame('2026-09999', $student->user->id_number);
        $this->assertSame($course->id, $student->course_id);
    }

    public function test_a_student_can_keep_their_own_id_but_not_take_another_students(): void
    {
        $student = $this->studentNamed('Lia Mercado', '2026-01458');
        $this->studentNamed('Rey Uy', '2026-01460');
        $course = $student->course_id;

        $this->put(route('admin.students.update', $student), ['name' => 'Lia M.', 'id_number' => '2026-01458', 'course_id' => $course])
            ->assertSessionHasNoErrors();

        $this->put(route('admin.students.update', $student), ['name' => 'Lia M.', 'id_number' => '2026-01460', 'course_id' => $course])
            ->assertSessionHasErrors(['id_number' => 'This student ID is already used.']);

        $this->assertSame('2026-01458', $student->fresh()->user->id_number);
    }

    public function test_the_student_id_keeps_the_year_dash_five_digits_format(): void
    {
        $student = $this->studentNamed('Lia Mercado', '2026-01458');

        $this->put(route('admin.students.update', $student), ['name' => 'Lia M.', 'id_number' => '2026-1458', 'course_id' => $student->course_id])
            ->assertSessionHasErrors(['id_number' => 'Use the format 2026-01458.']);

        $this->assertSame('2026-01458', $student->fresh()->user->id_number);
    }

    public function test_a_list_of_courses_is_refused_with_a_message_not_an_error(): void
    {
        $student = $this->studentNamed('Lia Mercado', '2026-01458');

        $this->put(route('admin.students.update', $student), ['name' => 'Changed', 'id_number' => '2026-01458', 'course_id' => [$student->course_id]])
            ->assertSessionHasErrors(['course_id' => 'Choose a course.']);

        $this->assertSame('Lia Mercado', $student->fresh()->user->name);
    }

    public function test_every_error_message_says_what_to_do_and_nothing_is_saved(): void
    {
        $student = $this->studentNamed('Lia Mercado', '2026-01458');

        $this->put(route('admin.students.update', $student), [])
            ->assertSessionHasErrors([
                'name' => 'Enter the full name.',
                'id_number' => 'Enter the student ID.',
                'course_id' => 'Choose a course.',
            ]);
        $this->put(route('admin.students.update', $student), ['name' => 'X', 'id_number' => '1', 'course_id' => 9999])
            ->assertSessionHasErrors(['course_id' => 'Choose a course.']);

        $this->assertSame('Lia Mercado', $student->fresh()->user->name);
    }

    public function test_posting_a_role_or_password_changes_neither(): void
    {
        $student = $this->studentNamed('Lia Mercado', '2026-01458');
        $password = $student->user->password;

        $this->put(route('admin.students.update', $student), [
            'name' => 'Lia M.',
            'id_number' => '2026-01458',
            'course_id' => $student->course_id,
            'role' => 'administrator',
            'password' => 'hijacked-1',
            'user_id' => 1,
        ]);

        $user = $student->fresh()->user;
        $this->assertSame(['student'], $user->getRoleNames()->all());
        $this->assertSame($password, $user->password);
        $this->assertSame($user->id, $student->fresh()->user_id);
    }

    public function test_the_account_and_the_course_are_saved_together_or_not_at_all(): void
    {
        $student = $this->studentNamed('Lia Mercado', '2026-01458');

        try {
            app(StudentDirectory::class)->update($student, ['name' => 'Changed', 'id_number' => '2026-01458', 'course_id' => 9999]);
            $this->fail('A missing course must stop the change.');
        } catch (QueryException) {
            // Expected: the foreign key refuses the course.
        }

        $this->assertSame('Lia Mercado', $student->fresh()->user->name);
    }

    public function test_teachers_and_students_cannot_edit_students(): void
    {
        $student = $this->studentNamed('Lia Mercado', '2026-01458');
        $payload = ['name' => 'Hacked', 'id_number' => '2026-01458', 'course_id' => $student->course_id];

        foreach (['signInAsStudent', 'signInAsTeacher'] as $signIn) {
            $this->{$signIn}();
            $this->get(route('admin.students.index'))->assertForbidden();
            $this->put(route('admin.students.update', $student), $payload)->assertForbidden();
        }

        $this->assertSame('Lia Mercado', $student->fresh()->user->name);
    }
}
