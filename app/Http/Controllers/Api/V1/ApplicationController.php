<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\ApplicationResource;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\Role;
use App\Services\JobApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ApplicationController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasRole(Role::JOB_SEEKER) && $user->jobSeeker) {
            $apps = $user->jobSeeker->applications()->with(['job', 'jobSeeker.user'])->latest('applied_at')->paginate(15);

            return $this->paginated($apps, ApplicationResource::collection($apps), 'Applications retrieved.');
        }

        if ($user->hasRole(Role::EMPLOYER) && $user->employer) {
            $jobIds = $user->employer->jobs()->pluck('id');
            $apps = JobApplication::whereIn('job_id', $jobIds)->with(['job', 'jobSeeker.user'])->latest('applied_at')->paginate(15);

            return $this->paginated($apps, ApplicationResource::collection($apps), 'Employer applicants retrieved.');
        }

        if ($user->hasRole(Role::SUPER_ADMIN)) {
            $apps = JobApplication::with(['job', 'jobSeeker.user'])->latest('applied_at')->paginate(15);

            return $this->paginated($apps, ApplicationResource::collection($apps), 'All applications retrieved.');
        }

        return $this->fail('Forbidden.', 403);
    }

    public function store(Request $request, Job $job, JobApplicationService $service): JsonResponse
    {
        $jobSeeker = $request->user()->jobSeeker;
        if (! $jobSeeker) {
            return $this->fail('Only job seekers can apply for vacancies.', 403);
        }

        $validated = $request->validate([
            'cover_letter' => ['nullable', 'string', 'max:3000'],
            'cv' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        $application = $service->apply(
            $job,
            $jobSeeker,
            $validated['cover_letter'] ?? null,
            $request->file('cv')
        );

        return $this->ok(new ApplicationResource($application->load(['job', 'jobSeeker.user'])), 'Application submitted.', 201);
    }

    public function updateStatus(Request $request, JobApplication $application, JobApplicationService $service): JsonResponse
    {
        $this->authorize('manageByEmployer', $application);

        $validated = $request->validate([
            'status' => ['required', Rule::in(JobApplication::STATUSES)],
            'employer_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $updated = $service->updateStatus($application, $validated['status'], $validated['employer_notes'] ?? null);

        return $this->ok(new ApplicationResource($updated->load(['job', 'jobSeeker.user'])), 'Application status updated.');
    }
}
