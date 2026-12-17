<?php

namespace Tests\Feature\Foundation;

use App\Enums\Permission;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use RuntimeException;
use Tests\TestCase;

class SeederTest extends TestCase
{
    public function test_the_full_seed_gives_a_ready_demo(): void
    {
        config(['sis.administrator.password' => 'test-admin-password']);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(4, Course::count());
        $administrator = User::where('id_number', config('sis.administrator.id_number'))->firstOrFail();
        $this->assertTrue($administrator->can(Permission::ViewStudents->value));
        $this->assertFalse($administrator->can(Permission::EnterGrades->value));
        $this->assertSame(185, Enrollment::whereNotNull('grade')->count());
        // Every join code uses only the configured alphabet (no 0, O, 1 or I).
        $alphabet = preg_quote(config('sis.join_code.alphabet'), '/');
        foreach (Subject::pluck('join_code') as $joinCode) {
            $this->assertMatchesRegularExpression("/^[{$alphabet}]{6}$/", $joinCode);
        }

        // The build plan's test data: an empty subject and a class of 45.
        $this->assertTrue(Subject::doesntHave('enrollments')->exists());
        $this->assertSame(45, Subject::withCount('enrollments')->get()->max('enrollments_count'));
        $this->assertTrue(User::where('id_number', '2026-01458')->firstOrFail()->can(Permission::JoinSubject->value));
    }

    public function test_seeding_stops_without_an_administrator_password(): void
    {
        config(['sis.administrator.password' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Set ADMIN_PASSWORD in .env before seeding.');

        $this->seed(DatabaseSeeder::class);
    }

    public function test_each_role_holds_only_its_own_permissions(): void
    {
        $expected = [
            'student' => [Permission::ViewOwnSubjects, Permission::JoinSubject, Permission::EditOwnProfile],
            'teacher' => [Permission::ManageOwnSubjects, Permission::EnterGrades],
            'administrator' => [Permission::ViewAllSubjects, Permission::ViewAllGrades, Permission::ViewStudents, Permission::EditStudents, Permission::ViewTeachers, Permission::AddTeachers],
        ];

        foreach ($expected as $role => $permissions) {
            $user = User::factory()->{$role}()->create();

            foreach (Permission::cases() as $permission) {
                $this->assertSame(in_array($permission, $permissions, true), $user->can($permission->value), "{$role}: {$permission->value}");
            }
        }
    }
}
