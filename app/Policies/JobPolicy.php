<?php

namespace App\Policies;

use App\Models\Job;
use App\Models\Role;
use App\Models\User;

class JobPolicy
{
    public function update(User $user, Job $job): bool
    {
        return $user->hasRole(Role::SUPER_ADMIN)
            || ($user->employer && $user->employer->id === $job->employer_id);
    }

    public function delete(User $user, Job $job): bool
    {
        return $this->update($user, $job);
    }
}
