@extends('layouts.dashboard')

@section('page-title', 'Search Candidates')

@section('content')
<form method="GET" class="wb-card p-4 grid grid-cols-1 sm:grid-cols-4 gap-3">
    <input name="q" value="{{ request('q') }}" placeholder="Keyword, skill, or name" class="wb-input">
    <input name="location" value="{{ request('location') }}" placeholder="City / Location" class="wb-input">
    <input name="min_experience" type="number" value="{{ request('min_experience') }}" placeholder="Min experience (yrs)" class="wb-input">
    <button type="submit" class="wb-btn-primary">Search</button>
</form>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    @forelse($candidates as $candidate)
        <div class="wb-card p-5 space-y-2">
            <h3 class="font-bold text-slate-900">{{ $candidate->user->name }}</h3>
            <p class="text-xs font-medium text-indigo-600">{{ $candidate->headline ?? 'Job Seeker' }}</p>
            <p class="text-xs text-slate-500">{{ $candidate->current_location ?? 'Flexible' }} &bull; {{ $candidate->total_experience_years }} yrs exp &bull; {{ $candidate->highest_qualification }}</p>
            <div class="flex flex-wrap gap-1 pt-2">
                @foreach($candidate->skills as $skill)
                    <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] text-slate-700">{{ $skill->name }}</span>
                @endforeach
            </div>
        </div>
    @empty
        <div class="col-span-full wb-card p-8 text-center text-sm text-slate-500">No active candidates matched your search.</div>
    @endforelse
</div>
<div>{{ $candidates->links() }}</div>
@endsection
