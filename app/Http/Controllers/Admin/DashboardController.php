<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Employer;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\JobSeeker;
use App\Models\Payment;
use App\Models\ServiceBooking;
use App\Models\User;
use App\Models\Worker;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $metrics = [
            'total_users' => User::count(),
            'total_job_seekers' => JobSeeker::count(),
            'total_employers' => Employer::count(),
            'total_workers' => Worker::count(),
            'total_customers' => Customer::count(),
            'active_jobs' => Job::where('status', Job::STATUS_ACTIVE)->count(),
            'total_applications' => JobApplication::count(),
            'total_bookings' => ServiceBooking::count(),
            'pending_bookings' => ServiceBooking::whereIn('status', [
                ServiceBooking::STATUS_REQUESTED,
                ServiceBooking::STATUS_ASSIGNED,
                ServiceBooking::STATUS_REJECTED,
            ])->count(),
            'completed_bookings' => ServiceBooking::where('status', ServiceBooking::STATUS_COMPLETED)->count(),
            'revenue' => (float) Payment::where('status', Payment::STATUS_PAID)->sum('amount'),
            'pending_verifications' => Employer::where('verification_status', 'pending')->count()
                + Worker::where('verification_status', 'pending')->count(),
        ];

        $recentActivities = AuditLog::with('user')->latest('created_at')->take(10)->get();
        $recentBookings = ServiceBooking::with(['customer.user', 'serviceCategory', 'assignedWorker'])
            ->latest()
            ->take(6)
            ->get();

        return view('admin.dashboard', compact('metrics', 'recentActivities', 'recentBookings'));
    }
}
