<?php

namespace App\Http\Requests\Registration;

use App\Http\Requests\PersonName;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => PersonName::rules(),
            'id_number' => StudentFields::idNumber(),
            'course_id' => StudentFields::course(),
            'password' => NewPassword::rules(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...PersonName::messages('Enter your full name.'),
            ...StudentFields::messages('Enter your student ID.'),
            ...NewPassword::messages('Enter a password.'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => PersonName::tidy($this->input('name'))]);
    }
}
