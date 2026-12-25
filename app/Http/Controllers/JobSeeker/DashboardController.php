<?php

namespace App\Http\Controllers\JobSeeker;

use App\Http\Controllers\Controller;
use App\Models\Job;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $jobSeeker = $user->jobSeeker()->with(['educations', 'experiences', 'skills'])->firstOrCreate(['user_id' => $user->id]);

        $applications = $jobSeeker->applications()->with(['job.employer', 'interviews', 'offer'])->latest('applied_at')->get();

        $metrics = [
            'total_applications' => $applications->count(),
            'shortlisted' => $applications->where('status', 'Shortlisted')->count(),
            'interviews' => $applications->where('status', 'Interview Scheduled')->count(),
            'selected' => $applications->where('status', 'Selected')->count(),
        ];

        $recentApplications = $applications->take(5);
        $recommendedJobs = Job::open()->with('employer')->latest('published_at')->take(4)->get();

        return view('job-seeker.dashboard', compact('jobSeeker', 'metrics', 'recentApplications', 'recommendedJobs'));
    }
}
