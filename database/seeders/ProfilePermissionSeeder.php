<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Enums\Role;

class ProfilePermissionSeeder extends PermissionSeeder
{
    protected function permissions(): array
    {
        return [
            [Permission::EditOwnProfile, [Role::Student]],
        ];
    }
}
