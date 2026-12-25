<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\ServiceBooking;
use App\Models\ServiceCategory;
use App\Models\Worker;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $customer = $user->customer()->with('addresses')->firstOrCreate(['user_id' => $user->id]);

        $bookings = $customer->bookings()->with(['serviceCategory', 'assignedWorker', 'payment.receipt'])->latest()->get();

        $metrics = [
            'total_bookings' => $bookings->count(),
            'active_bookings' => $bookings->whereIn('status', [
                ServiceBooking::STATUS_REQUESTED,
                ServiceBooking::STATUS_ASSIGNED,
                ServiceBooking::STATUS_CONFIRMED,
                ServiceBooking::STATUS_IN_PROGRESS,
            ])->count(),
            'completed_bookings' => $bookings->where('status', ServiceBooking::STATUS_COMPLETED)->count(),
            'total_spent' => (float) $customer->payments()->where('status', 'paid')->sum('amount'),
        ];

        $recentBookings = $bookings->take(6);
        $recommendedWorkers = Worker::with('serviceCategory')
            ->where('verification_status', Worker::VERIFICATION_VERIFIED)
            ->where('is_available', true)
            ->orderByDesc('average_rating')
            ->take(4)
            ->get();
        $categories = ServiceCategory::active()->orderBy('sort_order')->take(6)->get();

        return view('customer.dashboard', compact('customer', 'metrics', 'recentBookings', 'recommendedWorkers', 'categories'));
    }
}
