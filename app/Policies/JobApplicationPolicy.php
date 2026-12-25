<?php

namespace App\Policies;

use App\Models\JobApplication;
use App\Models\Role;
use App\Models\User;

class JobApplicationPolicy
{
    public function view(User $user, JobApplication $application): bool
    {
        if ($user->hasRole(Role::SUPER_ADMIN)) {
            return true;
        }

        if ($user->jobSeeker && $user->jobSeeker->id === $application->job_seeker_id) {
            return true;
        }

        return $user->employer && $application->job && $user->employer->id === $application->job->employer_id;
    }

    public function manageByEmployer(User $user, JobApplication $application): bool
    {
        return $user->hasRole(Role::SUPER_ADMIN)
            || ($user->employer && $application->job && $user->employer->id === $application->job->employer_id);
    }
}
