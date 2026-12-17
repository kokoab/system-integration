<?php

use App\Enums\Permission;
use App\Http\Controllers\Grades\AdminClassListController;
use App\Http\Controllers\Grades\ClassListController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // Teachers, in their own subjects only.
    Route::middleware([Permission::EnterGrades->middleware(), 'can:enterGrades,subject'])->group(function () {
        Route::get('/subjects/{subject}', [ClassListController::class, 'show'])->name('subjects.show');
        Route::put('/subjects/{subject}/grades', [ClassListController::class, 'update'])->name('grades.update');
    });

    // Administrators, read only.
    Route::get('/admin/subjects/{subject}', [AdminClassListController::class, 'show'])->middleware(Permission::ViewAllGrades->middleware())->name('admin.subjects.show');
});
