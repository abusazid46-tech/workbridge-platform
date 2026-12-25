@extends('layouts.dashboard')

@section('page-title', 'Applicants & Recruitment Pipeline')

@section('content')
<form method="GET" class="wb-card p-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
    <select name="job_id" class="wb-input">
        <option value="">All Vacancies</option>
        @foreach($jobs as $job)
            <option value="{{ $job->id }}" {{ request('job_id') == $job->id ? 'selected' : '' }}>{{ $job->title }}</option>
        @endforeach
    </select>
    <select name="status" class="wb-input">
        <option value="">All Statuses</option>
        @foreach(\App\Models\JobApplication::STATUSES as $st)
            <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
        @endforeach
    </select>
    <button type="submit" class="wb-btn-primary">Filter Applicants</button>
</form>

<div class="space-y-4">
    @forelse($applications as $app)
        <div class="wb-card p-5 space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">{{ $app->jobSeeker->user->name }}</h3>
                    <p class="text-xs text-slate-600">Applied for <strong>{{ $app->job->title }}</strong> &bull; {{ $app->jobSeeker->user->email }} &bull; {{ $app->jobSeeker->total_experience_years }} yrs exp</p>
                    @if($app->cover_letter)
                        <p class="mt-2 text-sm text-slate-700">{{ $app->cover_letter }}</p>
                    @endif
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('documents.application-cv', $app) }}" class="wb-btn-secondary text-xs py-1.5 px-3">Download CV</a>
                    <x-status-badge :status="$app->status" />
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 pt-3 border-t border-slate-100">
                <form method="POST" action="{{ route('employer.applicants.status', $app) }}" class="flex gap-2 items-center">
                    @csrf @method('PATCH')
                    <select name="status" class="wb-input text-xs">
                        @foreach(\App\Models\JobApplication::STATUSES as $st)
                            <option value="{{ $st }}" {{ $app->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="wb-btn-secondary text-xs shrink-0">Update</button>
                </form>

                <form method="POST" action="{{ route('employer.applicants.interview', $app) }}" class="flex flex-wrap gap-2 items-center">
                    @csrf
                    <input name="scheduled_at" type="datetime-local" required class="wb-input text-xs flex-1">
                    <select name="mode" class="wb-input text-xs w-28">
                        <option value="video">Video</option>
                        <option value="in_person">In Person</option>
                        <option value="phone">Phone</option>
                    </select>
                    <input name="location_or_link" type="text" placeholder="Link / Address" required class="wb-input text-xs flex-1">
                    <button type="submit" class="wb-btn-primary text-xs">Schedule Interview</button>
                </form>

                <form method="POST" action="{{ route('employer.applicants.offer', $app) }}" class="flex flex-wrap gap-2 items-center">
                    @csrf
                    <input name="offered_salary" type="number" step="0.01" placeholder="Offered Salary" required class="wb-input text-xs flex-1">
                    <input name="joining_date" type="date" class="wb-input text-xs w-36">
                    <button type="submit" class="wb-btn-secondary text-xs">Issue Offer</button>
                </form>
            </div>
        </div>
    @empty
        <div class="wb-card p-8 text-center text-sm text-slate-500">No applicants matched your filter.</div>
    @endforelse
</div>
<div>{{ $applications->links() }}</div>
@endsection
