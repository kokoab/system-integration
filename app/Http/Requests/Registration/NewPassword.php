<?php

namespace App\Http\Requests\Registration;

use Illuminate\Validation\Rules\Password;

// The password rules for every new account: a student registering and an administrator adding a teacher.
class NewPassword
{
    /** @return list<mixed> */
    public static function rules(): array
    {
        return ['required', 'string', Password::min(8), 'confirmed'];
    }

    /** @return array<string, string> */
    public static function messages(string $enterMessage): array
    {
        return [
            'password.required' => $enterMessage,
            'password.min' => 'Use at least 8 characters.',
            'password.confirmed' => 'The passwords don\'t match.',
        ];
    }
}
