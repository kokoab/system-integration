<?php

use App\Enums\Permission;
use App\Http\Controllers\Registration\RegistrationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegistrationController::class, 'create'])->name('register');
    Route::post('/register', [RegistrationController::class, 'store'])->middleware('throttle:10,1')->name('register.store');
});

Route::middleware(['auth', Permission::JoinSubject->middleware()])->group(function () {
    Route::get('/register/done', [RegistrationController::class, 'done'])->name('register.done');
});
