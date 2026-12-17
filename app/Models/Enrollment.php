<?php

namespace App\Models;

use Database\Factories\EnrollmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A student's place in a subject, and their grade once the teacher posts it.
 *
 * @property string|null $grade "1.75", or null until the teacher enters it
 */
class Enrollment extends Model
{
    /** @use HasFactory<EnrollmentFactory> */
    use HasFactory;

    // "grade" is left out on purpose: only the grades service writes it.
    protected $fillable = ['subject_id', 'student_id'];

    protected function casts(): array
    {
        return ['grade' => 'decimal:2'];
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function hasGrade(): bool
    {
        return $this->grade !== null;
    }
}
