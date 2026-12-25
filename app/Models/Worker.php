<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Worker extends Model
{
    use HasFactory, SoftDeletes;

    public const VERIFICATION_PENDING = 'pending';
    public const VERIFICATION_VERIFIED = 'verified';
    public const VERIFICATION_REJECTED = 'rejected';

    protected $fillable = [
        'user_id',
        'service_category_id',
        'full_name',
        'phone',
        'profile_photo_path',
        'experience_years',
        'qualifications',
        'half_day_rate',
        'full_day_rate',
        'hourly_rate',
        'primary_city',
        'primary_state',
        'bio',
        'verification_status',
        'verified_at',
        'verified_by',
        'is_available',
        'average_rating',
        'total_reviews',
        'completed_bookings_count',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'half_day_rate' => 'decimal:2',
            'full_day_rate' => 'decimal:2',
            'hourly_rate' => 'decimal:2',
            'average_rating' => 'decimal:2',
            'is_available' => 'boolean',
            'is_featured' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function serviceCategory(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(WorkerDocument::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'worker_skills')->withTimestamps();
    }

    public function availabilities(): HasMany
    {
        return $this->hasMany(WorkerAvailability::class);
    }

    public function serviceAreas(): HasMany
    {
        return $this->hasMany(WorkerServiceArea::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(BookingAssignment::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ServiceBooking::class, 'assigned_worker_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function earnings(): HasMany
    {
        return $this->hasMany(WorkerEarning::class);
    }

    public function isVerified(): bool
    {
        return $this->verification_status === self::VERIFICATION_VERIFIED;
    }

    public function getPhotoUrlAttribute(): string
    {
        if ($this->profile_photo_path) {
            return asset('storage/' . $this->profile_photo_path);
        }

        return asset(config('images.fallback_worker'));
    }
}
