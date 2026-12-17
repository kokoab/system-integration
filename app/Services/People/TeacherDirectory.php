<?php

namespace App\Services\People;

use App\Enums\Role;
use App\Http\Requests\People\AddTeacherRequest;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeacherDirectory
{
    /** @return LengthAwarePaginator<int, User> */
    public function list(): LengthAwarePaginator
    {
        return User::role(Role::Teacher->value)
            ->withCount('subjectsTaught')
            ->orderBy('id_number')
            ->paginate(config('sis.per_page'));
    }

    /**
     * Creates the account and its teacher role, or nothing at all.
     *
     * @param  array{id_number: string, name: string, password: string}  $data
     */
    public function add(array $data): User
    {
        try {
            return DB::transaction(function () use ($data) {
                $teacher = User::create([
                    'id_number' => $data['id_number'],
                    'name' => $data['name'],
                    'password' => $data['password'],
                ]);
                // The role is fixed here, so an administrator can't be created from this form.
                $teacher->assignRole(Role::Teacher->value);

                return $teacher;
            });
        } catch (UniqueConstraintViolationException) {
            // Someone took this ID between the form check and the save.
            throw ValidationException::withMessages(['id_number' => AddTeacherRequest::ID_USED_MESSAGE]);
        }
    }
}
