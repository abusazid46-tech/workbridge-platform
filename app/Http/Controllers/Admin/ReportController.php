<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\Payment;
use App\Models\ServiceBooking;
use App\Models\ServiceCategory;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        $bookingsByStatus = ServiceBooking::selectRaw('status, COUNT(*) as total, COALESCE(SUM(total_amount), 0) as volume')
            ->groupBy('status')
            ->get();

        $applicationsByStatus = JobApplication::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->get();

        $categoryPerformance = ServiceCategory::withCount(['workers', 'bookings'])
            ->orderByDesc('bookings_count')
            ->get();

        $financials = [
            'paid_total' => (float) Payment::where('status', Payment::STATUS_PAID)->sum('amount'),
            'pending_total' => (float) Payment::where('status', Payment::STATUS_PENDING)->sum('amount'),
            'refunded_total' => (float) Payment::where('status', Payment::STATUS_REFUNDED)->sum('amount'),
            'active_jobs' => Job::where('status', Job::STATUS_ACTIVE)->count(),
        ];

        return view('admin.reports.index', compact('bookingsByStatus', 'applicationsByStatus', 'categoryPerformance', 'financials'));
    }
}
