<?php

namespace App\Http\Requests\Registration;

use Illuminate\Validation\Rule;

// The student ID and course rules, written once for both forms that save them:
// a student registering and an administrator editing a student.
class StudentFields
{
    public const ID_USED_MESSAGE = 'This student ID is already used.';

    /** @return list<mixed> */
    public static function idNumber(?int $ignoredUserId = null): array
    {
        return ['required', 'string', 'regex:/^\d{4}-\d{5}$/', Rule::unique('users', 'id_number')->ignore($ignoredUserId)];
    }

    /** @return list<string> */
    public static function course(): array
    {
        // "integer" refuses ?course_id[]=1, which "exists" alone would let through.
        return ['required', 'integer', 'exists:courses,id'];
    }

    /** @return array<string, string> */
    public static function messages(string $enterIdMessage): array
    {
        return [
            'id_number.required' => $enterIdMessage,
            'id_number.regex' => 'Use the format 2026-01458.',
            'id_number.unique' => self::ID_USED_MESSAGE,
            'course_id.required' => 'Choose a course.',
            'course_id.integer' => 'Choose a course.',
            'course_id.exists' => 'Choose a course.',
        ];
    }
}
