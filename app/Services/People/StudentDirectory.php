<?php

namespace App\Services\People;

use App\Models\Student;
use App\Support\SearchTerm;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class StudentDirectory
{
    /** @return LengthAwarePaginator<int, Student> */
    public function search(string $term): LengthAwarePaginator
    {
        return Student::query()
            ->with(['user', 'course'])
            ->withCount('enrollments')
            ->when($term !== '', fn (Builder $query) => $query->whereHas(
                'user',
                function (Builder $user) use ($term) {
                    SearchTerm::whereContains($user, 'name', $term);
                    SearchTerm::whereContains($user, 'id_number', $term, 'or');
                },
            ))
            ->latest('id')
            ->paginate(config('sis.per_page'));
    }

    public function count(): int
    {
        return Student::query()->count();
    }

    /**
     * Changes the name and student ID on the account and the course on the student, together.
     *
     * @param  array{name: string, id_number: string, course_id: int|string}  $data
     */
    public function update(Student $student, array $data): void
    {
        DB::transaction(function () use ($student, $data) {
            $student->user->update(['name' => $data['name'], 'id_number' => $data['id_number']]);
            $student->update(['course_id' => $data['course_id']]);
        });
    }
}
