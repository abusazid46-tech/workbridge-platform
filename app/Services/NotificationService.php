<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use App\Notifications\PlatformNotification;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    public function notifyUser(
        User $user,
        string $title,
        string $message,
        string $category = 'general',
        ?string $actionUrl = null,
        array $meta = [],
        bool $sendEmail = true
    ): void {
        try {
            $user->notify(new PlatformNotification(
                title: $title,
                message: $message,
                category: $category,
                actionUrl: $actionUrl,
                meta: $meta,
                sendEmail: $sendEmail
            ));
        } catch (\Throwable $e) {
            // Fall back to database-only if SMTP fails on misconfigured mail server
            Log::warning('Notification email dispatch failed; falling back to database channel.', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            if ($sendEmail) {
                try {
                    $user->notify(new PlatformNotification(
                        title: $title,
                        message: $message,
                        category: $category,
                        actionUrl: $actionUrl,
                        meta: $meta,
                        sendEmail: false
                    ));
                } catch (\Throwable $inner) {
                    Log::error('Database notification fallback failed.', ['error' => $inner->getMessage()]);
                }
            }
        }
    }

    public function notifyAdmins(
        string $title,
        string $message,
        string $category = 'admin',
        ?string $actionUrl = null,
        array $meta = []
    ): void {
        $admins = User::whereHas('roles', fn ($q) => $q->where('name', Role::SUPER_ADMIN))
            ->where('status', User::STATUS_ACTIVE)
            ->get();

        foreach ($admins as $admin) {
            $this->notifyUser($admin, $title, $message, $category, $actionUrl, $meta, false);
        }
    }
}
