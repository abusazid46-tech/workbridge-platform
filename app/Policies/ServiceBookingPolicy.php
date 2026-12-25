<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\ServiceBooking;
use App\Models\User;

class ServiceBookingPolicy
{
    public function view(User $user, ServiceBooking $booking): bool
    {
        if ($user->hasRole(Role::SUPER_ADMIN)) {
            return true;
        }

        if ($user->customer && $user->customer->id === $booking->customer_id) {
            return true;
        }

        return $user->worker && $user->worker->id === $booking->assigned_worker_id;
    }

    public function cancel(User $user, ServiceBooking $booking): bool
    {
        if ($user->hasRole(Role::SUPER_ADMIN)) {
            return true;
        }

        return $user->customer && $user->customer->id === $booking->customer_id;
    }

    public function respondAsWorker(User $user, ServiceBooking $booking): bool
    {
        return $user->worker && $user->worker->id === $booking->assigned_worker_id;
    }
}
