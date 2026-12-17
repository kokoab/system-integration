<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Enums\Role;

class PeoplePermissionSeeder extends PermissionSeeder
{
    protected function permissions(): array
    {
        return [
            ...self::grant(Permission::ViewStudents, [Role::Administrator]),
            ...self::grant(Permission::EditStudents, [Role::Administrator]),
            ...self::grant(Permission::ViewTeachers, [Role::Administrator]),
            ...self::grant(Permission::AddTeachers, [Role::Administrator]),
        ];
    }
}
