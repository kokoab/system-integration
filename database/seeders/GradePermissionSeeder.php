<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Enums\Role;

class GradePermissionSeeder extends PermissionSeeder
{
    protected function permissions(): array
    {
        return [
            [Permission::EnterGrades, [Role::Teacher]],
            [Permission::ViewAllGrades, [Role::Administrator]],
        ];
    }
}
