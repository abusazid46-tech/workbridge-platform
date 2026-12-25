<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'company_name' => $this->company_name_snapshot,
            'category_name' => $this->category_name,
            'description' => $this->description,
            'required_qualifications' => $this->required_qualifications,
            'experience_min_years' => $this->experience_min_years,
            'experience_max_years' => $this->experience_max_years,
            'salary_min' => $this->salary_min,
            'salary_max' => $this->salary_max,
            'salary_currency' => $this->salary_currency,
            'salary_period' => $this->salary_period,
            'employment_type' => $this->employment_type,
            'vacancies_count' => $this->vacancies_count,
            'location' => [
                'city' => $this->location_city,
                'state' => $this->location_state,
                'country' => $this->location_country,
            ],
            'work_mode' => $this->work_mode,
            'application_deadline' => $this->application_deadline?->toDateString(),
            'status' => $this->status,
            'is_featured' => $this->is_featured,
            'skills' => $this->whenLoaded('skills', fn () => $this->skills->pluck('name')),
            'published_at' => $this->published_at?->toIso8601String(),
        ];
    }
}
