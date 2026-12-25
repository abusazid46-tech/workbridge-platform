<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $employer = $user->employer()->firstOrCreate(
            ['user_id' => $user->id],
            ['company_name' => $user->name . ' Company', 'slug' => 'company-' . $user->id]
        );

        $jobIds = $employer->jobs()->pluck('id');

        $metrics = [
            'active_jobs' => $employer->jobs()->where('status', 'active')->count(),
            'total_jobs' => $employer->jobs()->count(),
            'total_applications' => JobApplication::whereIn('job_id', $jobIds)->count(),
            'shortlisted' => JobApplication::whereIn('job_id', $jobIds)->where('status', 'Shortlisted')->count(),
            'interviews' => JobApplication::whereIn('job_id', $jobIds)->where('status', 'Interview Scheduled')->count(),
            'hired' => JobApplication::whereIn('job_id', $jobIds)->where('status', 'Selected')->count(),
        ];

        $recentApplications = JobApplication::with(['job', 'jobSeeker.user'])
            ->whereIn('job_id', $jobIds)
            ->latest('applied_at')
            ->take(8)
            ->get();

        $jobs = $employer->jobs()->withCount('applications')->latest()->take(5)->get();

        return view('employer.dashboard', compact('employer', 'metrics', 'recentApplications', 'jobs'));
    }
}
