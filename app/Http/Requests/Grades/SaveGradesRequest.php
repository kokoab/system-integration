<?php

namespace App\Http\Requests\Grades;

use Illuminate\Foundation\Http\FormRequest;

// Who may post is decided by the route (permission and SubjectPolicy). This checks the input only.
class SaveGradesRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'grades' => ['required', 'array', function (string $attribute, mixed $grades, callable $fail) {
                // Keys are enrollment IDs. A key such as "7abc" must never reach the database.
                if (is_array($grades) && array_filter(array_keys($grades), 'is_string') !== []) {
                    $fail('Reload the page and try again.');
                }
            }],
            'grades.*' => ['nullable', 'numeric', 'between:1,5', 'decimal:0,2'],
            'confirmed' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'grades.required' => 'Reload the page and try again.',
            'grades.array' => 'Reload the page and try again.',
            'grades.*.numeric' => '1.00 to 5.00',
            'grades.*.between' => '1.00 to 5.00',
            'grades.*.decimal' => '1.00 to 5.00',
        ];
    }
}
