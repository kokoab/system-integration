<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// The fixed list of courses, created by CourseSeeder.
class Course extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'name'];
}
