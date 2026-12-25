@extends('layouts.dashboard')

@section('page-title', 'Assigned Service Requests & Jobs')

@section('content')
<div class="space-y-4">
    @forelse($bookings as $booking)
        <div class="wb-card p-6 space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-teal-700">{{ $booking->serviceCategory?->name }}</div>
                    <div class="text-lg font-extrabold text-[#0B1F3A]">{{ $booking->booking_code }} &mdash; {{ $booking->service_title ?: 'Service Request' }}</div>
                    <div class="text-xs text-slate-600 mt-1">
                        {{ $booking->booking_date->format('d M Y') }} &bull; {{ ucwords(str_replace('_', ' ', $booking->slot_type)) }}
                    </div>
                    <p class="mt-2 text-sm text-slate-700">{{ $booking->work_description }}</p>
                    @if($booking->additional_instructions)
                        <p class="mt-1 text-xs text-slate-500">Instructions: {{ $booking->additional_instructions }}</p>
                    @endif
                    <div class="mt-2 text-xs text-slate-600">
                        <strong>Location:</strong> {{ $booking->service_address }}, {{ $booking->city }} {{ $booking->postal_code }}
                        @if(in_array($booking->status, [\App\Models\ServiceBooking::STATUS_CONFIRMED, \App\Models\ServiceBooking::STATUS_IN_PROGRESS], true) && $booking->customer?->user)
                            &bull; <strong>Customer Contact:</strong> {{ $booking->customer->user->name }} ({{ $booking->customer->user->phone ?: $booking->customer->user->email }})
                        @endif
                    </div>
                </div>
                <x-status-badge :status="$booking->status" />
            </div>

            @if($booking->photos->isNotEmpty())
                <div class="flex flex-wrap gap-2">
                    @foreach($booking->photos as $photo)
                        <a href="{{ route('documents.booking-photo', $photo) }}" target="_blank" class="block h-16 w-16 rounded-xl overflow-hidden border border-slate-200">
                            <img src="{{ route('documents.booking-photo', $photo) }}" alt="{{ $photo->original_name }}" class="h-full w-full object-cover">
                        </a>
                    @endforeach
                </div>
            @endif

            @if($booking->status === \App\Models\ServiceBooking::STATUS_ASSIGNED)
                <div class="flex flex-wrap items-center gap-3 pt-3 border-t border-slate-100">
                    <form method="POST" action="{{ route('worker.bookings.respond', $booking) }}">
                        @csrf
                        <input type="hidden" name="decision" value="accept">
                        <button type="submit" class="wb-btn-teal text-xs">Accept Assignment</button>
                    </form>
                    <form method="POST" action="{{ route('worker.bookings.respond', $booking) }}" class="flex gap-2 flex-1 max-w-md">
                        @csrf
                        <input type="hidden" name="decision" value="reject">
                        <input name="rejection_reason" type="text" placeholder="Reason for rejection" required class="wb-input text-xs">
                        <button type="submit" class="wb-btn-danger text-xs shrink-0">Reject</button>
                    </form>
                </div>
            @elseif(in_array($booking->status, [\App\Models\ServiceBooking::STATUS_CONFIRMED, \App\Models\ServiceBooking::STATUS_IN_PROGRESS], true))
                <form method="POST" action="{{ route('worker.bookings.progress', $booking) }}" class="space-y-3 pt-3 border-t border-slate-100">
                    @csrf @method('PATCH')
                    <input name="notes" type="text" placeholder="Optional progress or completion notes..." class="wb-input text-xs">
                    <div class="flex flex-wrap gap-2">
                        @if($booking->status === \App\Models\ServiceBooking::STATUS_CONFIRMED)
                            <button name="status" value="{{ \App\Models\ServiceBooking::STATUS_IN_PROGRESS }}" class="wb-btn-secondary text-xs">Mark In Progress</button>
                        @endif
                        <button name="status" value="{{ \App\Models\ServiceBooking::STATUS_COMPLETED }}" class="wb-btn-teal text-xs">Mark Service Completed</button>
                    </div>
                </form>
            @endif
        </div>
    @empty
        <x-empty-state title="No assigned bookings yet" description="Ensure your profile availability and weekly schedule are active so customers and admins can assign requests." actionLabel="Manage Availability" :actionUrl="route('worker.profile.edit')" />
    @endforelse
</div>
<div>{{ $bookings->links() }}</div>
@endsection
