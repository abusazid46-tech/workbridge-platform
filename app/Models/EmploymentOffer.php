<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmploymentOffer extends Model
{
    protected $fillable = [
        'job_application_id',
        'offered_salary',
        'salary_currency',
        'joining_date',
        'offer_details',
        'status',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'offered_salary' => 'decimal:2',
            'joining_date' => 'date',
            'responded_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(JobApplication::class, 'job_application_id');
    }
}
