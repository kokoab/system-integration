<?php

namespace App\Services\Grades;

use App\Models\Enrollment;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// The rules for a teacher saving the class list. The confirmation dialog is only a courtesy
// for the teacher: every request is checked the same way whether it was shown or not.
class SaveGrades
{
    /** @param  array<int, string|null>  $grades  enrollment ID => grade, already validated as 1.00 to 5.00 */
    public function save(Subject $subject, array $grades, bool $confirmed): GradeSaveResult
    {
        return DB::transaction(function () use ($subject, $grades, $confirmed) {
            $changed = $this->applySubmittedGrades($this->enrollmentsOfThisSubject($subject, $grades), $grades);

            $postedGradesChanged = $changed->filter(fn (Enrollment $enrollment) => $enrollment->getOriginal('grade') !== null);
            if ($postedGradesChanged->isNotEmpty() && ! $confirmed) {
                return new GradeSaveResult(0, $postedGradesChanged->values());
            }

            // "grade" is not mass-assignable on purpose, so the service sets it on the model.
            $changed->each->save();

            return new GradeSaveResult($changed->count());
        });
    }

    /**
     * Loads only this subject's enrollments, so an ID from another subject (even one of the
     * same teacher) is simply missing, and the whole request is refused.
     *
     * @param  array<int, string|null>  $grades
     * @return Collection<int, Enrollment>
     */
    private function enrollmentsOfThisSubject(Subject $subject, array $grades): Collection
    {
        $enrollments = $subject->enrollments()->whereKey(array_keys($grades))->get();

        if ($enrollments->count() !== count($grades)) {
            throw ValidationException::withMessages([
                'grades' => 'Some of these students are not in this subject. Reload the page and try again.',
            ]);
        }

        return $enrollments;
    }

    /**
     * Sets each submitted grade on its enrollment and returns the ones that now differ from the
     * saved grade. The decimal cast decides what "different" means: "1.5" over "1.50" is no change.
     *
     * @param  Collection<int, Enrollment>  $enrollments
     * @param  array<int, string|null>  $grades
     * @return Collection<int, Enrollment>
     */
    private function applySubmittedGrades(Collection $enrollments, array $grades): Collection
    {
        $errors = [];

        foreach ($enrollments as $enrollment) {
            $submitted = $grades[$enrollment->id];

            if ($submitted !== null) {
                $enrollment->grade = $submitted;
            } elseif ($enrollment->hasGrade()) {
                $errors["grades.{$enrollment->id}"] = "A posted grade can't be removed.";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $enrollments->filter->isDirty('grade');
    }
}
