<?php

use App\Enums\Permission;
use App\Http\Controllers\Api\SessionController;
use App\Http\Controllers\Profile\ProfileController;
use App\Http\Controllers\Subjects\MySubjectsController;
use Illuminate\Support\Facades\Route;

// The student mobile app. Every route answers in JSON; signed-in routes need a Sanctum token
// (Authorization: Bearer ...) and the same permissions as the student's website pages.
// My subjects and Profile use the website's own controllers, which answer JSON to the app,
// so each rule exists once. Only signing in differs: a token instead of a session.
Route::post('/sign-in', [SessionController::class, 'store'])->middleware('throttle:sign-in')->name('api.sign-in');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/sign-out', [SessionController::class, 'destroy'])->name('api.sign-out');

    Route::get('/my-subjects', [MySubjectsController::class, 'index'])->middleware(Permission::ViewOwnSubjects->middleware())->name('api.my-subjects.index');
    Route::post('/my-subjects', [MySubjectsController::class, 'store'])->middleware([Permission::JoinSubject->middleware(), 'throttle:10,1'])->name('api.my-subjects.store');

    Route::get('/profile', [ProfileController::class, 'edit'])->middleware(Permission::EditOwnProfile->middleware())->name('api.profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->middleware(Permission::EditOwnProfile->middleware())->name('api.profile.update');
});
