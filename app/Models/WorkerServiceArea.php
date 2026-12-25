<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkerServiceArea extends Model
{
    protected $fillable = [
        'worker_id',
        'city',
        'area_name',
        'postal_code',
        'radius_km',
    ];

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }
}
