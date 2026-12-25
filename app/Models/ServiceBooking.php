<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceBooking extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_REQUESTED = 'Requested';
    public const STATUS_ASSIGNED = 'Assigned';
    public const STATUS_ACCEPTED = 'Accepted';
    public const STATUS_REJECTED = 'Rejected';
    public const STATUS_CONFIRMED = 'Confirmed';
    public const STATUS_IN_PROGRESS = 'In Progress';
    public const STATUS_COMPLETED = 'Completed';
    public const STATUS_CANCELLED = 'Cancelled';

    public const STATUSES = [
        self::STATUS_REQUESTED,
        self::STATUS_ASSIGNED,
        self::STATUS_ACCEPTED,
        self::STATUS_REJECTED,
        self::STATUS_CONFIRMED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    public const SLOT_HALF_MORNING = 'half_day_morning';
    public const SLOT_HALF_AFTERNOON = 'half_day_afternoon';
    public const SLOT_FULL_DAY = 'full_day';

    protected $fillable = [
        'booking_code',
        'customer_id',
        'service_category_id',
        'assigned_worker_id',
        'service_title',
        'booking_date',
        'slot_type',
        'duration_type',
        'preferred_start_time',
        'service_address',
        'city',
        'postal_code',
        'work_description',
        'additional_instructions',
        'completion_notes',
        'status',
        'base_amount',
        'service_charge_amount',
        'booking_fee_amount',
        'total_amount',
        'cancellation_reason',
        'cancelled_by',
        'cancelled_at',
        'completed_at',
        'customer_confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'base_amount' => 'decimal:2',
            'service_charge_amount' => 'decimal:2',
            'booking_fee_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
            'customer_confirmed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function serviceCategory(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class);
    }

    public function assignedWorker(): BelongsTo
    {
        return $this->belongsTo(Worker::class, 'assigned_worker_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(BookingAssignment::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->orderBy('id');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function workerEarning(): HasOne
    {
        return $this->hasOne(WorkerEarning::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(BookingPhoto::class);
    }
}
