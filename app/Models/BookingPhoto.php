<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingPhoto extends Model
{
    protected $fillable = [
        'service_booking_id',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(ServiceBooking::class, 'service_booking_id');
    }
}
