<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            // Random IDs stay out of the ranges that tests and demo data use on purpose
            // (T-1xxx, 2026-xxxxx), so they never collide with a fixed ID.
            'id_number' => fake()->unique()->numerify('T-9###'),
            'name' => fake()->name(),
            'password' => static::$password ??= Hash::make('password'),
        ];
    }

    public function student(): static
    {
        return $this->state(fn () => ['id_number' => fake()->unique()->numerify('2099-#####')])
            ->afterCreating(function (User $user) {
                $user->assignRole(Role::Student->value);
                Student::factory()->for($user)->create();
            });
    }

    public function teacher(): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole(Role::Teacher->value));
    }

    public function administrator(): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole(Role::Administrator->value));
    }
}
