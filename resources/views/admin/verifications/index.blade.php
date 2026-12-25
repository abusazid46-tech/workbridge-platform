@extends('layouts.dashboard')

@section('page-title', 'Employer & Worker Verifications')

@section('content')
<div class="flex gap-2">
    @foreach(['pending', 'verified', 'rejected', 'all'] as $tab)
        <a href="{{ route('admin.verifications.index', ['status' => $tab]) }}" class="{{ $status === $tab ? 'wb-btn-primary' : 'wb-btn-secondary' }} text-xs">{{ ucfirst($tab) }}</a>
    @endforeach
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="wb-card p-6 space-y-4">
        <h2 class="text-base font-bold text-slate-900">Employers</h2>
        @forelse($employers as $employer)
            <div class="rounded-lg border border-slate-200 p-4 space-y-2">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="font-semibold">{{ $employer->company_name }}</div>
                        <div class="text-xs text-slate-500">{{ $employer->user?->email }} &bull; {{ $employer->city }}</div>
                    </div>
                    <x-status-badge :status="$employer->verification_status" />
                </div>
                @if($employer->documents->isNotEmpty())
                    <div class="text-xs space-y-1">
                        @foreach($employer->documents as $doc)
                            <div>Doc: <a href="{{ route('documents.employer', $doc) }}" class="text-indigo-600 hover:underline">{{ $doc->document_type }} ({{ $doc->original_name }})</a></div>
                        @endforeach
                    </div>
                @endif
                <form method="POST" action="{{ route('admin.verifications.employer', $employer) }}" class="flex gap-2 pt-2">
                    @csrf @method('PATCH')
                    <select name="verification_status" class="wb-input text-xs py-1">
                        <option value="verified" {{ $employer->verification_status === 'verified' ? 'selected' : '' }}>Verified</option>
                        <option value="rejected" {{ $employer->verification_status === 'rejected' ? 'selected' : '' }}>Rejected</option>
                        <option value="pending" {{ $employer->verification_status === 'pending' ? 'selected' : '' }}>Pending</option>
                    </select>
                    <button type="submit" class="wb-btn-primary text-xs py-1 px-3">Update</button>
                </form>
            </div>
        @empty
            <p class="text-sm text-slate-500">No employers in this filter.</p>
        @endforelse
        {{ $employers->links() }}
    </div>

    <div class="wb-card p-6 space-y-4">
        <h2 class="text-base font-bold text-slate-900">Workers &amp; Technicians</h2>
        @forelse($workers as $worker)
            <div class="rounded-lg border border-slate-200 p-4 space-y-2">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="font-semibold">{{ $worker->full_name }}</div>
                        <div class="text-xs text-slate-500">{{ $worker->serviceCategory?->name }} &bull; {{ $worker->primary_city }}</div>
                    </div>
                    <x-status-badge :status="$worker->verification_status" />
                </div>
                @if($worker->documents->isNotEmpty())
                    <div class="text-xs space-y-1">
                        @foreach($worker->documents as $doc)
                            <div>Doc: <a href="{{ route('documents.worker', $doc) }}" class="text-indigo-600 hover:underline">{{ ucfirst($doc->document_type) }} ({{ $doc->original_name }})</a></div>
                        @endforeach
                    </div>
                @endif
                <form method="POST" action="{{ route('admin.verifications.worker', $worker) }}" class="flex flex-wrap items-center gap-2 pt-2">
                    @csrf @method('PATCH')
                    <select name="verification_status" class="wb-input text-xs py-1 max-w-36">
                        <option value="verified" {{ $worker->verification_status === 'verified' ? 'selected' : '' }}>Verified</option>
                        <option value="rejected" {{ $worker->verification_status === 'rejected' ? 'selected' : '' }}>Rejected</option>
                        <option value="pending" {{ $worker->verification_status === 'pending' ? 'selected' : '' }}>Pending</option>
                    </select>
                    <label class="flex items-center gap-1 text-xs"><input type="checkbox" name="is_featured" value="1" {{ $worker->is_featured ? 'checked' : '' }}> Featured</label>
                    <button type="submit" class="wb-btn-primary text-xs py-1 px-3">Update</button>
                </form>
            </div>
        @empty
            <p class="text-sm text-slate-500">No workers in this filter.</p>
        @endforelse
        {{ $workers->links() }}
    </div>
</div>
@endsection
