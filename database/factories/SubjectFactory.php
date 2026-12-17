<?php

namespace Database\Factories;

use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Subject> */
class SubjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'teacher_id' => User::factory()->teacher(),
            'code' => fake()->bothify('IT ###'),
            'title' => fake()->words(3, true),
            'join_code' => fake()->unique()->regexify('[A-HJ-NP-Z2-9]{6}'),
        ];
    }
}
