@extends('layouts.dashboard')

@section('page-title', 'Worker / Professional Dashboard')

@section('content')
<div class="wb-card p-5 flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <img src="{{ $worker->photo_url }}" alt="{{ $worker->full_name }}" class="h-14 w-14 rounded-2xl object-cover border border-slate-200" onerror="this.src='{{ asset(config('images.fallback_worker')) }}'">
        <div>
            <div class="text-base font-extrabold text-[#0B1F3A]">{{ $worker->full_name }}</div>
            <div class="text-xs text-slate-500">
                {{ $worker->serviceCategory?->name }} &bull;
                Verification: <x-status-badge :status="$worker->verification_status" /> &bull;
                Profile Completion: <strong class="text-teal-700">{{ $metrics['profile_completion'] }}%</strong>
            </div>
        </div>
    </div>
    <a href="{{ route('worker.profile.edit') }}" class="wb-btn-teal text-xs">Update Profile &amp; Availability</a>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <x-stat-card label="Pending Requests" :value="$metrics['pending_requests']" accent="amber" />
    <x-stat-card label="Active Bookings" :value="$metrics['active_bookings']" accent="teal" />
    <x-stat-card label="Completed Jobs" :value="$metrics['completed_bookings']" accent="emerald" />
    <x-stat-card label="Net Earnings" :value="'₹' . number_format($metrics['net_earnings'], 2)" />
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="wb-card p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-extrabold text-[#0B1F3A]">Upcoming &amp; Assigned Bookings</h2>
            <a href="{{ route('worker.bookings.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Manage all</a>
        </div>
        <div class="space-y-3">
            @forelse($upcomingBookings as $booking)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 p-4">
                    <div>
                        <div class="font-bold text-sm text-[#0B1F3A]">{{ $booking->booking_code }} &mdash; {{ $booking->service_title ?: $booking->serviceCategory?->name }}</div>
                        <div class="text-xs text-slate-500">{{ $booking->booking_date->format('d M Y') }} &bull; {{ ucwords(str_replace('_', ' ', $booking->slot_type)) }} &bull; {{ $booking->city }}</div>
                    </div>
                    <x-status-badge :status="$booking->status" />
                </div>
            @empty
                <p class="text-sm text-slate-500">No upcoming assigned bookings.</p>
            @endforelse
        </div>
    </div>

    <div class="wb-card p-6">
        <h2 class="text-base font-extrabold text-[#0B1F3A] mb-4">Recent Customer Reviews</h2>
        <div class="space-y-3">
            @forelse($worker->reviews as $review)
                <div class="rounded-xl border border-slate-200 p-3.5 text-xs space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-amber-600">{{ str_repeat('★', $review->rating) }}</span>
                        <span class="text-slate-400">{{ $review->created_at->format('d M Y') }}</span>
                    </div>
                    <p class="text-slate-700">{{ $review->comment }}</p>
                </div>
            @empty
                <p class="text-sm text-slate-500">Customer reviews will appear here after completed bookings.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
