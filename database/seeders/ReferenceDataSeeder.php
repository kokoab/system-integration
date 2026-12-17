<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

// Data every installation needs: roles, permissions and courses. Tests use this too.
class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            SubjectPermissionSeeder::class,
            GradePermissionSeeder::class,
            ProfilePermissionSeeder::class,
            PeoplePermissionSeeder::class,
            CourseSeeder::class,
        ]);
    }
}
