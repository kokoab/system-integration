<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// Invented teachers, students, subjects and grades for the demonstration.
// Every demo account uses the shared password in config('sis.demo_password').
class DemoDataSeeder extends Seeder
{
    private const TEACHERS = [
        'T-1001' => 'Ramon Villanueva',
        'T-1002' => 'Jose Arguelles',
        'T-1003' => 'Marites Dela Peña',
        'T-1004' => 'Carlo Baltazar',
        'T-1005' => 'Ana Soriano',
        'T-1006' => 'Paolo Guevarra',
        'T-1007' => 'Elena Catindig',
    ];

    // code, title, teacher, number of students, how many are graded, join code
    private const SUBJECTS = [
        ['IT 311', 'System Integration and Architecture', 'T-1001', 36, 36, 'K7P2QX'],
        ['IT 221', 'Networking 1', 'T-1001', 41, 27, 'N3TW4K'],
        ['IT 101', 'Introduction to Computing', 'T-1001', 45, 0, 'CMP7VB'],
        ['IT 313', 'Mobile Application Development', 'T-1002', 30, 30, 'MBL8DV'],
        ['IT 411', 'Capstone Project 1', 'T-1002', 34, 12, 'CPS9TN'],
        ['IT 312', 'Information Assurance and Security', 'T-1003', 38, 38, 'SEC4RX'],
        ['IT 314', 'Quantitative Methods', 'T-1004', 32, 32, 'QNT5MZ'],
        ['GE 108', 'Ethics', 'T-1005', 40, 0, 'ETH6CS'],
        ['ED 314', 'Building and Enhancing New Literacies Across the Curriculum', 'T-1006', 28, 10, 'LTR2RY'],
        // Just created: nobody has joined yet.
        ['IT 316', 'Social Issues and Professional Practice in IT', 'T-1002', 0, 0, 'SPP4TQ'],
    ];

    // Lia Mercado's grades tell the story in the designs. Ethics isn't posted yet.
    private const LIA_GRADES = [
        'IT 311' => '1.50',
        'IT 312' => '1.75',
        'IT 313' => '1.25',
        'IT 314' => '2.25',
        'GE 108' => null,
    ];

    private const FIRST_NAMES = [
        'Jerome', 'Carlo', 'Patricia Mae', 'Vincent', 'Trisha', 'Maria Theresa', 'Nico', 'John Paul',
        'Shaira', 'Miguel', 'Kimberly', 'Rafael', 'Lorraine', 'Francine', 'Joshua', 'Angelica',
        'Kristine Joy', 'Mark Anthony', 'Bea', 'Christian', 'Hannah Grace', 'Paolo', 'Jasmine', 'Gabriel',
    ];

    private const LAST_NAMES = [
        'Abad', 'Abueva', 'Arceo', 'Balagtas', 'Cabrera', 'Del Rosario', 'Dimayuga', 'Enriquez',
        'Fajardo', 'Gatdula', 'Hizon', 'Ignacio', 'Jacinto', 'Laurente', 'Pangilinan', 'Dimaculangan',
        'Salazar', 'Delos Reyes', 'Ocampo', 'Tolentino', 'Bautista', 'Navarro', 'Santiago', 'Rivera',
    ];

    private const GRADES = ['1.00', '1.25', '1.50', '1.75', '2.00', '2.25', '2.50', '2.75', '3.00', '5.00'];

    private const STUDENT_COUNT = 120;

    private string $passwordHash;

    public function run(): void
    {
        // Hash once: hashing every account separately would make seeding slow.
        $this->passwordHash = Hash::make(config('sis.demo_password'));
        mt_srand(2026);

        $teachers = $this->createTeachers();
        $students = $this->createStudents();
        $this->createSubjectsWithEnrollments($teachers, $students);
    }

    /** @return array<string, User> keyed by employee ID */
    private function createTeachers(): array
    {
        $teachers = [];

        foreach (self::TEACHERS as $idNumber => $name) {
            $teachers[$idNumber] = $this->createUser($idNumber, $name, Role::Teacher);
        }

        return $teachers;
    }

    /** @return list<Student> Lia Mercado first, then everyone else */
    private function createStudents(): array
    {
        $courseIds = Course::query()->pluck('id', 'code');

        $students = [
            $this->createStudent('2026-01458', 'Lia Mercado', $courseIds['BSIT']),
            $this->createStudent('2026-01463', 'Maria Cristina Evangelista-Villanueva', $courseIds['BSIT']),
        ];

        for ($number = 1; count($students) < self::STUDENT_COUNT; $number++) {
            $name = $this->demoName($number);

            $students[] = $this->createStudent(
                sprintf('2026-%05d', 1300 + $number),
                $name,
                $courseIds->values()[$number % $courseIds->count()],
            );
        }

        // One student who has just registered and joined nothing: Rey Uy.
        $this->createStudent('2026-01499', 'Rey Uy', $courseIds['BSTM']);

        return $students;
    }

    /**
     * @param  array<string, User>  $teachers
     * @param  list<Student>  $students
     */
    private function createSubjectsWithEnrollments(array $teachers, array $students): void
    {
        [$lia, $others] = [$students[0], array_slice($students, 1)];

        foreach (self::SUBJECTS as [$code, $title, $teacherId, $studentCount, $gradedCount, $joinCode]) {
            $subject = Subject::create([
                'teacher_id' => $teachers[$teacherId]->id,
                'code' => $code,
                'title' => $title,
                'join_code' => $joinCode,
            ]);

            $classList = array_slice($this->shuffled($others), 0, $studentCount);

            if (array_key_exists($code, self::LIA_GRADES)) {
                $classList[0] = $lia;
            }

            foreach ($classList as $position => $student) {
                $grade = $student->is($lia)
                    ? self::LIA_GRADES[$code]
                    : ($position < $gradedCount ? self::GRADES[mt_rand(0, count(self::GRADES) - 1)] : null);

                $this->enroll($subject, $student, $grade);
            }
        }
    }

    /**
     * A first and last name for demo student $number. Stepping through the last names seven at a
     * time mixes them, so lists don't show runs of one surname, and every pair stays different
     * for the first 576 students.
     */
    private function demoName(int $number): string
    {
        $firstCount = count(self::FIRST_NAMES);
        $lastIndex = (7 * $number + intdiv($number, $firstCount)) % count(self::LAST_NAMES);

        return self::FIRST_NAMES[$number % $firstCount].' '.self::LAST_NAMES[$lastIndex];
    }

    private function createUser(string $idNumber, string $name, Role $role): User
    {
        $user = User::create(['id_number' => $idNumber, 'name' => $name, 'password' => $this->passwordHash]);
        $user->assignRole($role->value);

        return $user;
    }

    private function createStudent(string $idNumber, string $name, int $courseId): Student
    {
        $user = $this->createUser($idNumber, $name, Role::Student);

        return Student::create(['user_id' => $user->id, 'course_id' => $courseId]);
    }

    private function enroll(Subject $subject, Student $student, ?string $grade): void
    {
        $enrollment = new Enrollment(['subject_id' => $subject->id, 'student_id' => $student->id]);
        $enrollment->grade = $grade;
        $enrollment->save();
    }

    /**
     * @param  list<Student>  $students
     * @return list<Student>
     */
    private function shuffled(array $students): array
    {
        // mt_rand is seeded above, so the demo data is the same on every machine.
        for ($i = count($students) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$students[$i], $students[$j]] = [$students[$j], $students[$i]];
        }

        return $students;
    }
}
