<?php

namespace App\Http\Requests\Registration;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'id_number' => StudentFields::idNumber(),
            'course_id' => StudentFields::course(),
            'password' => NewPassword::rules(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter your full name.',
            'name.max' => 'Use 100 characters or fewer.',
            ...StudentFields::messages('Enter your student ID.'),
            ...NewPassword::messages('Enter a password.'),
        ];
    }
}
