@extends('layouts.dashboard')

@section('page-title', 'Edit Job Vacancy')

@section('content')
<div class="max-w-4xl wb-card p-6 sm:p-8">
    <form method="POST" action="{{ route('employer.jobs.update', $job) }}" class="space-y-4">
        @csrf @method('PUT')
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div><label class="wb-label">Job Title</label><input name="title" value="{{ old('title', $job->title) }}" required class="wb-input"></div>
            <div>
                <label class="wb-label">Related Service Category</label>
                <select name="service_category_id" class="wb-input">
                    <option value="">General</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ old('service_category_id', $job->service_category_id) == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div><label class="wb-label">Category Label</label><input name="category_name" value="{{ old('category_name', $job->category_name) }}" required class="wb-input"></div>
            <div>
                <label class="wb-label">Employment Type</label>
                <select name="employment_type" required class="wb-input">
                    @foreach(\App\Models\Job::EMPLOYMENT_TYPES as $type)
                        <option value="{{ $type }}" {{ old('employment_type', $job->employment_type) === $type ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $type)) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="wb-label">Work Mode</label>
                <select name="work_mode" required class="wb-input">
                    @foreach(\App\Models\Job::WORK_MODES as $mode)
                        <option value="{{ $mode }}" {{ old('work_mode', $job->work_mode) === $mode ? 'selected' : '' }}>{{ ucfirst($mode) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div><label class="wb-label">Job Description</label><textarea name="description" rows="5" required class="wb-input">{{ old('description', $job->description) }}</textarea></div>
        <div><label class="wb-label">Required Qualifications</label><textarea name="required_qualifications" rows="2" class="wb-input">{{ old('required_qualifications', $job->required_qualifications) }}</textarea></div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div><label class="wb-label">Min Exp</label><input name="experience_min_years" type="number" min="0" value="{{ old('experience_min_years', $job->experience_min_years) }}" required class="wb-input"></div>
            <div><label class="wb-label">Max Exp</label><input name="experience_max_years" type="number" min="0" value="{{ old('experience_max_years', $job->experience_max_years) }}" class="wb-input"></div>
            <div><label class="wb-label">Vacancies</label><input name="vacancies_count" type="number" min="1" value="{{ old('vacancies_count', $job->vacancies_count) }}" required class="wb-input"></div>
            <div><label class="wb-label">Deadline</label><input name="application_deadline" type="date" value="{{ old('application_deadline', $job->application_deadline?->toDateString()) }}" class="wb-input"></div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div><label class="wb-label">Salary Min</label><input name="salary_min" type="number" step="0.01" value="{{ old('salary_min', $job->salary_min) }}" class="wb-input"></div>
            <div><label class="wb-label">Salary Max</label><input name="salary_max" type="number" step="0.01" value="{{ old('salary_max', $job->salary_max) }}" class="wb-input"></div>
            <div>
                <label class="wb-label">Salary Period</label>
                <select name="salary_period" class="wb-input">
                    @foreach(['monthly', 'yearly', 'hourly'] as $period)
                        <option value="{{ $period }}" {{ old('salary_period', $job->salary_period) === $period ? 'selected' : '' }}>{{ ucfirst($period) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div><label class="wb-label">City</label><input name="location_city" value="{{ old('location_city', $job->location_city) }}" required class="wb-input"></div>
            <div><label class="wb-label">State</label><input name="location_state" value="{{ old('location_state', $job->location_state) }}" class="wb-input"></div>
            <div>
                <label class="wb-label">Status</label>
                <select name="status" class="wb-input">
                    @foreach(['active', 'draft', 'paused', 'closed'] as $st)
                        <option value="{{ $st }}" {{ old('status', $job->status) === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        @php $selected = $job->skills->pluck('id')->all(); @endphp
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 rounded-lg border border-slate-200 p-3 max-h-40 overflow-y-auto">
            @foreach($skills as $skill)
                <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="skills[]" value="{{ $skill->id }}" {{ in_array($skill->id, $selected, true) ? 'checked' : '' }}> {{ $skill->name }}</label>
            @endforeach
        </div>
        <button type="submit" class="wb-btn-primary">Update Vacancy</button>
    </form>
</div>
@endsection
