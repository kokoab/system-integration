<?php

use App\Enums\Permission;
use App\Http\Controllers\People\StudentController;
use App\Http\Controllers\People\TeacherController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/students', [StudentController::class, 'index'])->middleware(Permission::ViewStudents->middleware())->name('students.index');
    Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->middleware(Permission::EditStudents->middleware())->name('students.edit');
    Route::put('/students/{student}', [StudentController::class, 'update'])->middleware(Permission::EditStudents->middleware())->name('students.update');

    Route::get('/teachers', [TeacherController::class, 'index'])->middleware(Permission::ViewTeachers->middleware())->name('teachers.index');
    Route::post('/teachers', [TeacherController::class, 'store'])->middleware(Permission::AddTeachers->middleware())->name('teachers.store');
});
