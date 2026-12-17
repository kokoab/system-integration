<?php

namespace Tests;

use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    // Every test starts with roles, permissions and courses.
    protected bool $seed = true;

    protected string $seeder = ReferenceDataSeeder::class;

    protected function signInAsStudent(): User
    {
        return $this->signIn(User::factory()->student()->create());
    }

    protected function signInAsTeacher(): User
    {
        return $this->signIn(User::factory()->teacher()->create());
    }

    protected function signInAsAdministrator(): User
    {
        return $this->signIn(User::factory()->administrator()->create());
    }

    protected function signIn(User $user): User
    {
        $this->actingAs($user);

        return $user;
    }
}
