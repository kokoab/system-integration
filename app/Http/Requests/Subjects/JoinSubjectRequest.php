<?php

namespace App\Http\Requests\Subjects;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class JoinSubjectRequest extends FormRequest
{
    // Students type codes by hand, so "k7p2qx " must work like "K7P2QX".
    protected function prepareForValidation(): void
    {
        $joinCode = $this->input('join_code');

        if (is_string($joinCode)) {
            $this->merge(['join_code' => Str::upper(trim($joinCode))]);
        }
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'join_code' => ['required', 'string', 'size:'.config('sis.join_code.length'), 'regex:/^['.config('sis.join_code.alphabet').']+$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'join_code.required' => 'Enter the join code.',
            'join_code.string' => 'Enter the join code.',
            'join_code.size' => 'A join code has '.config('sis.join_code.length').' characters.',
            'join_code.regex' => 'No subject has this join code.',
        ];
    }
}
