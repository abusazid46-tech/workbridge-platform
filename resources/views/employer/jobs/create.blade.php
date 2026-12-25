@extends('layouts.dashboard')

@section('page-title', 'Post Job Vacancy')

@section('content')
<div class="max-w-4xl wb-card p-6 sm:p-8">
    <form method="POST" action="{{ route('employer.jobs.store') }}" class="space-y-4">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div><label class="wb-label">Job Title</label><input name="title" value="{{ old('title') }}" required class="wb-input"></div>
            <div>
                <label class="wb-label">Related Service Category (optional)</label>
                <select name="service_category_id" class="wb-input">
                    <option value="">General / Corporate</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ old('service_category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div><label class="wb-label">Category Label</label><input name="category_name" value="{{ old('category_name', 'Operations & Technical') }}" required class="wb-input"></div>
            <div>
                <label class="wb-label">Employment Type</label>
                <select name="employment_type" required class="wb-input">
                    @foreach(\App\Models\Job::EMPLOYMENT_TYPES as $type)
                        <option value="{{ $type }}" {{ old('employment_type') === $type ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $type)) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="wb-label">Work Mode</label>
                <select name="work_mode" required class="wb-input">
                    @foreach(\App\Models\Job::WORK_MODES as $mode)
                        <option value="{{ $mode }}" {{ old('work_mode') === $mode ? 'selected' : '' }}>{{ ucfirst($mode) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div><label class="wb-label">Job Description</label><textarea name="description" rows="5" required class="wb-input">{{ old('description') }}</textarea></div>
        <div><label class="wb-label">Required Qualifications</label><textarea name="required_qualifications" rows="2" class="wb-input">{{ old('required_qualifications') }}</textarea></div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div><label class="wb-label">Min Exp (Yrs)</label><input name="experience_min_years" type="number" min="0" value="{{ old('experience_min_years', 0) }}" required class="wb-input"></div>
            <div><label class="wb-label">Max Exp (Yrs)</label><input name="experience_max_years" type="number" min="0" value="{{ old('experience_max_years') }}" class="wb-input"></div>
            <div><label class="wb-label">Vacancies</label><input name="vacancies_count" type="number" min="1" value="{{ old('vacancies_count', 1) }}" required class="wb-input"></div>
            <div><label class="wb-label">Deadline</label><input name="application_deadline" type="date" value="{{ old('application_deadline') }}" class="wb-input"></div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div><label class="wb-label">Salary Min</label><input name="salary_min" type="number" step="0.01" value="{{ old('salary_min') }}" class="wb-input"></div>
            <div><label class="wb-label">Salary Max</label><input name="salary_max" type="number" step="0.01" value="{{ old('salary_max') }}" class="wb-input"></div>
            <div>
                <label class="wb-label">Salary Period</label>
                <select name="salary_period" class="wb-input">
                    <option value="monthly">Monthly</option>
                    <option value="yearly">Yearly</option>
                    <option value="hourly">Hourly</option>
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div><label class="wb-label">City</label><input name="location_city" value="{{ old('location_city') }}" required class="wb-input"></div>
            <div><label class="wb-label">State</label><input name="location_state" value="{{ old('location_state') }}" class="wb-input"></div>
            <div>
                <label class="wb-label">Publish Status</label>
                <select name="status" class="wb-input">
                    <option value="active">Active (Publish Immediately)</option>
                    <option value="draft">Draft</option>
                    <option value="paused">Paused</option>
                </select>
            </div>
        </div>
        <div>
            <label class="wb-label">Required Skills</label>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 rounded-lg border border-slate-200 p-3 max-h-40 overflow-y-auto">
                @foreach($skills as $skill)
                    <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="skills[]" value="{{ $skill->id }}"> {{ $skill->name }}</label>
                @endforeach
            </div>
        </div>
        <button type="submit" class="wb-btn-primary">Publish Vacancy</button>
    </form>
</div>
@endsection
