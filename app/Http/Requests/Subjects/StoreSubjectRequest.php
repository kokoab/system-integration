<?php

namespace App\Http\Requests\Subjects;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubjectRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            // Letters, a space and a number, as on the class list: "IT 221", "GE 105", "CS 101L".
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z]{2,6} \d{2,4}[A-Z]?$/'],
            'title' => ['required', 'string', 'min:3', 'max:150'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.required' => 'Enter the subject code.',
            'code.string' => 'Enter the subject code.',
            'code.max' => 'A subject code has up to 20 characters.',
            'code.regex' => 'Use letters, a space and a number, for example IT 221.',
            'title.required' => 'Enter the subject title.',
            'title.string' => 'Enter the subject title.',
            'title.min' => 'Use at least 3 characters.',
            'title.max' => 'A subject title has up to 150 characters.',
        ];
    }

    // "it221 " and "It  221" are saved as "IT 221"; extra spaces in the title go too.
    protected function prepareForValidation(): void
    {
        $code = $this->input('code');
        $title = $this->input('title');

        $this->merge([
            'code' => is_string($code) ? preg_replace('/^([A-Za-z]+)\s*(\d)/', '$1 $2', strtoupper(preg_replace('/\s+/', ' ', trim($code)))) : $code,
            'title' => is_string($title) ? preg_replace('/\s+/u', ' ', trim($title)) : $title,
        ]);
    }
}
