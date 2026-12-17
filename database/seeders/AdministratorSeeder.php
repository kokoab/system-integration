<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

// The first administrator. Its password comes from ADMIN_PASSWORD in .env, never from the code.
class AdministratorSeeder extends Seeder
{
    public function run(): void
    {
        $settings = config('sis.administrator');

        if (blank($settings['password'])) {
            throw new RuntimeException('Set ADMIN_PASSWORD in .env before seeding.');
        }

        $administrator = User::updateOrCreate(
            ['id_number' => $settings['id_number']],
            ['name' => $settings['name'], 'password' => $settings['password']],
        );

        $administrator->syncRoles([Role::Administrator->value]);
    }
}
