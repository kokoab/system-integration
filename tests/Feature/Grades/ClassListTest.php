<?php

namespace Tests\Feature\Grades;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClassListTest extends TestCase
{
    private function subjectWithStudents(User $teacher, int $count): Subject
    {
        $subject = Subject::factory()->for($teacher, 'teacher')->create(['code' => 'IT 221', 'title' => 'Networking 1']);
        $course = Course::query()->firstOrFail();

        Student::factory()->count($count)->for($course)->create()
            ->each(fn (Student $student) => Enrollment::factory()->for($subject)->for($student)->create());

        return $subject;
    }

    private function queriesFor(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($url)->assertOk();

        return count(DB::getQueryLog());
    }

    public function test_the_teacher_sees_the_header_roster_and_save_button(): void
    {
        $teacher = $this->signInAsTeacher();
        $subject = $this->subjectWithStudents($teacher, 2);
        $student = $subject->enrollments()->firstOrFail()->student->user;

        $this->get(route('subjects.show', $subject))
            ->assertOk()
            ->assertSeeText('IT 221 Networking 1')
            ->assertSeeText($subject->join_code)
            ->assertSeeText('Save grades')
            ->assertSee('data-filter', false)
            ->assertSee('data-search=', false)
            ->assertSee(route('subjects.index'), false)
            ->assertSeeText($student->name)
            ->assertSeeText($student->id_number)
            ->assertSee('name="grades['.$subject->enrollments()->firstOrFail()->id.']"', false);
    }

    public function test_the_roster_is_sorted_by_student_name(): void
    {
        $teacher = $this->signInAsTeacher();
        $subject = Subject::factory()->for($teacher, 'teacher')->create();
        foreach (['Zoe Zamora', 'Abel Abad', 'Mara Mendoza'] as $name) {
            $user = User::factory()->student()->create(['name' => $name]);
            Enrollment::factory()->for($subject)->for($user->student)->create();
        }

        $this->get(route('subjects.show', $subject))->assertSeeInOrder(['Abel Abad', 'Mara Mendoza', 'Zoe Zamora']);
    }

    public function test_a_class_with_no_students_shows_the_join_code_to_share(): void
    {
        $teacher = $this->signInAsTeacher();
        $subject = Subject::factory()->for($teacher, 'teacher')->create();

        $this->get(route('subjects.show', $subject))
            ->assertOk()
            ->assertSeeText('No students yet')
            ->assertSeeText($subject->join_code)
            ->assertDontSee('grades-form', false)
            ->assertDontSee('class="grade-input"', false);
    }

    public function test_posted_grades_show_in_the_field_and_empty_ones_are_blank(): void
    {
        $teacher = $this->signInAsTeacher();
        $subject = Subject::factory()->for($teacher, 'teacher')->create();
        $posted = Enrollment::factory()->for($subject)->graded('1.75')->create();
        $empty = Enrollment::factory()->for($subject)->create();

        $this->get(route('subjects.show', $subject))
            ->assertSee('name="grades['.$posted->id.']" id="grade-'.md5("grades[{$posted->id}]").'" value="1.75"', false)
            ->assertSee('name="grades['.$empty->id.']" id="grade-'.md5("grades[{$empty->id}]").'" value=""', false);
    }

    public function test_the_class_list_runs_the_same_number_of_queries_for_any_class_size(): void
    {
        $teacher = $this->signInAsTeacher();
        $small = $this->subjectWithStudents($teacher, 3);
        $large = $this->subjectWithStudents($teacher, 45);

        $this->get(route('subjects.show', $small))->assertOk(); // fills the permission cache, which is not about class size
        $smallQueries = $this->queriesFor(route('subjects.show', $small));
        $largeQueries = $this->queriesFor(route('subjects.show', $large));

        $this->assertSame($smallQueries, $largeQueries);
        $this->assertLessThanOrEqual(12, $largeQueries);
        $this->get(route('subjects.show', $large))->assertSeeText($large->enrollments()->firstOrFail()->student->user->name);
    }

    public function test_the_whole_class_is_on_one_page_without_paging(): void
    {
        $teacher = $this->signInAsTeacher();
        $subject = $this->subjectWithStudents($teacher, 45);

        $this->assertSame(45, substr_count($this->get(route('subjects.show', $subject))->getContent(), 'class="grade-input"'));
    }

    public function test_the_administrator_sees_a_read_only_list_with_the_teacher(): void
    {
        $teacher = User::factory()->teacher()->create(['name' => 'Rosa Villanueva']);
        $subject = $this->subjectWithStudents($teacher, 2);
        $subject->enrollments()->firstOrFail()->forceFill(['grade' => '1.50'])->save();
        $this->signInAsAdministrator();

        $this->get(route('admin.subjects.show', $subject))
            ->assertOk()
            ->assertSeeText('IT 221 Networking 1')
            ->assertSeeText('Rosa Villanueva')
            ->assertSeeText($subject->join_code)
            ->assertSeeText('1.50')
            ->assertSeeText('Not yet')
            ->assertSee('data-filter', false)
            ->assertSee(route('admin.subjects.index'), false)
            ->assertDontSee('<input type="text"', false)
            ->assertDontSeeText('Save grades')
            ->assertDontSee('grades-form', false);
    }

    public function test_the_administrator_list_runs_a_fixed_number_of_queries(): void
    {
        $teacher = User::factory()->teacher()->create();
        $small = $this->subjectWithStudents($teacher, 3);
        $large = $this->subjectWithStudents($teacher, 45);
        $this->signInAsAdministrator();

        $this->get(route('admin.subjects.show', $small))->assertOk(); // fills the permission cache
        $this->assertSame(
            $this->queriesFor(route('admin.subjects.show', $small)),
            $this->queriesFor(route('admin.subjects.show', $large)),
        );
    }

    public function test_the_administrator_cannot_open_the_teachers_page(): void
    {
        $subject = $this->subjectWithStudents(User::factory()->teacher()->create(), 1);
        $this->signInAsAdministrator();

        $this->get(route('subjects.show', $subject))->assertForbidden();
    }
}
