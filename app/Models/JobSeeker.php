<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobSeeker extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'headline',
        'summary',
        'total_experience_years',
        'highest_qualification',
        'current_location',
        'preferred_locations',
        'expected_salary_min',
        'expected_salary_max',
        'cv_path',
        'cv_original_name',
        'certifications_json',
        'is_available_for_hire',
    ];

    protected function casts(): array
    {
        return [
            'expected_salary_min' => 'decimal:2',
            'expected_salary_max' => 'decimal:2',
            'certifications_json' => 'array',
            'is_available_for_hire' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function educations(): HasMany
    {
        return $this->hasMany(JobSeekerEducation::class);
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(JobSeekerExperience::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'job_seeker_skills')->withPivot('proficiency')->withTimestamps();
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function savedJobs(): BelongsToMany
    {
        return $this->belongsToMany(Job::class, 'saved_jobs')->withTimestamps();
    }
}
