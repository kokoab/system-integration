<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What the app may know about the signed-in student. Never the password or internal IDs.
 *
 * @mixin User
 */
class StudentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'id_number' => $this->id_number,
            'course' => $this->student?->course?->name,
        ];
    }
}
