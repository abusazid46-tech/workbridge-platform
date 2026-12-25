@extends('layouts.dashboard')

@section('page-title', 'My Job Vacancies')

@section('content')
<div class="flex justify-end">
    <a href="{{ route('employer.jobs.create') }}" class="wb-btn-primary">Post New Vacancy</a>
</div>
<div class="wb-card overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
            <tr>
                <th class="px-4 py-3">Job Title</th>
                <th class="px-4 py-3">Location &amp; Mode</th>
                <th class="px-4 py-3">Applicants</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @forelse($jobs as $job)
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-semibold text-slate-900">{{ $job->title }}</div>
                        <div class="text-xs text-slate-500">{{ $job->category_name }} &bull; {{ $job->vacancies_count }} vacancies</div>
                    </td>
                    <td class="px-4 py-3 text-xs">{{ $job->location_city }} ({{ ucfirst($job->work_mode) }})</td>
                    <td class="px-4 py-3"><a href="{{ route('employer.applicants.index', ['job_id' => $job->id]) }}" class="font-semibold text-indigo-600 hover:underline">{{ $job->applications_count }} applicants</a></td>
                    <td class="px-4 py-3"><x-status-badge :status="$job->status" /></td>
                    <td class="px-4 py-3 text-right space-x-2">
                        <a href="{{ route('employer.jobs.edit', $job) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Edit</a>
                        <form method="POST" action="{{ route('employer.jobs.toggle-status', $job) }}" class="inline">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="{{ $job->status === 'active' ? 'paused' : 'active' }}">
                            <button type="submit" class="text-xs font-semibold text-amber-700 hover:underline">{{ $job->status === 'active' ? 'Pause' : 'Activate' }}</button>
                        </form>
                        <form method="POST" action="{{ route('employer.jobs.destroy', $job) }}" class="inline" data-confirm="Delete this job vacancy?">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No job vacancies posted yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div>{{ $jobs->links() }}</div>
@endsection
