@extends('layouts.dashboard')

@section('page-title', 'Super Admin Overview')

@section('content')
<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
    <div class="wb-card p-4"><div class="text-xs text-slate-500">Total Users</div><div class="mt-1 text-2xl font-bold">{{ $metrics['total_users'] }}</div></div>
    <div class="wb-card p-4"><div class="text-xs text-slate-500">Job Seekers</div><div class="mt-1 text-2xl font-bold">{{ $metrics['total_job_seekers'] }}</div></div>
    <div class="wb-card p-4"><div class="text-xs text-slate-500">Employers</div><div class="mt-1 text-2xl font-bold">{{ $metrics['total_employers'] }}</div></div>
    <div class="wb-card p-4"><div class="text-xs text-slate-500">Workers</div><div class="mt-1 text-2xl font-bold">{{ $metrics['total_workers'] }}</div></div>
    <div class="wb-card p-4"><div class="text-xs text-slate-500">Customers</div><div class="mt-1 text-2xl font-bold">{{ $metrics['total_customers'] }}</div></div>
    <div class="wb-card p-4"><div class="text-xs text-slate-500">Active Jobs</div><div class="mt-1 text-2xl font-bold text-indigo-600">{{ $metrics['active_jobs'] }}</div></div>
    <div class="wb-card p-4"><div class="text-xs text-slate-500">Applications</div><div class="mt-1 text-2xl font-bold">{{ $metrics['total_applications'] }}</div></div>
    <div class="wb-card p-4"><div class="text-xs text-slate-500">Total Bookings</div><div class="mt-1 text-2xl font-bold">{{ $metrics['total_bookings'] }}</div></div>
    <div class="wb-card p-4"><div class="text-xs text-slate-500">Pending Bookings</div><div class="mt-1 text-2xl font-bold text-amber-600">{{ $metrics['pending_bookings'] }}</div></div>
    <div class="wb-card p-4"><div class="text-xs text-slate-500">Completed Bookings</div><div class="mt-1 text-2xl font-bold text-emerald-600">{{ $metrics['completed_bookings'] }}</div></div>
    <div class="wb-card p-4"><div class="text-xs text-slate-500">Verified Revenue</div><div class="mt-1 text-2xl font-bold">&#8377;{{ number_format($metrics['revenue'], 2) }}</div></div>
    <div class="wb-card p-4"><div class="text-xs text-slate-500">Pending Verifications</div><div class="mt-1 text-2xl font-bold text-rose-600">{{ $metrics['pending_verifications'] }}</div></div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="wb-card p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-slate-900">Recent Service Bookings</h2>
            <a href="{{ route('admin.bookings.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Manage all</a>
        </div>
        <div class="space-y-2.5 text-sm">
            @forelse($recentBookings as $booking)
                <div class="flex items-center justify-between rounded border border-slate-200 p-3">
                    <div>
                        <div class="font-semibold">{{ $booking->booking_code }} &mdash; {{ $booking->serviceCategory?->name }}</div>
                        <div class="text-xs text-slate-500">{{ $booking->customer?->user?->name }} &bull; {{ $booking->assignedWorker?->full_name ?? 'Unassigned' }}</div>
                    </div>
                    <x-status-badge :status="$booking->status" />
                </div>
            @empty
                <p class="text-slate-500 text-sm">No bookings recorded yet.</p>
            @endforelse
        </div>
    </div>

    <div class="wb-card p-6">
        <h2 class="text-base font-bold text-slate-900 mb-4">Recent Audit Activities</h2>
        <div class="space-y-2 text-xs">
            @forelse($recentActivities as $log)
                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                    <span><strong>{{ $log->action }}</strong> by {{ $log->user?->name ?? 'System' }}</span>
                    <span class="text-slate-400">{{ $log->created_at?->diffForHumans() }}</span>
                </div>
            @empty
                <p class="text-slate-500 text-sm">No audit logs recorded yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
