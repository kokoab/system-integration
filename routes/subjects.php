<?php

use App\Enums\Permission;
use App\Http\Controllers\Subjects\AdminSubjectController;
use App\Http\Controllers\Subjects\MySubjectsController;
use App\Http\Controllers\Subjects\TeacherSubjectController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // Students
    Route::get('/my-subjects', [MySubjectsController::class, 'index'])->middleware(Permission::ViewOwnSubjects->middleware())->name('my-subjects.index');
    Route::post('/my-subjects', [MySubjectsController::class, 'store'])->middleware([Permission::JoinSubject->middleware(), 'throttle:10,1'])->name('my-subjects.store');

    // Teachers
    Route::get('/subjects', [TeacherSubjectController::class, 'index'])->middleware(Permission::ManageOwnSubjects->middleware())->name('subjects.index');
    Route::post('/subjects', [TeacherSubjectController::class, 'store'])->middleware(Permission::ManageOwnSubjects->middleware())->name('subjects.store');

    // Administrators
    Route::get('/admin/subjects', [AdminSubjectController::class, 'index'])->middleware(Permission::ViewAllSubjects->middleware())->name('admin.subjects.index');
});
