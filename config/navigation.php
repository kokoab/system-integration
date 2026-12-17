<?php

use App\Enums\Permission;

// Sidebar items. Each person sees the items their role's permissions allow,
// so the sidebar exists once and adapts to the role.
return [
    ['label' => 'My subjects', 'route' => 'my-subjects.index', 'active' => 'my-subjects.*', 'icon' => 'book-open', 'permission' => Permission::ViewOwnSubjects],
    ['label' => 'Profile', 'route' => 'profile.edit', 'active' => 'profile.*', 'icon' => 'circle-user', 'permission' => Permission::EditOwnProfile],
    ['label' => 'Subjects', 'route' => 'subjects.index', 'active' => 'subjects.*', 'icon' => 'presentation', 'permission' => Permission::ManageOwnSubjects],
    ['label' => 'Students', 'route' => 'admin.students.index', 'active' => 'admin.students.*', 'icon' => 'users', 'permission' => Permission::ViewStudents],
    ['label' => 'Teachers', 'route' => 'admin.teachers.index', 'active' => 'admin.teachers.*', 'icon' => 'contact', 'permission' => Permission::ViewTeachers],
    ['label' => 'Subjects', 'route' => 'admin.subjects.index', 'active' => 'admin.subjects.*', 'icon' => 'book-open', 'permission' => Permission::ViewAllSubjects],
];
