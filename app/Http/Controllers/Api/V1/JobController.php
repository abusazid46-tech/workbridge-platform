<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\JobResource;
use App\Models\Job;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class JobController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Job::open()->with(['employer', 'skills']);

        if ($keyword = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('company_name_snapshot', 'like', "%{$keyword}%");
            });
        }

        if ($location = trim((string) $request->query('location'))) {
            $query->where('location_city', 'like', "%{$location}%");
        }

        if ($workMode = $request->query('work_mode')) {
            $query->where('work_mode', $workMode);
        }

        if ($type = $request->query('employment_type')) {
            $query->where('employment_type', $type);
        }

        $jobs = $query->latest('published_at')->paginate(min((int) $request->query('per_page', 15), 50));

        return $this->paginated($jobs, JobResource::collection($jobs), 'Jobs retrieved.');
    }

    public function show(Job $job): JsonResponse
    {
        $job->load(['employer', 'skills']);

        return $this->ok(new JobResource($job), 'Job details retrieved.');
    }

    public function store(Request $request): JsonResponse
    {
        $employer = $request->user()->employer;
        if (! $employer) {
            return $this->fail('Only employers can post jobs.', 403);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category_name' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:15000'],
            'required_qualifications' => ['nullable', 'string', 'max:3000'],
            'experience_min_years' => ['required', 'integer', 'min:0', 'max:50'],
            'salary_min' => ['nullable', 'numeric', 'min:0'],
            'salary_max' => ['nullable', 'numeric', 'gte:salary_min'],
            'employment_type' => ['required', Rule::in(Job::EMPLOYMENT_TYPES)],
            'vacancies_count' => ['required', 'integer', 'min:1', 'max:500'],
            'location_city' => ['required', 'string', 'max:100'],
            'work_mode' => ['required', Rule::in(Job::WORK_MODES)],
            'application_deadline' => ['nullable', 'date'],
        ]);

        $job = Job::create([
            ...$validated,
            'employer_id' => $employer->id,
            'slug' => Str::slug($validated['title']) . '-' . Str::lower(Str::random(6)),
            'company_name_snapshot' => $employer->company_name,
            'status' => Job::STATUS_ACTIVE,
            'published_at' => now(),
        ]);

        return $this->ok(new JobResource($job->load('skills')), 'Job vacancy created.', 201);
    }

    public function update(Request $request, Job $job): JsonResponse
    {
        $this->authorize('update', $job);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:180'],
            'description' => ['sometimes', 'string', 'max:15000'],
            'status' => ['sometimes', Rule::in([Job::STATUS_DRAFT, Job::STATUS_ACTIVE, Job::STATUS_PAUSED, Job::STATUS_CLOSED])],
            'vacancies_count' => ['sometimes', 'integer', 'min:1', 'max:500'],
        ]);

        $job->update($validated);

        return $this->ok(new JobResource($job->fresh('skills')), 'Job updated.');
    }
}
