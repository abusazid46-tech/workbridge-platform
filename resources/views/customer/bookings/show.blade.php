@extends('layouts.dashboard')

@section('page-title', 'Booking ' . $booking->booking_code)

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="wb-card p-6 space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-teal-700">{{ $booking->serviceCategory?->name }}</span>
                    <h2 class="text-xl font-extrabold text-[#0B1F3A] mt-0.5">{{ $booking->service_title ?: $booking->serviceCategory?->name . ' Service' }}</h2>
                    <p class="text-xs text-slate-500 mt-1">
                        Date: <strong>{{ $booking->booking_date->format('d M Y') }}</strong> &bull;
                        Slot: <strong>{{ ucwords(str_replace('_', ' ', $booking->slot_type)) }}</strong>
                    </p>
                </div>
                <x-status-badge :status="$booking->status" />
            </div>

            <div class="rounded-xl bg-slate-50 p-4 space-y-2 text-sm text-slate-700">
                <div><strong>Problem Description:</strong> {{ $booking->work_description }}</div>
                @if($booking->additional_instructions)
                    <div><strong>Additional Instructions:</strong> {{ $booking->additional_instructions }}</div>
                @endif
                <div><strong>Address:</strong> {{ $booking->service_address }}, {{ $booking->city }} {{ $booking->postal_code }}</div>
                <div><strong>Assigned Professional:</strong> {{ $booking->assignedWorker?->full_name ?? 'Pending admin allocation' }}</div>
                @if($booking->completion_notes)
                    <div class="pt-2 border-t border-slate-200 text-emerald-800"><strong>Worker Completion Notes:</strong> {{ $booking->completion_notes }}</div>
                @endif
            </div>

            @if($booking->photos->isNotEmpty())
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Uploaded Problem Photos</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        @foreach($booking->photos as $photo)
                            <a href="{{ route('documents.booking-photo', $photo) }}" target="_blank" class="block rounded-xl overflow-hidden border border-slate-200 aspect-square bg-slate-100">
                                <img src="{{ route('documents.booking-photo', $photo) }}" alt="{{ $photo->original_name }}" class="h-full w-full object-cover">
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="wb-card p-6">
            <h3 class="text-sm font-bold text-[#0B1F3A] mb-4">Service Tracking Progress</h3>
            @php
                $stepsOrder = ['Requested', 'Assigned', 'Accepted', 'Confirmed', 'In Progress', 'Completed'];
                $currentIndex = array_search($booking->status, $stepsOrder, true);
            @endphp
            <div class="grid grid-cols-2 sm:grid-cols-6 gap-2 mb-5 text-center text-[11px] font-bold">
                @foreach($stepsOrder as $idx => $stepLabel)
                    @php $reached = $currentIndex !== false && $idx <= $currentIndex; @endphp
                    <div class="rounded-xl px-2 py-2 border {{ $reached ? 'border-teal-600 bg-teal-50 text-teal-800' : 'border-slate-200 bg-slate-50 text-slate-400' }}">
                        {{ $stepLabel }}
                    </div>
                @endforeach
            </div>

            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Status Timeline</h4>
            <ul class="space-y-2.5 text-xs">
                @foreach($booking->statusHistory as $item)
                    <li class="flex items-center justify-between border-b border-slate-100 pb-2">
                        <span><strong class="text-[#0B1F3A]">{{ $item->to_status }}</strong> &mdash; {{ $item->notes }}</span>
                        <span class="text-slate-400 shrink-0">{{ $item->created_at?->format('d M Y H:i') }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        @if($booking->status === \App\Models\ServiceBooking::STATUS_COMPLETED)
            @if(!$booking->customer_confirmed_at)
                <div class="wb-card p-6 flex flex-wrap items-center justify-between gap-4 border-l-4 border-l-emerald-600">
                    <div>
                        <h3 class="text-sm font-bold text-[#0B1F3A]">Step 9: Confirm Service Completion</h3>
                        <p class="text-xs text-slate-600">Please confirm that the assigned professional has completed the service satisfactorily.</p>
                    </div>
                    <form method="POST" action="{{ route('customer.bookings.confirm-completion', $booking) }}">
                        @csrf
                        <button type="submit" class="wb-btn-teal text-xs">Confirm Completion</button>
                    </form>
                </div>
            @else
                <x-alert type="success">You confirmed completion on {{ $booking->customer_confirmed_at->format('d M Y, h:i A') }}.</x-alert>
            @endif

            @if(!$booking->review && $booking->assigned_worker_id)
                <div class="wb-card p-6">
                    <h3 class="text-sm font-bold text-[#0B1F3A]">Rate &amp; Review {{ $booking->assignedWorker->full_name }}</h3>
                    <form method="POST" action="{{ route('customer.bookings.review', $booking) }}" class="mt-3 space-y-3">
                        @csrf
                        <div>
                            <label class="wb-label">Rating (1 to 5)</label>
                            <select name="rating" required class="wb-input">
                                <option value="5">5 - Excellent</option>
                                <option value="4">4 - Good</option>
                                <option value="3">3 - Average</option>
                                <option value="2">2 - Below Average</option>
                                <option value="1">1 - Poor</option>
                            </select>
                        </div>
                        <div>
                            <label class="wb-label">Your Review</label>
                            <textarea name="comment" rows="3" class="wb-input" placeholder="Share your experience..."></textarea>
                        </div>
                        <button type="submit" class="wb-btn-teal text-xs">Submit Review</button>
                    </form>
                </div>
            @endif
        @endif
    </div>

    <div class="space-y-6">
        <div class="wb-card p-6 space-y-3 text-sm">
            <h3 class="font-bold text-[#0B1F3A]">Payment &amp; Receipt</h3>
            <div class="flex justify-between"><span>Base Rate</span><span>&#8377;{{ number_format($booking->base_amount, 2) }}</span></div>
            <div class="flex justify-between"><span>Service Charge</span><span>&#8377;{{ number_format($booking->service_charge_amount, 2) }}</span></div>
            <div class="flex justify-between"><span>Booking Fee</span><span>&#8377;{{ number_format($booking->booking_fee_amount, 2) }}</span></div>
            <div class="flex justify-between border-t border-slate-200 pt-2 font-extrabold text-[#0B1F3A]"><span>Total</span><span>&#8377;{{ number_format($booking->total_amount, 2) }}</span></div>
            @if($booking->payment)
                <div class="pt-3 border-t border-slate-100 text-xs text-slate-600 space-y-1.5">
                    <div>Status: <x-status-badge :status="$booking->payment->status" /></div>
                    <div>Mode: {{ ucwords(str_replace('_', ' ', $booking->payment->payment_mode)) }}</div>
                    <div>Reference: {{ $booking->payment->payment_reference }}</div>
                    @if($booking->payment->receipt)
                        <div class="rounded-lg bg-emerald-50 p-2.5 text-emerald-800 font-semibold">
                            Receipt: {{ $booking->payment->receipt->receipt_number }}
                        </div>
                    @endif
                </div>
            @endif
        </div>

        @if(!in_array($booking->status, [\App\Models\ServiceBooking::STATUS_COMPLETED, \App\Models\ServiceBooking::STATUS_CANCELLED], true))
            <div class="wb-card p-6">
                <h3 class="text-sm font-bold text-[#0B1F3A] mb-3">Cancel Booking</h3>
                <form method="POST" action="{{ route('customer.bookings.cancel', $booking) }}" class="space-y-3" data-confirm="Cancel this booking?">
                    @csrf
                    <input name="cancellation_reason" type="text" placeholder="Reason for cancellation" class="wb-input">
                    <button type="submit" class="wb-btn-danger w-full text-xs">Cancel Booking</button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
