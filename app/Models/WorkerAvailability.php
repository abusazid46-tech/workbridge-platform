<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkerAvailability extends Model
{
    protected $table = 'worker_availability';

    protected $fillable = [
        'worker_id',
        'day_of_week',
        'start_time',
        'end_time',
        'supports_half_day',
        'supports_full_day',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'supports_half_day' => 'boolean',
            'supports_full_day' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }
}
