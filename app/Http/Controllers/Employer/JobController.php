<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\ServiceCategory;
use App\Models\Skill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobController extends Controller
{
    public function index(Request $request): View
    {
        $employer = $request->user()->employer()->firstOrFail();
        $jobs = $employer->jobs()->withCount('applications')->latest()->paginate(12);

        return view('employer.jobs.index', compact('jobs', 'employer'));
    }

    public function create(): View
    {
        $categories = ServiceCategory::active()->orderBy('sort_order')->get();
        $skills = Skill::where('is_active', true)->orderBy('name')->get();

        return view('employer.jobs.create', compact('categories', 'skills'));
    }

    public function store(Request $request): RedirectResponse
    {
        $employer = $request->user()->employer()->firstOrFail();

        $validated = $this->validateJob($request);
        $category = ! empty($validated['service_category_id'])
            ? ServiceCategory::find($validated['service_category_id'])
            : null;

        $job = Job::create([
            'employer_id' => $employer->id,
            'service_category_id' => $validated['service_category_id'] ?? null,
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']) . '-' . Str::lower(Str::random(6)),
            'company_name_snapshot' => $employer->company_name,
            'category_name' => $validated['category_name'] ?? $category?->name ?? 'General',
            'description' => $validated['description'],
            'required_qualifications' => $validated['required_qualifications'] ?? null,
            'experience_min_years' => $validated['experience_min_years'],
            'experience_max_years' => $validated['experience_max_years'] ?? null,
            'salary_min' => $validated['salary_min'] ?? null,
            'salary_max' => $validated['salary_max'] ?? null,
            'salary_currency' => $validated['salary_currency'] ?? 'INR',
            'salary_period' => $validated['salary_period'],
            'employment_type' => $validated['employment_type'],
            'vacancies_count' => $validated['vacancies_count'],
            'location_city' => $validated['location_city'],
            'location_state' => $validated['location_state'] ?? null,
            'location_country' => $validated['location_country'] ?? 'India',
            'work_mode' => $validated['work_mode'],
            'application_deadline' => $validated['application_deadline'] ?? null,
            'status' => $validated['status'],
            'published_at' => $validated['status'] === Job::STATUS_ACTIVE ? now() : null,
        ]);

        $job->skills()->sync($validated['skills'] ?? []);

        return redirect()->route('employer.jobs.index')->with('success', 'Job vacancy created successfully.');
    }

    public function edit(Job $job): View
    {
        $this->authorize('update', $job);
        $job->load('skills');
        $categories = ServiceCategory::active()->orderBy('sort_order')->get();
        $skills = Skill::where('is_active', true)->orderBy('name')->get();

        return view('employer.jobs.edit', compact('job', 'categories', 'skills'));
    }

    public function update(Request $request, Job $job): RedirectResponse
    {
        $this->authorize('update', $job);

        $validated = $this->validateJob($request);
        $category = ! empty($validated['service_category_id'])
            ? ServiceCategory::find($validated['service_category_id'])
            : null;

        $job->update([
            'service_category_id' => $validated['service_category_id'] ?? null,
            'title' => $validated['title'],
            'category_name' => $validated['category_name'] ?? $category?->name ?? $job->category_name,
            'description' => $validated['description'],
            'required_qualifications' => $validated['required_qualifications'] ?? null,
            'experience_min_years' => $validated['experience_min_years'],
            'experience_max_years' => $validated['experience_max_years'] ?? null,
            'salary_min' => $validated['salary_min'] ?? null,
            'salary_max' => $validated['salary_max'] ?? null,
            'salary_currency' => $validated['salary_currency'] ?? 'INR',
            'salary_period' => $validated['salary_period'],
            'employment_type' => $validated['employment_type'],
            'vacancies_count' => $validated['vacancies_count'],
            'location_city' => $validated['location_city'],
            'location_state' => $validated['location_state'] ?? null,
            'location_country' => $validated['location_country'] ?? 'India',
            'work_mode' => $validated['work_mode'],
            'application_deadline' => $validated['application_deadline'] ?? null,
            'status' => $validated['status'],
            'published_at' => $job->published_at ?? ($validated['status'] === Job::STATUS_ACTIVE ? now() : null),
        ]);

        $job->skills()->sync($validated['skills'] ?? []);

        return redirect()->route('employer.jobs.index')->with('success', 'Job vacancy updated.');
    }

    public function toggleStatus(Request $request, Job $job): RedirectResponse
    {
        $this->authorize('update', $job);

        $validated = $request->validate([
            'status' => ['required', Rule::in([Job::STATUS_ACTIVE, Job::STATUS_PAUSED, Job::STATUS_CLOSED])],
        ]);

        $job->update([
            'status' => $validated['status'],
            'published_at' => $job->published_at ?? ($validated['status'] === Job::STATUS_ACTIVE ? now() : null),
        ]);

        return back()->with('success', "Vacancy status changed to {$validated['status']}.");
    }

    public function destroy(Job $job): RedirectResponse
    {
        $this->authorize('delete', $job);
        $job->delete();

        return redirect()->route('employer.jobs.index')->with('success', 'Job vacancy removed.');
    }

    private function validateJob(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'service_category_id' => ['nullable', 'exists:service_categories,id'],
            'category_name' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:15000'],
            'required_qualifications' => ['nullable', 'string', 'max:3000'],
            'experience_min_years' => ['required', 'integer', 'min:0', 'max:50'],
            'experience_max_years' => ['nullable', 'integer', 'gte:experience_min_years', 'max:50'],
            'salary_min' => ['nullable', 'numeric', 'min:0'],
            'salary_max' => ['nullable', 'numeric', 'gte:salary_min'],
            'salary_currency' => ['nullable', 'string', 'max:10'],
            'salary_period' => ['required', Rule::in(['monthly', 'yearly', 'hourly'])],
            'employment_type' => ['required', Rule::in(Job::EMPLOYMENT_TYPES)],
            'vacancies_count' => ['required', 'integer', 'min:1', 'max:500'],
            'location_city' => ['required', 'string', 'max:100'],
            'location_state' => ['nullable', 'string', 'max:100'],
            'location_country' => ['nullable', 'string', 'max:100'],
            'work_mode' => ['required', Rule::in(Job::WORK_MODES)],
            'application_deadline' => ['nullable', 'date'],
            'status' => ['required', Rule::in([Job::STATUS_DRAFT, Job::STATUS_ACTIVE, Job::STATUS_PAUSED, Job::STATUS_CLOSED])],
            'skills' => ['nullable', 'array'],
            'skills.*' => ['exists:skills,id'],
        ]);
    }
}
