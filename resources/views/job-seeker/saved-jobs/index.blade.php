@extends('layouts.dashboard')

@section('page-title', 'Saved Jobs')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
    @forelse($savedJobs as $job)
        <div class="wb-card p-5 flex flex-col justify-between">
            <div>
                <h3 class="font-bold text-[#0B1F3A]">{{ $job->title }}</h3>
                <p class="text-xs font-medium text-slate-600">{{ $job->company_name_snapshot }} &bull; {{ $job->location_city }}</p>
                <p class="mt-2 text-xs text-slate-500">{{ ucwords(str_replace('_', ' ', $job->employment_type)) }} &bull; {{ ucfirst($job->work_mode) }}</p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                <a href="{{ route('jobs.show', $job->slug) }}" class="wb-btn-teal py-1.5 px-3 text-xs">View &amp; Apply</a>
                <form method="POST" action="{{ route('job-seeker.saved-jobs.toggle', $job) }}">
                    @csrf
                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Remove</button>
                </form>
            </div>
        </div>
    @empty
        <div class="col-span-full">
            <x-empty-state title="No saved jobs yet" description="Bookmark active vacancies from the job board to apply later." actionLabel="Browse Jobs" :actionUrl="route('jobs.index')" />
        </div>
    @endforelse
</div>
<div>{{ $savedJobs->links() }}</div>
@endsection
