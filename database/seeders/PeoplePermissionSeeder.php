<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Enums\Role;

class PeoplePermissionSeeder extends PermissionSeeder
{
    protected function permissions(): array
    {
        return [
            [Permission::ViewStudents, [Role::Administrator]],
            [Permission::EditStudents, [Role::Administrator]],
            [Permission::ViewTeachers, [Role::Administrator]],
            [Permission::AddTeachers, [Role::Administrator]],
        ];
    }
}
