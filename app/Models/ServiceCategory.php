<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceCategory extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'icon',
        'image_path',
        'description',
        'base_half_day_rate',
        'base_full_day_rate',
        'service_charge_percent',
        'booking_fee_amount',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'base_half_day_rate' => 'decimal:2',
            'base_full_day_rate' => 'decimal:2',
            'service_charge_percent' => 'decimal:2',
            'booking_fee_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function workers(): HasMany
    {
        return $this->hasMany(Worker::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ServiceBooking::class);
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getImageUrlAttribute(): string
    {
        if ($this->image_path && str_starts_with($this->image_path, 'category-images/')) {
            return asset('storage/' . $this->image_path);
        }

        if ($this->image_path) {
            return asset($this->image_path);
        }

        $configured = config('images.categories.' . $this->slug) ?? config('images.fallback_category');

        return asset($configured);
    }
}
