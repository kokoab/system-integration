<?php

namespace App\Http\Requests\People;

use App\Http\Requests\Registration\StudentFields;
use App\Models\Student;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStudentRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        /** @var Student $student */
        $student = $this->route('student');

        return [
            'name' => ['required', 'string', 'max:100'],
            'id_number' => StudentFields::idNumber($student->user_id),
            'course_id' => StudentFields::course(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter the full name.',
            'name.max' => 'Use 100 characters or fewer.',
            ...StudentFields::messages('Enter the student ID.'),
        ];
    }
}
