@extends('layouts.dashboard')

@section('page-title', 'Job Seeker Dashboard')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="wb-card p-5"><div class="text-xs text-slate-500">Total Applications</div><div class="mt-1 text-2xl font-bold">{{ $metrics['total_applications'] }}</div></div>
    <div class="wb-card p-5"><div class="text-xs text-slate-500">Shortlisted</div><div class="mt-1 text-2xl font-bold text-indigo-600">{{ $metrics['shortlisted'] }}</div></div>
    <div class="wb-card p-5"><div class="text-xs text-slate-500">Interviews Scheduled</div><div class="mt-1 text-2xl font-bold text-amber-600">{{ $metrics['interviews'] }}</div></div>
    <div class="wb-card p-5"><div class="text-xs text-slate-500">Offers / Selected</div><div class="mt-1 text-2xl font-bold text-emerald-600">{{ $metrics['selected'] }}</div></div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="wb-card p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-slate-900">Recent Applications</h2>
            <a href="{{ route('job-seeker.applications.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">View all</a>
        </div>
        <div class="space-y-3">
            @forelse($recentApplications as $app)
                <div class="flex items-center justify-between rounded-lg border border-slate-200 p-3">
                    <div>
                        <div class="font-semibold text-sm text-slate-900">{{ $app->job->title }}</div>
                        <div class="text-xs text-slate-500">{{ $app->job->company_name_snapshot }} &bull; {{ $app->applied_at->format('d M Y') }}</div>
                    </div>
                    <x-status-badge :status="$app->status" />
                </div>
            @empty
                <p class="text-sm text-slate-500">You have not applied to any jobs yet.</p>
            @endforelse
        </div>
    </div>

    <div class="wb-card p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-slate-900">Latest Open Vacancies</h2>
            <a href="{{ route('jobs.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Find Jobs</a>
        </div>
        <div class="space-y-3">
            @forelse($recommendedJobs as $job)
                <div class="flex items-center justify-between rounded-lg border border-slate-200 p-3">
                    <div>
                        <div class="font-semibold text-sm text-slate-900">{{ $job->title }}</div>
                        <div class="text-xs text-slate-500">{{ $job->company_name_snapshot }} &bull; {{ $job->location_city }}</div>
                    </div>
                    <a href="{{ route('jobs.show', $job->slug) }}" class="wb-btn-secondary text-xs py-1.5 px-3">View</a>
                </div>
            @empty
                <p class="text-sm text-slate-500">No active jobs available right now.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
