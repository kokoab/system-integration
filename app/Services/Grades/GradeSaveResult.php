<?php

namespace App\Services\Grades;

use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Collection;

// Either the grades were saved ($saved may be 0), or nothing was saved because posted grades
// would change and the teacher has not confirmed yet. Those enrollments still hold the typed
// grade, so getOriginal('grade') is the posted one.
final readonly class GradeSaveResult
{
    /** @param  Collection<int, Enrollment>  $awaitingConfirmation */
    public function __construct(public int $saved, public Collection $awaitingConfirmation = new Collection) {}

    public function needsConfirmation(): bool
    {
        return $this->awaitingConfirmation->isNotEmpty();
    }
}
