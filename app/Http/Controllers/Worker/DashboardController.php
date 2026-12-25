<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\ServiceBooking;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $defaultCategoryId = ServiceCategory::active()->value('id') ?? ServiceCategory::value('id');

        $worker = $user->worker()->with(['serviceCategory', 'skills', 'availabilities', 'serviceAreas', 'documents', 'reviews' => fn ($q) => $q->where('is_approved', true)->latest()->take(4)])->firstOrCreate(
            ['user_id' => $user->id],
            [
                'service_category_id' => $defaultCategoryId,
                'full_name' => $user->name,
                'phone' => $user->phone,
                'primary_city' => $user->profile?->city ?: 'Guwahati',
            ]
        );

        $checks = [
            (bool) $worker->profile_photo_path,
            ! empty($worker->bio),
            $worker->skills->isNotEmpty(),
            $worker->availabilities->isNotEmpty(),
            $worker->serviceAreas->isNotEmpty(),
            $worker->documents->isNotEmpty(),
        ];
        $profileCompletion = (int) round((collect($checks)->filter()->count() / count($checks)) * 100);

        $metrics = [
            'pending_requests' => $worker->assignments()->where('status', 'pending')->count(),
            'active_bookings' => $worker->bookings()->whereIn('status', [
                ServiceBooking::STATUS_CONFIRMED,
                ServiceBooking::STATUS_IN_PROGRESS,
            ])->count(),
            'completed_bookings' => $worker->completed_bookings_count,
            'net_earnings' => (float) $worker->earnings()->sum('net_amount'),
            'profile_completion' => $profileCompletion,
        ];

        $upcomingBookings = $worker->bookings()
            ->with(['customer.user', 'serviceCategory'])
            ->whereIn('status', [
                ServiceBooking::STATUS_ASSIGNED,
                ServiceBooking::STATUS_CONFIRMED,
                ServiceBooking::STATUS_IN_PROGRESS,
            ])
            ->orderBy('booking_date')
            ->take(8)
            ->get();

        return view('worker.dashboard', compact('worker', 'metrics', 'upcomingBookings'));
    }
}
