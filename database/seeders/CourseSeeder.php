<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

// The fixed list of courses. Administrators don't manage it.
class CourseSeeder extends Seeder
{
    private const COURSES = [
        'BSIT' => 'BS Information Technology',
        'BSEd' => 'Bachelor of Secondary Education',
        'BEEd' => 'Bachelor of Elementary Education',
        'BSTM' => 'BS Tourism Management',
    ];

    public function run(): void
    {
        foreach (self::COURSES as $code => $name) {
            Course::updateOrCreate(['code' => $code], ['name' => $name]);
        }
    }
}
