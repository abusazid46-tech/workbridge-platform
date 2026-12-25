<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\WorkerEarning;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $payments = Payment::with(['booking.serviceCategory', 'customer.user', 'receipt'])
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $earnings = WorkerEarning::with(['worker', 'booking'])->latest()->paginate(10, ['*'], 'earnings_page');

        $summary = [
            'total_paid' => (float) Payment::where('status', Payment::STATUS_PAID)->sum('amount'),
            'total_pending' => (float) Payment::where('status', Payment::STATUS_PENDING)->sum('amount'),
            'total_refunded' => (float) Payment::where('status', Payment::STATUS_REFUNDED)->sum('amount'),
            'platform_fees' => (float) Payment::where('status', Payment::STATUS_PAID)->sum('service_charge')
                + (float) Payment::where('status', Payment::STATUS_PAID)->sum('booking_fee'),
        ];

        return view('admin.payments.index', compact('payments', 'earnings', 'summary'));
    }

    public function recordManual(Request $request, Payment $payment, PaymentService $service): RedirectResponse
    {
        $validated = $request->validate([
            'reference_note' => ['required', 'string', 'max:500'],
            'external_ref' => ['nullable', 'string', 'max:100'],
        ]);

        $service->recordManualPayment(
            $payment,
            $request->user(),
            $validated['reference_note'],
            $validated['external_ref'] ?? null
        );

        return back()->with('success', 'Offline/manual payment recorded and receipt issued.');
    }

    public function refund(Request $request, Payment $payment, PaymentService $service): RedirectResponse
    {
        $validated = $request->validate([
            'refund_reason' => ['required', 'string', 'max:500'],
        ]);

        $service->markRefunded($payment, $request->user(), $validated['refund_reason']);

        return back()->with('success', 'Payment marked as refunded.');
    }

    public function settleEarning(WorkerEarning $earning): RedirectResponse
    {
        $earning->update([
            'payout_status' => 'processed',
            'settled_at' => now(),
        ]);

        AuditLog::record('admin.worker_earning.settled', $earning);

        return back()->with('success', 'Worker earning marked as settled.');
    }
}
