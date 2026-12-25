@extends('layouts.dashboard')

@section('page-title', 'Jobs & Applications Administration')

@section('content')
<form method="GET" class="wb-card p-4 flex flex-wrap gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="Search job title or company" class="wb-input max-w-xs">
    <select name="status" class="wb-input max-w-44">
        <option value="">All Statuses</option>
        @foreach(['active', 'draft', 'paused', 'closed'] as $st)
            <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
        @endforeach
    </select>
    <button type="submit" class="wb-btn-primary">Filter</button>
</form>

<div class="wb-card overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
            <tr>
                <th class="px-4 py-3">Vacancy</th>
                <th class="px-4 py-3">Applicants</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Admin Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @forelse($jobs as $job)
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-semibold">{{ $job->title }}</div>
                        <div class="text-xs text-slate-500">{{ $job->company_name_snapshot }} &bull; {{ $job->location_city }}</div>
                    </td>
                    <td class="px-4 py-3">{{ $job->applications_count }}</td>
                    <td class="px-4 py-3"><x-status-badge :status="$job->status" /></td>
                    <td class="px-4 py-3 text-right space-x-2">
                        <form method="POST" action="{{ route('admin.jobs.update', $job) }}" class="inline-flex items-center gap-2">
                            @csrf @method('PATCH')
                            <select name="status" class="wb-input text-xs py-1">
                                @foreach(['active', 'draft', 'paused', 'closed'] as $st)
                                    <option value="{{ $st }}" {{ $job->status === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                                @endforeach
                            </select>
                            <label class="text-xs flex items-center gap-1"><input type="checkbox" name="is_featured" value="1" {{ $job->is_featured ? 'checked' : '' }}> Featured</label>
                            <button type="submit" class="wb-btn-secondary text-xs py-1 px-2.5">Save</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">No jobs found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div>{{ $jobs->links() }}</div>
@endsection
