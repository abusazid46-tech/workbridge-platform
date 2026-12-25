@extends('layouts.dashboard')

@section('page-title', 'My Service Bookings')

@section('content')
<div class="flex justify-end">
    <a href="{{ route('customer.bookings.create') }}" class="wb-btn-primary">Book New Service</a>
</div>
<div class="wb-card overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
            <tr>
                <th class="px-4 py-3">Booking</th>
                <th class="px-4 py-3">Date &amp; Slot</th>
                <th class="px-4 py-3">Assigned Worker</th>
                <th class="px-4 py-3">Total</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @forelse($bookings as $booking)
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-semibold text-slate-900">{{ $booking->booking_code }}</div>
                        <div class="text-xs text-slate-500">{{ $booking->serviceCategory?->name }}</div>
                    </td>
                    <td class="px-4 py-3 text-xs">{{ $booking->booking_date->format('d M Y') }}<br>{{ ucwords(str_replace('_', ' ', $booking->slot_type)) }}</td>
                    <td class="px-4 py-3 text-xs">{{ $booking->assignedWorker?->full_name ?? 'Pending assignment' }}</td>
                    <td class="px-4 py-3 font-semibold">&#8377;{{ number_format($booking->total_amount, 2) }}</td>
                    <td class="px-4 py-3"><x-status-badge :status="$booking->status" /></td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('customer.bookings.show', $booking) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Manage</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No service bookings found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div>{{ $bookings->links() }}</div>
@endsection
