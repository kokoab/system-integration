<?php

namespace App\Http\Requests\Subjects;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubjectRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20'],
            'title' => ['required', 'string', 'max:150'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.required' => 'Enter the subject code.',
            'code.string' => 'Enter the subject code.',
            'code.max' => 'A subject code has up to 20 characters.',
            'title.required' => 'Enter the subject title.',
            'title.string' => 'Enter the subject title.',
            'title.max' => 'A subject title has up to 150 characters.',
        ];
    }
}
