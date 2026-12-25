<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingAssignment extends Model
{
    public const ACTIVE_STATUSES = ['pending', 'accepted'];

    protected $fillable = [
        'service_booking_id',
        'worker_id',
        'assigned_by',
        'booking_date',
        'slot_key',
        'active_slot_lock',
        'status',
        'rejection_reason',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'responded_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(ServiceBooking::class, 'service_booking_id');
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
