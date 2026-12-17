<?php

namespace App\Enums;

// Every permission in the system. Which role holds which is decided by the
// permission seeders in database/seeders, one per feature, as in SIS Projects.
enum Permission: string
{
    // Subjects
    case ViewOwnSubjects = 'view_own_subjects';
    case JoinSubject = 'join_subject';
    case ManageOwnSubjects = 'manage_own_subjects';
    case ViewAllSubjects = 'view_all_subjects';

    // Grades
    case EnterGrades = 'enter_grades';
    case ViewAllGrades = 'view_all_grades';

    // Profile
    case EditOwnProfile = 'edit_own_profile';

    // People
    case ViewStudents = 'view_students';
    case EditStudents = 'edit_students';
    case ViewTeachers = 'view_teachers';
    case AddTeachers = 'add_teachers';

    // Route middleware string, for example "permission:enter_grades".
    public function middleware(): string
    {
        return 'permission:'.$this->value;
    }
}
