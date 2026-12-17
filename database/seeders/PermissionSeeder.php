<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Enums\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

// Base for the per-feature permission seeders, as in SIS Projects: each feature
// lists its permissions and the roles that hold them. Safe to run again.
abstract class PermissionSeeder extends Seeder
{
    /** @return list<array{Permission, list<Role>}> each permission with the roles that hold it */
    abstract protected function permissions(): array;

    public function run(): void
    {
        foreach ($this->permissions() as [$permission, $roles]) {
            $model = PermissionModel::findOrCreate($permission->value);

            foreach ($roles as $role) {
                RoleModel::findByName($role->value)->givePermissionTo($model);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
