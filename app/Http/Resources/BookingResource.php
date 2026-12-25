<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'booking_code' => $this->booking_code,
            'status' => $this->status,
            'booking_date' => $this->booking_date?->toDateString(),
            'slot_type' => $this->slot_type,
            'duration_type' => $this->duration_type,
            'preferred_start_time' => $this->preferred_start_time,
            'service_address' => $this->service_address,
            'city' => $this->city,
            'postal_code' => $this->postal_code,
            'work_description' => $this->work_description,
            'pricing' => [
                'base_amount' => $this->base_amount,
                'service_charge_amount' => $this->service_charge_amount,
                'booking_fee_amount' => $this->booking_fee_amount,
                'total_amount' => $this->total_amount,
            ],
            'service_category' => $this->whenLoaded('serviceCategory', fn () => [
                'id' => $this->serviceCategory->id,
                'name' => $this->serviceCategory->name,
            ]),
            'assigned_worker' => $this->whenLoaded('assignedWorker', fn () => $this->assignedWorker ? [
                'id' => $this->assignedWorker->id,
                'full_name' => $this->assignedWorker->full_name,
                'average_rating' => $this->assignedWorker->average_rating,
            ] : null),
            'payment' => $this->whenLoaded('payment', fn () => $this->payment ? [
                'id' => $this->payment->id,
                'payment_reference' => $this->payment->payment_reference,
                'status' => $this->payment->status,
                'payment_mode' => $this->payment->payment_mode,
                'amount' => $this->payment->amount,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
