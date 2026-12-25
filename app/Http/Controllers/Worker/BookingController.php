<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\ServiceBooking;
use App\Services\BookingAllocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $worker = $request->user()->worker()->firstOrFail();

        $bookings = $worker->bookings()
            ->with(['customer.user', 'serviceCategory', 'payment', 'photos'])
            ->latest('booking_date')
            ->paginate(12);

        return view('worker.bookings.index', compact('worker', 'bookings'));
    }

    public function respond(Request $request, ServiceBooking $booking, BookingAllocationService $service): RedirectResponse
    {
        $this->authorize('respondAsWorker', $booking);

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['accept', 'reject'])],
            'rejection_reason' => ['required_if:decision,reject', 'nullable', 'string', 'max:500'],
        ]);

        $worker = $request->user()->worker()->firstOrFail();

        $service->workerRespond(
            booking: $booking,
            worker: $worker,
            accept: $validated['decision'] === 'accept',
            reason: $validated['rejection_reason'] ?? null
        );

        return back()->with('success', $validated['decision'] === 'accept'
            ? 'Booking accepted and confirmed.'
            : 'Booking rejected and returned for reassignment.');
    }

    public function updateProgress(Request $request, ServiceBooking $booking, BookingAllocationService $service): RedirectResponse
    {
        $this->authorize('respondAsWorker', $booking);

        $validated = $request->validate([
            'status' => ['required', Rule::in([ServiceBooking::STATUS_IN_PROGRESS, ServiceBooking::STATUS_COMPLETED])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $service->updateStatus($booking, $validated['status'], $request->user(), $validated['notes'] ?? null);

        return back()->with('success', "Booking marked as {$validated['status']}.");
    }

    public function earnings(Request $request): View
    {
        $worker = $request->user()->worker()->firstOrFail();
        $earnings = $worker->earnings()->with('booking.serviceCategory')->latest()->paginate(15);

        $summary = [
            'gross' => (float) $worker->earnings()->sum('gross_amount'),
            'commission' => (float) $worker->earnings()->sum('platform_commission'),
            'net' => (float) $worker->earnings()->sum('net_amount'),
            'settled' => (float) $worker->earnings()->where('payout_status', 'processed')->sum('net_amount'),
        ];

        return view('worker.earnings.index', compact('worker', 'earnings', 'summary'));
    }
}
