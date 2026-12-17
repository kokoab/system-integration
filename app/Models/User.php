<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles;

    protected $fillable = ['id_number', 'name', 'password'];

    protected $hidden = ['password', 'remember_token'];

    // Signing out reads this, and strict mode stops on attributes a new model hasn't loaded.
    protected $attributes = ['remember_token' => null];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    /**
     * Only students have one.
     *
     * @return HasOne<Student, $this>
     */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    /**
     * Subjects this user teaches.
     *
     * @return HasMany<Subject, $this>
     */
    public function subjectsTaught(): HasMany
    {
        return $this->hasMany(Subject::class, 'teacher_id');
    }
}
