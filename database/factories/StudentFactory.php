<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Student> */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            // Courses are a fixed list from CourseSeeder.
            'course_id' => fn () => Course::query()->inRandomOrder()->value('id'),
        ];
    }
}
