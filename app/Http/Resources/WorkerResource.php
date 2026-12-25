<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'service_category' => $this->whenLoaded('serviceCategory', fn () => [
                'id' => $this->serviceCategory->id,
                'name' => $this->serviceCategory->name,
                'slug' => $this->serviceCategory->slug,
            ]),
            'experience_years' => $this->experience_years,
            'half_day_rate' => $this->half_day_rate,
            'full_day_rate' => $this->full_day_rate,
            'hourly_rate' => $this->hourly_rate,
            'primary_city' => $this->primary_city,
            'primary_state' => $this->primary_state,
            'bio' => $this->bio,
            'verification_status' => $this->verification_status,
            'is_available' => $this->is_available,
            'average_rating' => $this->average_rating,
            'total_reviews' => $this->total_reviews,
            'completed_bookings_count' => $this->completed_bookings_count,
            'skills' => $this->whenLoaded('skills', fn () => $this->skills->pluck('name')),
        ];
    }
}
