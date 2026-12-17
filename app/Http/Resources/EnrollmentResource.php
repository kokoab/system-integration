<?php

namespace App\Http\Resources;

use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One of the student's subjects and their grade, or null until the teacher posts it.
 *
 * @mixin Enrollment
 */
class EnrollmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->subject->code,
            'title' => $this->subject->title,
            'teacher' => $this->subject->teacher->name,
            'grade' => $this->grade,
        ];
    }
}
