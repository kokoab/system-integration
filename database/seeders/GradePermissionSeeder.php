<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Enums\Role;

class GradePermissionSeeder extends PermissionSeeder
{
    protected function permissions(): array
    {
        return [
            ...self::grant(Permission::EnterGrades, [Role::Teacher]),
            ...self::grant(Permission::ViewAllGrades, [Role::Administrator]),
        ];
    }
}
