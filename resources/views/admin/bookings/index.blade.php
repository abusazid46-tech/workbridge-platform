@extends('layouts.dashboard')

@section('page-title', 'Bookings & Worker Allocation')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <form method="GET" class="flex flex-wrap gap-2 flex-1">
        <input name="q" value="{{ request('q') }}" placeholder="Booking code, city, customer" class="wb-input max-w-xs">
        <select name="status" class="wb-input max-w-44">
            <option value="">All Statuses</option>
            @foreach(\App\Models\ServiceBooking::STATUSES as $st)
                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
        </select>
        <button type="submit" class="wb-btn-primary">Filter</button>
    </form>
    <a href="{{ route('admin.bookings.export') }}" class="wb-btn-secondary text-xs">Export CSV</a>
</div>

<div class="space-y-4">
    @forelse($bookings as $booking)
        <div class="wb-card p-5 space-y-3">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="font-bold text-slate-900">{{ $booking->booking_code }} &mdash; {{ $booking->serviceCategory?->name }}</div>
                    <div class="text-xs text-slate-600">
                        Customer: {{ $booking->customer?->user?->name }} &bull;
                        Date: {{ $booking->booking_date->format('d M Y') }} ({{ ucwords(str_replace('_', ' ', $booking->slot_type)) }}) &bull;
                        City: {{ $booking->city }}
                    </div>
                    <div class="text-xs text-slate-600 mt-1">
                        Assigned Worker: <strong>{{ $booking->assignedWorker?->full_name ?? 'Unassigned' }}</strong> &bull;
                        Total: <strong>&#8377;{{ number_format($booking->total_amount, 2) }}</strong>
                    </div>
                </div>
                <x-status-badge :status="$booking->status" />
            </div>

            @if(!in_array($booking->status, [\App\Models\ServiceBooking::STATUS_COMPLETED, \App\Models\ServiceBooking::STATUS_CANCELLED], true))
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 pt-3 border-t border-slate-100">
                    <form method="POST" action="{{ route('admin.bookings.assign', $booking) }}" class="flex gap-2">
                        @csrf
                        <select name="worker_id" required class="wb-input text-xs">
                            <option value="">Select Verified Worker to Assign/Reassign</option>
                            @foreach($workers as $worker)
                                <option value="{{ $worker->id }}" {{ $booking->assigned_worker_id == $worker->id ? 'selected' : '' }}>
                                    {{ $worker->full_name }} ({{ $worker->serviceCategory?->name }} &bull; {{ $worker->primary_city }})
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="wb-btn-primary text-xs shrink-0">Assign Worker</button>
                    </form>

                    <form method="POST" action="{{ route('admin.bookings.status', $booking) }}" class="flex gap-2">
                        @csrf @method('PATCH')
                        <select name="status" class="wb-input text-xs">
                            @foreach(\App\Models\ServiceBooking::STATUSES as $st)
                                <option value="{{ $st }}" {{ $booking->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="wb-btn-secondary text-xs shrink-0">Update Status</button>
                    </form>
                </div>
            @endif
        </div>
    @empty
        <div class="wb-card p-8 text-center text-sm text-slate-500">No service bookings found.</div>
    @endforelse
</div>
<div>{{ $bookings->links() }}</div>
@endsection
