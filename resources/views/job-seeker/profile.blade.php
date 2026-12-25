@extends('layouts.dashboard')

@section('page-title', 'Resume & Professional Profile')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 wb-card p-6">
        <h2 class="text-base font-bold text-slate-900">Career Summary &amp; Resume (PDF)</h2>
        <form method="POST" action="{{ route('job-seeker.profile.update') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="wb-label">Professional Headline</label>
                <input name="headline" type="text" value="{{ old('headline', $jobSeeker->headline) }}" placeholder="e.g., Senior Electrician / Full-Stack PHP Developer" class="wb-input">
            </div>
            <div>
                <label class="wb-label">Career Summary</label>
                <textarea name="summary" rows="3" class="wb-input">{{ old('summary', $jobSeeker->summary) }}</textarea>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="wb-label">Experience (Years)</label>
                    <input name="total_experience_years" type="number" min="0" value="{{ old('total_experience_years', $jobSeeker->total_experience_years) }}" required class="wb-input">
                </div>
                <div>
                    <label class="wb-label">Highest Qualification</label>
                    <input name="highest_qualification" type="text" value="{{ old('highest_qualification', $jobSeeker->highest_qualification) }}" class="wb-input">
                </div>
                <div>
                    <label class="wb-label">Current Location</label>
                    <input name="current_location" type="text" value="{{ old('current_location', $jobSeeker->current_location) }}" class="wb-input">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="wb-label">Expected Salary Min</label>
                    <input name="expected_salary_min" type="number" step="0.01" value="{{ old('expected_salary_min', $jobSeeker->expected_salary_min) }}" class="wb-input">
                </div>
                <div>
                    <label class="wb-label">Expected Salary Max</label>
                    <input name="expected_salary_max" type="number" step="0.01" value="{{ old('expected_salary_max', $jobSeeker->expected_salary_max) }}" class="wb-input">
                </div>
            </div>
            <div>
                <label class="wb-label">Certifications (comma-separated)</label>
                <input name="certifications" type="text" value="{{ old('certifications', implode(', ', $jobSeeker->certifications_json ?? [])) }}" class="wb-input">
            </div>
            <div>
                <label class="wb-label">Skills</label>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 rounded-lg border border-slate-200 p-3 max-h-44 overflow-y-auto">
                    @php $selectedSkillIds = $jobSeeker->skills->pluck('id')->all(); @endphp
                    @foreach($skills as $skill)
                        <label class="flex items-center gap-2 text-xs text-slate-700">
                            <input type="checkbox" name="skills[]" value="{{ $skill->id }}" {{ in_array($skill->id, $selectedSkillIds, true) ? 'checked' : '' }}>
                            {{ $skill->name }}
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="wb-label">Upload CV / Resume (PDF only, max 5MB)</label>
                    <input name="cv" type="file" accept="application/pdf" class="wb-input">
                    @if($jobSeeker->cv_path)
                        <a href="{{ route('documents.job-seeker-cv', $jobSeeker) }}" class="mt-1 inline-block text-xs font-semibold text-indigo-600 hover:underline">Download current CV ({{ $jobSeeker->cv_original_name }})</a>
                    @endif
                </div>
                <div>
                    <label class="wb-label">Profile Photo (JPG/PNG)</label>
                    <input name="avatar" type="file" accept="image/*" class="wb-input">
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_available_for_hire" value="1" {{ $jobSeeker->is_available_for_hire ? 'checked' : '' }}>
                Make my profile visible to verified employers
            </label>
            <button type="submit" class="wb-btn-primary">Save Profile</button>
        </form>
    </div>

    <div class="space-y-6">
        <div class="wb-card p-5">
            <h3 class="text-sm font-bold text-slate-900">Education</h3>
            <ul class="mt-3 space-y-2 text-xs">
                @foreach($jobSeeker->educations as $edu)
                    <li class="flex items-start justify-between rounded border border-slate-200 p-2.5">
                        <div>
                            <div class="font-semibold">{{ $edu->degree }}</div>
                            <div class="text-slate-500">{{ $edu->institution }} ({{ $edu->start_year }} - {{ $edu->end_year }})</div>
                        </div>
                        <form method="POST" action="{{ route('job-seeker.profile.education.destroy', $edu) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-rose-600 hover:underline">Remove</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <form method="POST" action="{{ route('job-seeker.profile.education.store') }}" class="mt-4 space-y-2.5">
                @csrf
                <input name="institution" type="text" placeholder="Institution" required class="wb-input">
                <input name="degree" type="text" placeholder="Degree / Diploma" required class="wb-input">
                <div class="grid grid-cols-2 gap-2">
                    <input name="start_year" type="number" placeholder="Start Year" class="wb-input">
                    <input name="end_year" type="number" placeholder="End Year" class="wb-input">
                </div>
                <button type="submit" class="wb-btn-secondary w-full text-xs">Add Education</button>
            </form>
        </div>

        <div class="wb-card p-5">
            <h3 class="text-sm font-bold text-slate-900">Work Experience</h3>
            <ul class="mt-3 space-y-2 text-xs">
                @foreach($jobSeeker->experiences as $exp)
                    <li class="flex items-start justify-between rounded border border-slate-200 p-2.5">
                        <div>
                            <div class="font-semibold">{{ $exp->job_title }}</div>
                            <div class="text-slate-500">{{ $exp->company_name }}</div>
                        </div>
                        <form method="POST" action="{{ route('job-seeker.profile.experience.destroy', $exp) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-rose-600 hover:underline">Remove</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <form method="POST" action="{{ route('job-seeker.profile.experience.store') }}" class="mt-4 space-y-2.5">
                @csrf
                <input name="company_name" type="text" placeholder="Company Name" required class="wb-input">
                <input name="job_title" type="text" placeholder="Job Title" required class="wb-input">
                <div class="grid grid-cols-2 gap-2">
                    <input name="start_date" type="date" class="wb-input">
                    <input name="end_date" type="date" class="wb-input">
                </div>
                <button type="submit" class="wb-btn-secondary w-full text-xs">Add Experience</button>
            </form>
        </div>
    </div>
</div>
@endsection
