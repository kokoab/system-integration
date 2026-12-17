<?php

namespace App\Http\Requests\People;

use App\Http\Requests\PersonName;
use App\Http\Requests\Registration\NewPassword;
use Illuminate\Foundation\Http\FormRequest;

class AddTeacherRequest extends FormRequest
{
    public const ID_USED_MESSAGE = 'This employee ID is already used.';

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            // Its own format, so a teacher can't take a student's ID and block that student.
            'id_number' => ['required', 'string', 'regex:/^T-\d{4}$/', 'unique:users,id_number'],
            'name' => PersonName::rules(),
            'password' => NewPassword::rules(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'id_number.required' => 'Enter the employee ID.',
            'id_number.regex' => 'Use the format T-1001.',
            'id_number.unique' => self::ID_USED_MESSAGE,
            ...PersonName::messages('Enter the full name.'),
            ...NewPassword::messages('Enter a password.'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => PersonName::tidy($this->input('name'))]);
    }
}
