@extends('layouts.dashboard')

@section('page-title', 'Customer Dashboard')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <x-stat-card label="Total Bookings" :value="$metrics['total_bookings']" />
    <x-stat-card label="Active Bookings" :value="$metrics['active_bookings']" accent="teal" />
    <x-stat-card label="Completed Services" :value="$metrics['completed_bookings']" accent="emerald" />
    <x-stat-card label="Verified Payments" :value="'₹' . number_format($metrics['total_spent'], 2)" />
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 wb-card p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-extrabold text-[#0B1F3A]">Recent Service Bookings</h2>
            <a href="{{ route('customer.bookings.create') }}" class="wb-btn-teal text-xs py-2">Book New Service</a>
        </div>
        <div class="space-y-3">
            @forelse($recentBookings as $booking)
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl border border-slate-200 p-4">
                    <div>
                        <div class="font-bold text-sm text-[#0B1F3A]">{{ $booking->booking_code }} &mdash; {{ $booking->service_title ?: $booking->serviceCategory?->name }}</div>
                        <div class="text-xs text-slate-500">{{ $booking->booking_date->format('d M Y') }} &bull; {{ ucwords(str_replace('_', ' ', $booking->slot_type)) }} &bull; {{ $booking->assignedWorker?->full_name ?? 'Awaiting assignment' }}</div>
                    </div>
                    <div class="flex items-center gap-3">
                        <x-status-badge :status="$booking->status" />
                        <a href="{{ route('customer.bookings.show', $booking) }}" class="wb-btn-secondary text-xs py-1.5 px-3">Track</a>
                    </div>
                </div>
            @empty
                <x-empty-state title="No bookings yet" description="Book a verified electrician, plumber, AC technician, or skilled professional in minutes." actionLabel="Start Booking" :actionUrl="route('customer.bookings.create')" />
            @endforelse
        </div>
    </div>

    <div class="wb-card p-6 space-y-4">
        <h2 class="text-base font-extrabold text-[#0B1F3A]">Recommended Professionals</h2>
        <div class="space-y-3">
            @forelse($recommendedWorkers as $worker)
                <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <img src="{{ $worker->photo_url }}" alt="{{ $worker->full_name }}" class="h-10 w-10 rounded-xl object-cover border border-slate-200 shrink-0" onerror="this.src='{{ asset(config('images.fallback_worker')) }}'">
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-[#0B1F3A] truncate">{{ $worker->full_name }}</div>
                            <div class="text-xs text-slate-500 truncate">{{ $worker->serviceCategory?->name }} &bull; &#8377;{{ number_format($worker->half_day_rate, 0) }}</div>
                        </div>
                    </div>
                    <a href="{{ route('customer.bookings.create', ['worker_id' => $worker->id]) }}" class="wb-btn-teal text-xs py-1.5 px-2.5 shrink-0">Book</a>
                </div>
            @empty
                <p class="text-xs text-slate-500">Verified professionals will appear here once approved.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
