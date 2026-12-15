<?php

namespace App\Http\Resources\Instructor;

use App\Model\Student;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentShowResource extends JsonResource
{
    /** @var Student */
    public $resource;

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    #[\Override]
    public function toArray($request)
    {
        return [
            'student_id' => $this->resource->id,
            'given_name_by_instructor' => $this->resource->given_name_by_instructor,
            'nick_name' => $this->resource->nick_name,
            'last_name' => $this->resource->last_name,
            'first_name' => $this->resource->first_name,
            'occupation' => $this->resource->occupation,
            'email' => $this->resource->email,
            'purpose' => $this->resource->purpose,
            'birth_date' => $this->resource->birth_date?->format('Y/m/d'),
            'age' => $this->resource->birth_date ? $this->resource->calcAge(new CarbonImmutable) : null,
            'gender' => $this->resource->gender?->value,
            'address' => $this->resource->address,
            'created_at' => $this->resource->created_at->format('Y/m/d'),
            'last_login_at' => $this->resource->last_login_at?->format('Y/m/d'),
            'profile_image' => $this->resource->profile_image,
        ];
    }
}
