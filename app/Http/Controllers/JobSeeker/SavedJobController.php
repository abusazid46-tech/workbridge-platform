<?php

namespace App\Http\Controllers\JobSeeker;

use App\Http\Controllers\Controller;
use App\Models\Job;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SavedJobController extends Controller
{
    public function index(Request $request): View
    {
        $jobSeeker = $request->user()->jobSeeker()->firstOrCreate(['user_id' => $request->user()->id]);
        $savedJobs = $jobSeeker->savedJobs()->with('employer')->latest('saved_jobs.created_at')->paginate(12);

        return view('job-seeker.saved-jobs.index', compact('savedJobs'));
    }

    public function toggle(Request $request, Job $job): RedirectResponse
    {
        $jobSeeker = $request->user()->jobSeeker()->firstOrCreate(['user_id' => $request->user()->id]);

        if ($jobSeeker->savedJobs()->where('job_id', $job->id)->exists()) {
            $jobSeeker->savedJobs()->detach($job->id);
            $message = 'Job removed from saved jobs.';
        } else {
            $jobSeeker->savedJobs()->attach($job->id);
            $message = 'Job saved to your bookmarks.';
        }

        return back()->with('success', $message);
    }
}
