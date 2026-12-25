@extends('layouts.app')

@section('title', 'Find Jobs — WorkBridge')

@section('content')
<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
    <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">Find Jobs</h1>
    <p class="mt-1 text-sm text-slate-600">Filter live opportunities by keyword, location, salary, experience, and work mode.</p>

    <form method="GET" action="{{ route('jobs.index') }}" class="wb-card mt-6 p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Keyword or company" class="wb-input">
        <input type="text" name="location" value="{{ request('location') }}" placeholder="City or state" class="wb-input">
        <select name="category" class="wb-input">
            <option value="">All Categories</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" {{ request('category') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
            @endforeach
        </select>
        <select name="employment_type" class="wb-input">
            <option value="">Any Employment Type</option>
            @foreach(\App\Models\Job::EMPLOYMENT_TYPES as $type)
                <option value="{{ $type }}" {{ request('employment_type') === $type ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $type)) }}</option>
            @endforeach
        </select>
        <select name="work_mode" class="wb-input">
            <option value="">Any Work Mode</option>
            @foreach(\App\Models\Job::WORK_MODES as $mode)
                <option value="{{ $mode }}" {{ request('work_mode') === $mode ? 'selected' : '' }}>{{ ucfirst($mode) }}</option>
            @endforeach
        </select>
        <input type="number" name="salary_min" value="{{ request('salary_min') }}" placeholder="Minimum salary" class="wb-input">
        <input type="number" name="experience" value="{{ request('experience') }}" placeholder="Max required exp (yrs)" class="wb-input">
        <div class="flex gap-2">
            <select name="sort" class="wb-input">
                <option value="">Latest</option>
                <option value="salary_desc" {{ request('sort') === 'salary_desc' ? 'selected' : '' }}>Highest Salary</option>
                <option value="deadline" {{ request('sort') === 'deadline' ? 'selected' : '' }}>Closing Soon</option>
            </select>
            <button type="submit" class="wb-btn-primary shrink-0">Filter</button>
        </div>
    </form>

    <div class="mt-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($jobs as $job)
            <div class="wb-card p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="rounded bg-slate-100 px-2.5 py-0.5 font-semibold text-slate-700">{{ ucwords(str_replace('_', ' ', $job->employment_type)) }}</span>
                        <span class="rounded bg-indigo-50 px-2.5 py-0.5 font-semibold text-indigo-700">{{ ucfirst($job->work_mode) }}</span>
                    </div>
                    <h2 class="mt-3 text-lg font-bold text-slate-900">
                        <a href="{{ route('jobs.show', $job->slug) }}" class="hover:text-indigo-600">{{ $job->title }}</a>
                    </h2>
                    <p class="text-sm font-medium text-slate-700">{{ $job->company_name_snapshot }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $job->location_city }} &bull; {{ $job->experience_min_years }}+ yrs exp &bull; {{ $job->vacancies_count }} openings</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                    <span class="font-semibold text-slate-800">
                        @if($job->salary_min || $job->salary_max)
                            {{ $job->salary_currency }} {{ number_format($job->salary_min ?? 0, 0) }} - {{ number_format($job->salary_max ?? $job->salary_min ?? 0, 0) }}
                        @else
                            Negotiable
                        @endif
                    </span>
                    <a href="{{ route('jobs.show', $job->slug) }}" class="font-semibold text-indigo-600 hover:underline">Apply / View &rarr;</a>
                </div>
            </div>
        @empty
            <div class="col-span-full wb-card p-10 text-center text-sm text-slate-500">No job vacancies matched your filters.</div>
        @endforelse
    </div>

    <div class="mt-6">{{ $jobs->links() }}</div>
</div>
@endsection
