<?php

namespace App\Services\Subjects;

use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Support\SearchTerm;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

// What each role's subject list shows. Every list loads its related rows and counts
// in one query each, so the number of queries doesn't grow with the number of rows.
class SubjectLists
{
    /** @return Collection<int, Enrollment> */
    public function forStudent(Student $student): Collection
    {
        return $student->enrollments()
            ->with('subject.teacher')
            ->orderBy(Subject::select('title')->whereColumn('subjects.id', 'enrollments.subject_id'))
            ->get();
    }

    /** @return Collection<int, Subject> */
    public function forTeacher(User $teacher): Collection
    {
        return $this->withClassCounts($teacher->subjectsTaught())->orderBy('title')->orderBy('id')->get();
    }

    /** @return LengthAwarePaginator<int, Subject> */
    public function forAdministrator(string $search): LengthAwarePaginator
    {
        return $this->withClassCounts(Subject::query()->with('teacher'))
            ->when($search !== '', fn (Builder $subjects) => $subjects->where(function (Builder $match) use ($search) {
                SearchTerm::whereContains($match, 'code', $search);
                SearchTerm::whereContains($match, 'title', $search, 'or');
                $match->orWhereHas('teacher', fn (Builder $teacher) => SearchTerm::whereContains($teacher, 'name', $search));
            }))
            ->orderBy('title')
            ->orderBy('id')
            ->paginate(config('sis.per_page'));
    }

    public function countAll(): int
    {
        return Subject::query()->count();
    }

    /**
     * Adds students_count and graded_count to each subject.
     *
     * @param  Builder<Subject>|HasMany<Subject, User>  $subjects
     * @return Builder<Subject>|HasMany<Subject, User>
     */
    private function withClassCounts(Builder|HasMany $subjects): Builder|HasMany
    {
        return $subjects->withCount([
            'enrollments as students_count',
            'enrollments as graded_count' => fn (Builder $enrollments) => $enrollments->whereNotNull('grade'),
        ]);
    }
}
