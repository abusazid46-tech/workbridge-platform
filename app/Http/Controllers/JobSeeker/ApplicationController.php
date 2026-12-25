<?php

namespace App\Http\Controllers\JobSeeker;

use App\Http\Controllers\Controller;
use App\Models\EmploymentOffer;
use App\Models\Job;
use App\Models\JobApplication;
use App\Services\JobApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $jobSeeker = $request->user()->jobSeeker()->firstOrCreate(['user_id' => $request->user()->id]);

        $applications = $jobSeeker->applications()
            ->with(['job.employer', 'interviews', 'offer'])
            ->latest('applied_at')
            ->paginate(12);

        return view('job-seeker.applications.index', compact('applications'));
    }

    public function store(Request $request, Job $job, JobApplicationService $service): RedirectResponse
    {
        $jobSeeker = $request->user()->jobSeeker()->firstOrCreate(['user_id' => $request->user()->id]);

        $validated = $request->validate([
            'cover_letter' => ['nullable', 'string', 'max:3000'],
            'cv' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        $service->apply(
            job: $job,
            jobSeeker: $jobSeeker,
            coverLetter: $validated['cover_letter'] ?? null,
            cvFile: $request->file('cv')
        );

        return redirect()->route('job-seeker.applications.index')
            ->with('success', 'Your application has been submitted successfully.');
    }

    public function withdraw(Request $request, JobApplication $application, JobApplicationService $service): RedirectResponse
    {
        $jobSeeker = $request->user()->jobSeeker;
        abort_unless($jobSeeker && $application->job_seeker_id === $jobSeeker->id, 403);

        $service->updateStatus($application, 'Withdrawn', 'Withdrawn by candidate.');

        return back()->with('success', 'Application withdrawn.');
    }

    public function respondOffer(Request $request, EmploymentOffer $offer): RedirectResponse
    {
        $jobSeeker = $request->user()->jobSeeker;
        abort_unless($jobSeeker && $offer->application->job_seeker_id === $jobSeeker->id, 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['accepted', 'declined'])],
        ]);

        $offer->update([
            'status' => $validated['status'],
            'responded_at' => now(),
        ]);

        return back()->with('success', 'Offer response recorded.');
    }
}
