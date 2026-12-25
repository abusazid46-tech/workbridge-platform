<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'cover_letter' => $this->cover_letter,
            'applied_at' => $this->applied_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'job' => $this->whenLoaded('job', fn () => [
                'id' => $this->job->id,
                'title' => $this->job->title,
                'company_name' => $this->job->company_name_snapshot,
                'location_city' => $this->job->location_city,
            ]),
            'applicant' => $this->whenLoaded('jobSeeker', fn () => [
                'id' => $this->jobSeeker->id,
                'name' => $this->jobSeeker->user?->name,
                'headline' => $this->jobSeeker->headline,
            ]),
        ];
    }
}
