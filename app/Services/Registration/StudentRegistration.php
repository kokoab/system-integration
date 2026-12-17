<?php

namespace App\Services\Registration;

use App\Enums\Role;
use App\Http\Requests\Registration\StudentFields;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentRegistration
{
    /**
     * Creates the account, its student role and its student record, or nothing at all.
     *
     * @param  array{name: string, id_number: string, password: string, course_id: int|string}  $data
     */
    public function register(array $data): User
    {
        try {
            return DB::transaction(function () use ($data) {
                $user = User::create([
                    'name' => $data['name'],
                    'id_number' => $data['id_number'],
                    'password' => $data['password'],
                ]);
                // The role is fixed here. It never comes from the request.
                $user->assignRole(Role::Student->value);
                $user->student()->create(['course_id' => $data['course_id']]);

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            // Someone registered this ID between the form check and the save.
            throw ValidationException::withMessages(['id_number' => StudentFields::ID_USED_MESSAGE]);
        }
    }
}
