<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// The fixed list of courses, created by CourseSeeder.
class Course extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'name'];

    /** @return array<int, string> course id => name, for a select, in the fixed list's order */
    public static function options(): array
    {
        return self::query()->orderBy('id')->pluck('name', 'id')->all();
    }
}
