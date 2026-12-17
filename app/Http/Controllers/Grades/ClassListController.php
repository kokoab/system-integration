<?php

namespace App\Http\Controllers\Grades;

use App\Http\Controllers\Controller;
use App\Http\Requests\Grades\SaveGradesRequest;
use App\Models\Enrollment;
use App\Models\Subject;
use App\Services\Grades\ClassRoster;
use App\Services\Grades\SaveGrades;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

// A teacher's class list, where grades are entered.
class ClassListController extends Controller
{
    public function show(Subject $subject, ClassRoster $roster): View
    {
        return view('grades.class-list', [
            'subject' => $subject,
            'enrollments' => $roster->of($subject),
        ]);
    }

    public function update(SaveGradesRequest $request, Subject $subject, SaveGrades $saveGrades): RedirectResponse
    {
        $result = $saveGrades->save($subject, $request->validated('grades'), $request->boolean('confirmed'));
        $classList = redirect()->route('subjects.show', $subject);

        if ($result->needsConfirmation()) {
            // Keep what the teacher typed, and let the page ask before overwriting posted grades.
            return $classList->withInput()->with('grade_changes', $result->awaitingConfirmation->load('student.user')->map($this->describe(...))->all());
        }

        return $classList->with('status', $result->saved > 0 ? 'Grades saved' : 'No changes to save');
    }

    /** @return array{name: string, detail: string, from: string, to: string} */
    private function describe(Enrollment $enrollment): array
    {
        $user = $enrollment->student->user;

        return [
            'name' => $user->name,
            'detail' => $user->id_number,
            'from' => (string) $enrollment->getOriginal('grade'),
            'to' => (string) $enrollment->grade,
        ];
    }
}
