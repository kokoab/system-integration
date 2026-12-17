<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class SignInRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'id_number' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'id_number.required' => 'Enter your ID number.',
            'password.required' => 'Enter your password.',
        ];
    }

    /** @return array{id_number: string, password: string} */
    public function credentials(): array
    {
        return [
            'id_number' => trim($this->string('id_number')),
            'password' => $this->string('password')->value(),
        ];
    }
}
