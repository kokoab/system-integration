<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Enums\Role;

class SubjectPermissionSeeder extends PermissionSeeder
{
    protected function permissions(): array
    {
        return [
            [Permission::ViewOwnSubjects, [Role::Student]],
            [Permission::JoinSubject, [Role::Student]],
            [Permission::ManageOwnSubjects, [Role::Teacher]],
            [Permission::ViewAllSubjects, [Role::Administrator]],
        ];
    }
}
