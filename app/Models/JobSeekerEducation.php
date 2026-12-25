<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobSeekerEducation extends Model
{
    protected $table = 'job_seeker_educations';

    protected $fillable = [
        'job_seeker_id',
        'institution',
        'degree',
        'field_of_study',
        'start_year',
        'end_year',
        'grade',
    ];

    public function jobSeeker(): BelongsTo
    {
        return $this->belongsTo(JobSeeker::class);
    }
}
