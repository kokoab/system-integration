<?php

namespace Tests\Feature\Access;

use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * The route table from docs/tasks/build-plan.md: who may open each page.
 * Written before the features exist, so it fails until each feature is built.
 */
#[Group('access')]
class RouteAccessTest extends TestCase
{
    private const STUDENT_PAGES = ['my-subjects.index', 'profile.edit', 'register.done'];

    private const TEACHER_PAGES = ['subjects.index'];

    private const ADMINISTRATOR_PAGES = ['admin.students.index', 'admin.teachers.index', 'admin.subjects.index'];

    /** @return array<string, array{string, string}> */
    public static function pagesAndRoles(): array
    {
        $cases = [];
        $owners = ['student' => self::STUDENT_PAGES, 'teacher' => self::TEACHER_PAGES, 'administrator' => self::ADMINISTRATOR_PAGES];

        foreach ($owners as $owner => $pages) {
            foreach ($pages as $page) {
                foreach (array_keys($owners) as $role) {
                    $cases["{$page} as {$role}"] = [$page, $role];
                }
            }
        }

        return $cases;
    }

    #[DataProvider('pagesAndRoles')]
    public function test_only_the_owning_role_opens_the_page(string $page, string $role): void
    {
        $this->signIn(User::factory()->{$role}()->create());
        $ownerRole = match (true) {
            in_array($page, self::STUDENT_PAGES, true) => 'student',
            in_array($page, self::TEACHER_PAGES, true) => 'teacher',
            default => 'administrator',
        };

        $this->get(route($page))->assertStatus($role === $ownerRole ? 200 : 403);
    }

    public function test_guests_are_sent_to_sign_in_from_every_signed_in_page(): void
    {
        $subject = Subject::factory()->create();
        $student = Student::factory()->create();
        $pages = [
            ...array_map(fn ($page) => route($page), [...self::STUDENT_PAGES, ...self::TEACHER_PAGES, ...self::ADMINISTRATOR_PAGES]),
            route('subjects.show', $subject),
            route('admin.subjects.show', $subject),
            route('admin.students.edit', $student),
        ];

        foreach ($pages as $url) {
            $this->get($url)->assertRedirect(route('sign-in'));
        }
    }

    public function test_a_teacher_opens_only_their_own_subjects(): void
    {
        $teacher = $this->signInAsTeacher();
        $own = Subject::factory()->for($teacher, 'teacher')->create();
        $someoneElses = Subject::factory()->create();

        $this->get(route('subjects.show', $own))->assertOk();
        $this->get(route('subjects.show', $someoneElses))->assertForbidden();
        $this->put(route('grades.update', $someoneElses), ['grades' => []])->assertForbidden();
    }

    public function test_students_and_administrators_cannot_open_a_teachers_class_list(): void
    {
        $subject = Subject::factory()->create();

        $this->signInAsStudent();
        $this->get(route('subjects.show', $subject))->assertForbidden();

        $this->signInAsAdministrator();
        $this->get(route('subjects.show', $subject))->assertForbidden();
        $this->put(route('grades.update', $subject), ['grades' => []])->assertForbidden();
    }

    public function test_only_administrators_open_the_read_only_class_list_and_student_editing(): void
    {
        $subject = Subject::factory()->create();
        $student = Student::factory()->create();

        $this->signInAsAdministrator();
        $this->get(route('admin.subjects.show', $subject))->assertOk();
        $this->get(route('admin.students.edit', $student))->assertOk();

        foreach (['signInAsStudent', 'signInAsTeacher'] as $signIn) {
            $this->{$signIn}();
            $this->get(route('admin.subjects.show', $subject))->assertForbidden();
            $this->get(route('admin.students.edit', $student))->assertForbidden();
        }
    }

    public function test_guests_open_register_and_signed_in_people_do_not(): void
    {
        $this->get(route('register'))->assertOk();

        $this->signInAsStudent();
        $this->get(route('register'))->assertRedirect(route('home'));
    }
}
