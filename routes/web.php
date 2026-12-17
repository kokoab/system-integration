<?php

use Illuminate\Support\Facades\Route;

// One route file per feature. Every signed-in route checks the role's permission,
// and teacher subject routes also check ownership (SubjectPolicy).
require __DIR__.'/auth.php';
require __DIR__.'/registration.php';
require __DIR__.'/profile.php';
require __DIR__.'/people.php';
require __DIR__.'/subjects.php';
require __DIR__.'/grades.php';

// A page showing every shared component, for checking them in one place. Local only.
if (app()->isLocal()) {
    Route::view('/dev/components', 'dev.components')->name('dev.components');
}
