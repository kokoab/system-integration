<?php

namespace App\Services\Subjects;

use RuntimeException;

// The message is written for the student, so the page can show it as it is.
class CannotJoinSubject extends RuntimeException {}
