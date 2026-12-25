<?php

namespace App\Http\Controllers\JobSeeker;

use App\Http\Controllers\Controller;
use App\Models\JobSeekerEducation;
use App\Models\JobSeekerExperience;
use App\Models\Skill;
use App\Services\FileStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $jobSeeker = $user->jobSeeker()->with(['educations', 'experiences', 'skills'])->firstOrCreate(['user_id' => $user->id]);
        $skills = Skill::where('is_active', true)->orderBy('name')->get();

        return view('job-seeker.profile', compact('user', 'jobSeeker', 'skills'));
    }

    public function update(Request $request, FileStorageService $files): RedirectResponse
    {
        $user = $request->user();
        $jobSeeker = $user->jobSeeker()->firstOrCreate(['user_id' => $user->id]);

        $validated = $request->validate([
            'headline' => ['nullable', 'string', 'max:200'],
            'summary' => ['nullable', 'string', 'max:3000'],
            'total_experience_years' => ['required', 'integer', 'min:0', 'max:60'],
            'highest_qualification' => ['nullable', 'string', 'max:150'],
            'current_location' => ['nullable', 'string', 'max:120'],
            'preferred_locations' => ['nullable', 'string', 'max:255'],
            'expected_salary_min' => ['nullable', 'numeric', 'min:0'],
            'expected_salary_max' => ['nullable', 'numeric', 'min:0'],
            'certifications' => ['nullable', 'string', 'max:1000'],
            'is_available_for_hire' => ['nullable', 'boolean'],
            'skills' => ['nullable', 'array'],
            'skills.*' => ['exists:skills,id'],
            'cv' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $data = [
            'headline' => $validated['headline'] ?? null,
            'summary' => $validated['summary'] ?? null,
            'total_experience_years' => $validated['total_experience_years'],
            'highest_qualification' => $validated['highest_qualification'] ?? null,
            'current_location' => $validated['current_location'] ?? null,
            'preferred_locations' => $validated['preferred_locations'] ?? null,
            'expected_salary_min' => $validated['expected_salary_min'] ?? null,
            'expected_salary_max' => $validated['expected_salary_max'] ?? null,
            'is_available_for_hire' => $request->boolean('is_available_for_hire'),
            'certifications_json' => collect(explode(',', (string) ($validated['certifications'] ?? '')))
                ->map(fn ($s) => trim($s))
                ->filter()
                ->values()
                ->all(),
        ];

        if ($request->hasFile('cv')) {
            $stored = $files->storePrivateDocument($request->file('cv'), 'job-seekers/cvs');
            $data['cv_path'] = $stored['file_path'];
            $data['cv_original_name'] = $stored['original_name'];
        }

        $jobSeeker->update($data);

        if (isset($validated['skills'])) {
            $jobSeeker->skills()->sync($validated['skills']);
        } else {
            $jobSeeker->skills()->sync([]);
        }

        if ($request->hasFile('avatar')) {
            $profile = $user->profile()->firstOrCreate(['user_id' => $user->id]);
            $profile->update([
                'avatar_path' => $files->storePublicMedia($request->file('avatar'), 'avatars', $profile->avatar_path),
            ]);
        }

        return back()->with('success', 'Job seeker profile updated.');
    }

    public function storeEducation(Request $request): RedirectResponse
    {
        $jobSeeker = $request->user()->jobSeeker()->firstOrCreate(['user_id' => $request->user()->id]);

        $validated = $request->validate([
            'institution' => ['required', 'string', 'max:180'],
            'degree' => ['required', 'string', 'max:140'],
            'field_of_study' => ['nullable', 'string', 'max:140'],
            'start_year' => ['nullable', 'integer', 'min:1950', 'max:2035'],
            'end_year' => ['nullable', 'integer', 'min:1950', 'max:2035'],
            'grade' => ['nullable', 'string', 'max:50'],
        ]);

        $jobSeeker->educations()->create($validated);

        return back()->with('success', 'Education entry added.');
    }

    public function destroyEducation(Request $request, JobSeekerEducation $education): RedirectResponse
    {
        $jobSeeker = $request->user()->jobSeeker;
        abort_unless($jobSeeker && $education->job_seeker_id === $jobSeeker->id, 403);

        $education->delete();

        return back()->with('success', 'Education entry removed.');
    }

    public function storeExperience(Request $request): RedirectResponse
    {
        $jobSeeker = $request->user()->jobSeeker()->firstOrCreate(['user_id' => $request->user()->id]);

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:180'],
            'job_title' => ['required', 'string', 'max:140'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_current' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:1500'],
        ]);

        $validated['is_current'] = $request->boolean('is_current');
        if ($validated['is_current']) {
            $validated['end_date'] = null;
        }

        $jobSeeker->experiences()->create($validated);

        return back()->with('success', 'Work experience added.');
    }

    public function destroyExperience(Request $request, JobSeekerExperience $experience): RedirectResponse
    {
        $jobSeeker = $request->user()->jobSeeker;
        abort_unless($jobSeeker && $experience->job_seeker_id === $jobSeeker->id, 403);

        $experience->delete();

        return back()->with('success', 'Work experience removed.');
    }
}
