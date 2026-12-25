<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobSeeker;
use App\Services\JobApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApplicantController extends Controller
{
    public function index(Request $request): View
    {
        $employer = $request->user()->employer()->firstOrFail();
        $jobs = $employer->jobs()->orderByDesc('id')->get();
        $jobIds = $jobs->pluck('id');

        $query = JobApplication::with(['job', 'jobSeeker.user', 'jobSeeker.skills', 'interviews', 'offer'])
            ->whereIn('job_id', $jobIds);

        if ($jobId = $request->input('job_id')) {
            $query->where('job_id', $jobId);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $applications = $query->latest('applied_at')->paginate(15)->withQueryString();

        return view('employer.applicants.index', compact('applications', 'jobs'));
    }

    public function updateStatus(Request $request, JobApplication $application, JobApplicationService $service): RedirectResponse
    {
        $this->authorize('manageByEmployer', $application);

        $validated = $request->validate([
            'status' => ['required', Rule::in(JobApplication::STATUSES)],
            'employer_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $service->updateStatus($application, $validated['status'], $validated['employer_notes'] ?? null);

        return back()->with('success', 'Candidate status updated.');
    }

    public function scheduleInterview(Request $request, JobApplication $application, JobApplicationService $service): RedirectResponse
    {
        $this->authorize('manageByEmployer', $application);

        $validated = $request->validate([
            'scheduled_at' => ['required', 'date', 'after:now'],
            'mode' => ['required', Rule::in(['in_person', 'video', 'phone'])],
            'location_or_link' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1500'],
        ]);

        $service->scheduleInterview($application, $request->user(), $validated);

        return back()->with('success', 'Interview scheduled and candidate notified.');
    }

    public function issueOffer(Request $request, JobApplication $application, JobApplicationService $service): RedirectResponse
    {
        $this->authorize('manageByEmployer', $application);

        $validated = $request->validate([
            'offered_salary' => ['required', 'numeric', 'min:0'],
            'salary_currency' => ['nullable', 'string', 'max:10'],
            'joining_date' => ['nullable', 'date'],
            'offer_details' => ['nullable', 'string', 'max:2500'],
        ]);

        $service->issueOffer($application, $validated);

        return back()->with('success', 'Employment offer issued.');
    }

    public function candidates(Request $request): View
    {
        $query = JobSeeker::with(['user', 'skills'])
            ->where('is_available_for_hire', true)
            ->whereHas('user', fn ($q) => $q->where('status', 'active'));

        if ($keyword = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($keyword) {
                $q->where('headline', 'like', "%{$keyword}%")
                    ->orWhere('highest_qualification', 'like', "%{$keyword}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$keyword}%"))
                    ->orWhereHas('skills', fn ($sq) => $sq->where('name', 'like', "%{$keyword}%"));
            });
        }

        if ($location = trim((string) $request->input('location'))) {
            $query->where('current_location', 'like', "%{$location}%");
        }

        if ($minExp = $request->input('min_experience')) {
            $query->where('total_experience_years', '>=', (int) $minExp);
        }

        $candidates = $query->latest()->paginate(12)->withQueryString();

        return view('employer.candidates.index', compact('candidates'));
    }
}
