<?php

namespace App\Http\Requests\People;

use App\Http\Requests\PersonName;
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
            'name' => PersonName::rules(),
            'id_number' => StudentFields::idNumber($student->user_id),
            'course_id' => StudentFields::course(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...PersonName::messages('Enter the full name.'),
            ...StudentFields::messages('Enter the student ID.'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => PersonName::tidy($this->input('name'))]);
    }
}
