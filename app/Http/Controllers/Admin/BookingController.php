<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceBooking;
use App\Models\Worker;
use App\Services\BookingAllocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $query = ServiceBooking::with(['customer.user', 'serviceCategory', 'assignedWorker', 'payment']);

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('booking_code', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhereHas('customer.user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
            });
        }

        $bookings = $query->latest()->paginate(15)->withQueryString();
        $workers = Worker::with('serviceCategory')
            ->where('verification_status', Worker::VERIFICATION_VERIFIED)
            ->where('is_available', true)
            ->orderBy('full_name')
            ->get();

        return view('admin.bookings.index', compact('bookings', 'workers'));
    }

    public function assignWorker(Request $request, ServiceBooking $booking, BookingAllocationService $service): RedirectResponse
    {
        $validated = $request->validate([
            'worker_id' => ['required', 'exists:workers,id'],
        ]);

        $worker = Worker::findOrFail($validated['worker_id']);
        $service->assignWorker($booking, $worker, $request->user());

        return back()->with('success', "Worker {$worker->full_name} assigned to {$booking->booking_code}.");
    }

    public function updateStatus(Request $request, ServiceBooking $booking, BookingAllocationService $service): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(ServiceBooking::STATUSES)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $service->updateStatus($booking, $validated['status'], $request->user(), $validated['notes'] ?? null);

        return back()->with('success', "Booking status updated to {$validated['status']}.");
    }

    public function exportCsv(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="workbridge-bookings-' . now()->format('Ymd') . '.csv"',
        ];

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Booking Code', 'Category', 'Customer', 'Worker', 'Date', 'Slot', 'Status', 'Total Amount']);
            ServiceBooking::with(['serviceCategory', 'customer.user', 'assignedWorker'])->chunk(200, function ($chunk) use ($out) {
                foreach ($chunk as $booking) {
                    fputcsv($out, [
                        $booking->booking_code,
                        $booking->serviceCategory?->name,
                        $booking->customer?->user?->name,
                        $booking->assignedWorker?->full_name ?? 'Unassigned',
                        $booking->booking_date?->toDateString(),
                        $booking->slot_type,
                        $booking->status,
                        $booking->total_amount,
                    ]);
                }
            });
            fclose($out);
        }, 'workbridge-bookings-' . now()->format('Ymd') . '.csv', $headers);
    }
}
