<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\PersonName;
use Illuminate\Foundation\Http\FormRequest;

// Students may change their name only. Student ID and course belong to the administrator.
class UpdateProfileRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['name' => PersonName::rules()];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...PersonName::messages('Enter your full name.'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => PersonName::tidy($this->input('name'))]);
    }
}
