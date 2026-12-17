<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Enums\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

// Base for the per-feature permission seeders. Each one lists its permissions
// and the roles that hold them. Safe to run again.
abstract class PermissionSeeder extends Seeder
{
    /** @return array<string, list<Role>> permission name => roles */
    abstract protected function permissions(): array;

    public function run(): void
    {
        foreach ($this->permissions() as $name => $roles) {
            $permission = PermissionModel::findOrCreate($name);

            foreach ($roles as $role) {
                RoleModel::findByName($role->value)->givePermissionTo($permission);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @param  list<Role>  $roles
     * @return array<string, list<Role>>
     */
    protected static function grant(Permission $permission, array $roles): array
    {
        return [$permission->value => $roles];
    }
}
