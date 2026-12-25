@extends('layouts.dashboard')

@section('page-title', 'Employer Dashboard')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 wb-card p-5">
    <div>
        <div class="text-sm font-bold text-slate-900">{{ $employer->company_name }}</div>
        <div class="text-xs text-slate-500">Verification Status: <x-status-badge :status="$employer->verification_status" /></div>
    </div>
    <a href="{{ route('employer.jobs.create') }}" class="wb-btn-primary text-xs">Post New Job Vacancy</a>
</div>

<div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
    <div class="wb-card p-4"><div class="text-xs text-slate-500">Active Jobs</div><div class="mt-1 text-2xl font-bold">{{ $metrics['active_jobs'] }}</div></div>
    <div class="wb-card p-4"><div class="text-xs text-slate-500">Total Jobs</div><div class="mt-1 text-2xl font-bold">{{ $metrics['total_jobs'] }}</div></div>
    <div class="wb-card p-4"><div class="text-xs text-slate-500">Applications</div><div class="mt-1 text-2xl font-bold text-indigo-600">{{ $metrics['total_applications'] }}</div></div>
    <div class="wb-card p-4"><div class="text-xs text-slate-500">Shortlisted</div><div class="mt-1 text-2xl font-bold text-amber-600">{{ $metrics['shortlisted'] }}</div></div>
    <div class="wb-card p-4"><div class="text-xs text-slate-500">Interviews</div><div class="mt-1 text-2xl font-bold text-indigo-700">{{ $metrics['interviews'] }}</div></div>
    <div class="wb-card p-4"><div class="text-xs text-slate-500">Selected</div><div class="mt-1 text-2xl font-bold text-emerald-600">{{ $metrics['hired'] }}</div></div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="wb-card p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-slate-900">Recent Applicants</h2>
            <a href="{{ route('employer.applicants.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Manage all</a>
        </div>
        <div class="space-y-3">
            @forelse($recentApplications as $app)
                <div class="flex items-center justify-between rounded-lg border border-slate-200 p-3">
                    <div>
                        <div class="font-semibold text-sm">{{ $app->jobSeeker->user->name }}</div>
                        <div class="text-xs text-slate-500">{{ $app->job->title }} &bull; {{ $app->applied_at->format('d M Y') }}</div>
                    </div>
                    <x-status-badge :status="$app->status" />
                </div>
            @empty
                <p class="text-sm text-slate-500">No applications received yet.</p>
            @endforelse
        </div>
    </div>

    <div class="wb-card p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-slate-900">Recent Vacancies</h2>
            <a href="{{ route('employer.jobs.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">All vacancies</a>
        </div>
        <div class="space-y-3">
            @forelse($jobs as $job)
                <div class="flex items-center justify-between rounded-lg border border-slate-200 p-3">
                    <div>
                        <div class="font-semibold text-sm">{{ $job->title }}</div>
                        <div class="text-xs text-slate-500">{{ $job->applications_count }} applicants &bull; {{ $job->location_city }}</div>
                    </div>
                    <x-status-badge :status="$job->status" />
                </div>
            @empty
                <p class="text-sm text-slate-500">No vacancies posted yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
