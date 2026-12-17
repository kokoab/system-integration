<?php

namespace Tests\Feature\Subjects;

use App\Models\Enrollment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminSubjectsTest extends TestCase
{
    public function test_an_administrator_sees_every_subject_with_teacher_students_and_graded(): void
    {
        $this->signInAsAdministrator();
        $teacher = User::factory()->teacher()->create(['name' => 'Ana Soriano']);
        $subject = Subject::factory()->for($teacher, 'teacher')->create(['code' => 'GE 105', 'title' => 'Art Appreciation']);
        Enrollment::factory()->count(3)->for($subject)->create();
        Enrollment::factory()->for($subject)->graded('1.00')->create();
        $other = Subject::factory()->create(['title' => 'Capstone Project 1']);
        Enrollment::factory()->count(7)->for($other)->graded('2.00')->create();

        $this->get(route('admin.subjects.index'))
            ->assertOk()
            ->assertSeeInOrder(['Art Appreciation', 'GE 105', 'Ana Soriano', '4', '1 of 4', 'Capstone Project 1', '7', '7 of 7'])
            ->assertSee(route('admin.subjects.show', $subject), false);
    }

    public function test_the_list_pages_twenty_at_a_time_and_counts_all_subjects(): void
    {
        $this->signInAsAdministrator();
        foreach (range(1, 45) as $number) {
            Subject::factory()->create(['title' => sprintf('Subject %02d', $number)]);
        }

        $this->get(route('admin.subjects.index'))
            ->assertSee('Subject 20')
            ->assertDontSee('Subject 21')
            ->assertSee('1 to 20 of 45');
        $this->get(route('admin.subjects.index', ['page' => 3]))
            ->assertSee('Subject 45')
            ->assertDontSee('Subject 40');
    }

    public function test_search_finds_by_code_title_or_teacher(): void
    {
        $this->signInAsAdministrator();
        $teacher = User::factory()->teacher()->create(['name' => 'Paolo Guevarra']);
        Subject::factory()->create(['code' => 'IT 311', 'title' => 'System Integration']);
        Subject::factory()->create(['code' => 'GE 108', 'title' => 'Ethics']);
        Subject::factory()->for($teacher, 'teacher')->create(['code' => 'ED 314', 'title' => 'Literacies']);

        $this->get(route('admin.subjects.index', ['search' => 'IT 311']))->assertSee('System Integration')->assertDontSee('Ethics');
        $this->get(route('admin.subjects.index', ['search' => 'ethic']))->assertSee('Ethics')->assertDontSee('Literacies');
        $this->get(route('admin.subjects.index', ['search' => 'guevarra']))->assertSee('Literacies')->assertDontSee('Ethics');
    }

    public function test_a_search_without_matches_says_so_and_offers_to_clear_it(): void
    {
        $this->signInAsAdministrator();
        Subject::factory()->count(2)->create();

        $this->get(route('admin.subjects.index', ['search' => 'robotics']))
            ->assertOk()
            ->assertSee('No subjects match “robotics”', false)
            ->assertSee('Clear search')
            ->assertSee('Subjects')
            ->assertSee('>2<', false);
    }

    public function test_no_subjects_at_all_gets_the_empty_state(): void
    {
        $this->signInAsAdministrator();

        $this->get(route('admin.subjects.index'))->assertOk()->assertSee('No subjects yet')->assertDontSee('Clear search');
    }

    public function test_an_array_search_does_not_break_the_page(): void
    {
        $this->signInAsAdministrator();
        Subject::factory()->create(['title' => 'Ethics']);

        $this->get('/admin/subjects?search[]=x')->assertOk()->assertSee('Ethics');
    }

    public function test_the_list_is_read_only(): void
    {
        $this->signInAsAdministrator();
        Subject::factory()->create();

        $this->get(route('admin.subjects.index'))->assertDontSee('Create subject')->assertDontSee(route('subjects.store'), false);
    }

    public function test_a_percent_sign_in_the_search_means_itself(): void
    {
        $this->signInAsAdministrator();
        Subject::factory()->create(['code' => 'IT 100', 'title' => '100% Effort']);
        Subject::factory()->create(['code' => 'GE%1', 'title' => 'Plain Title']);
        Subject::factory()->for(User::factory()->teacher()->create(['name' => '50% Teacher']), 'teacher')->create(['code' => 'ED 1', 'title' => 'Other Course']);
        Subject::factory()->create(['code' => 'GE 108', 'title' => 'Ethics']);

        $this->get(route('admin.subjects.index', ['search' => '%']))
            ->assertSee('100% Effort')
            ->assertSee('Plain Title')
            ->assertSee('Other Course')
            ->assertDontSee('Ethics');
    }

    public function test_an_underscore_in_the_search_means_itself(): void
    {
        $this->signInAsAdministrator();
        Subject::factory()->create(['code' => 'IT 100', 'title' => 'Ethics']);

        $this->get(route('admin.subjects.index', ['search' => '_thics']))->assertSee('No subjects match');
    }

    public function test_the_header_counts_every_subject_while_a_search_narrows_the_list(): void
    {
        $this->signInAsAdministrator();
        Subject::factory()->count(3)->create();
        Subject::factory()->create(['title' => 'Ethics']);

        $this->get(route('admin.subjects.index', ['search' => 'Ethics']))->assertViewHas('totalSubjects', 4);
    }

    public function test_a_page_past_the_end_is_not_described_as_a_search(): void
    {
        $this->signInAsAdministrator();
        Subject::factory()->count(3)->create();

        $this->get(route('admin.subjects.index', ['page' => 99]))
            ->assertOk()
            ->assertDontSee('No subjects match')
            ->assertDontSee('Clear search');
    }

    public function test_the_list_does_not_query_once_per_row(): void
    {
        $this->signInAsAdministrator();
        Subject::factory()->count(20)->create()->each(fn (Subject $subject) => Enrollment::factory()->count(2)->for($subject)->graded('1.50')->create());

        DB::enableQueryLog();
        $this->get(route('admin.subjects.index'))->assertOk();

        // Fewer than one query per subject: a count or teacher loaded inside the row would give 20 or more.
        $this->assertLessThanOrEqual(10, count(DB::getQueryLog()));
    }
}
