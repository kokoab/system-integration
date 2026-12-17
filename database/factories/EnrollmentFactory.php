<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Enrollment> */
class EnrollmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'subject_id' => Subject::factory(),
            'student_id' => Student::factory(),
        ];
    }

    public function graded(string $grade = '1.75'): static
    {
        return $this->afterCreating(fn (Enrollment $enrollment) => $enrollment->forceFill(['grade' => $grade])->save());
    }
}
