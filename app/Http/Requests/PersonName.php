<?php

namespace App\Http\Requests;

// The rules for a person's full name, written once for every form that saves one:
// registering, the student's profile, editing a student and adding a teacher.
class PersonName
{
    public const MAX = 100; // the users.name column

    /** @return list<string> */
    public static function rules(): array
    {
        // Letters (any language, so ñ and é work), spaces, hyphens, apostrophes and periods,
        // starting with a letter: "Ma. Cristina O'Brien-Santos" passes, "123" and "<b>" don't.
        return ['required', 'string', 'min:2', 'max:'.self::MAX, "regex:/^\\pL[\\pL\\pM .'-]*$/u"];
    }

    /** @return array<string, string> */
    public static function messages(string $enterMessage): array
    {
        return [
            'name.required' => $enterMessage,
            'name.string' => $enterMessage,
            'name.min' => 'Use at least 2 characters.',
            'name.max' => 'Use '.self::MAX.' characters or fewer.',
            'name.regex' => 'Use letters, spaces, hyphens, apostrophes and periods only.',
        ];
    }

    /**
     * The name with its spaces tidied: "  Lia   Mercado " becomes "Lia Mercado".
     * Call it from prepareForValidation().
     */
    public static function tidy(mixed $name): mixed
    {
        return is_string($name) ? preg_replace('/\s+/u', ' ', trim($name)) : $name;
    }
}
