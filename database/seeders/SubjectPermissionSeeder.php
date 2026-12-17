<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Enums\Role;

class SubjectPermissionSeeder extends PermissionSeeder
{
    protected function permissions(): array
    {
        return [
            ...self::grant(Permission::ViewOwnSubjects, [Role::Student]),
            ...self::grant(Permission::JoinSubject, [Role::Student]),
            ...self::grant(Permission::ManageOwnSubjects, [Role::Teacher]),
            ...self::grant(Permission::ViewAllSubjects, [Role::Administrator]),
        ];
    }
}
