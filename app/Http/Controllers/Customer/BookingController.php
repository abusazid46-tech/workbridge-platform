<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\ServiceBooking;
use App\Models\ServiceCategory;
use App\Models\SystemSetting;
use App\Models\Worker;
use App\Services\BookingAllocationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $customer = $request->user()->customer()->firstOrCreate(['user_id' => $request->user()->id]);

        $bookings = $customer->bookings()
            ->with(['serviceCategory', 'assignedWorker', 'payment.receipt', 'review'])
            ->latest()
            ->paginate(12);

        return view('customer.bookings.index', compact('bookings'));
    }

    public function create(Request $request): View
    {
        $categories = ServiceCategory::active()
            ->withCount(['workers' => fn ($q) => $q->where('verification_status', Worker::VERIFICATION_VERIFIED)->where('is_available', true)])
            ->orderBy('sort_order')
            ->get();

        $selectedCategoryId = $request->query('category_id');
        $selectedWorker = null;

        if ($workerId = $request->query('worker_id')) {
            $selectedWorker = Worker::with('serviceCategory')
                ->where('id', $workerId)
                ->where('verification_status', Worker::VERIFICATION_VERIFIED)
                ->first();

            if ($selectedWorker) {
                $selectedCategoryId = $selectedWorker->service_category_id;
            }
        }

        $workers = Worker::with(['serviceCategory', 'skills'])
            ->where('verification_status', Worker::VERIFICATION_VERIFIED)
            ->where('is_available', true)
            ->when($selectedCategoryId, fn ($q) => $q->where('service_category_id', $selectedCategoryId))
            ->orderByDesc('average_rating')
            ->get();

        $customer = $request->user()->customer()->with('addresses')->firstOrCreate(['user_id' => $request->user()->id]);
        $settings = [
            'service_charge_percent' => (float) SystemSetting::getValue('service_charge_percent', 5),
            'booking_fee_amount' => (float) SystemSetting::getValue('booking_fee_amount', 25),
            'payment_mode' => (string) SystemSetting::getValue('payment_mode', 'manual_offline'),
        ];

        return view('customer.bookings.create', compact('categories', 'workers', 'selectedCategoryId', 'selectedWorker', 'customer', 'settings'));
    }

    public function availableProfessionals(Request $request, BookingAllocationService $service): JsonResponse
    {
        $categoryId = $request->query('category_id');
        $city = trim((string) $request->query('city', ''));
        $bookingDate = $request->query('booking_date');
        $slotType = $request->query('slot_type', ServiceBooking::SLOT_HALF_MORNING);
        $durationType = $slotType === ServiceBooking::SLOT_FULL_DAY ? 'full_day' : 'half_day';
        $minExp = $request->query('min_experience');
        $minRating = $request->query('min_rating');
        $skillKeyword = trim((string) $request->query('skill', ''));

        $workers = Worker::with(['serviceCategory', 'skills'])
            ->where('verification_status', Worker::VERIFICATION_VERIFIED)
            ->where('is_available', true)
            ->when($categoryId, fn ($q) => $q->where('service_category_id', $categoryId))
            ->when($minExp, fn ($q) => $q->where('experience_years', '>=', (int) $minExp))
            ->when($minRating, fn ($q) => $q->where('total_reviews', '>', 0)->where('average_rating', '>=', (float) $minRating))
            ->when($skillKeyword !== '', fn ($q) => $q->whereHas('skills', fn ($sq) => $sq->where('name', 'like', "%{$skillKeyword}%")))
            ->when($city !== '', function ($q) use ($city) {
                $q->where(function ($sq) use ($city) {
                    $sq->where('primary_city', 'like', "%{$city}%")
                        ->orWhereHas('serviceAreas', fn ($aq) => $aq->where('city', 'like', "%{$city}%")->orWhere('postal_code', 'like', "%{$city}%"));
                });
            })
            ->orderByDesc('average_rating')
            ->orderByDesc('experience_years')
            ->get()
            ->filter(function (Worker $worker) use ($service, $bookingDate, $slotType, $durationType) {
                if (! $bookingDate) {
                    return true;
                }

                return $service->isWorkerAvailableOnDate($worker, $bookingDate, $durationType)
                    && ! $service->hasConflict($worker, $bookingDate, $slotType);
            })
            ->values()
            ->map(fn (Worker $w) => [
                'id' => $w->id,
                'full_name' => $w->full_name,
                'profile_url' => route('workers.show', $w),
                'photo_url' => $w->photo_url,
                'category_name' => $w->serviceCategory?->name,
                'primary_city' => $w->primary_city,
                'experience_years' => $w->experience_years,
                'half_day_rate' => (float) $w->half_day_rate,
                'full_day_rate' => (float) $w->full_day_rate,
                'average_rating' => (float) $w->average_rating,
                'total_reviews' => (int) $w->total_reviews,
                'skills' => $w->skills->pluck('name')->take(4)->values(),
            ]);

        return response()->json(['workers' => $workers]);
    }

    public function store(Request $request, BookingAllocationService $service): RedirectResponse
    {
        $customer = $request->user()->customer()->firstOrCreate(['user_id' => $request->user()->id]);

        $validated = $request->validate([
            'service_category_id' => ['required', 'exists:service_categories,id'],
            'worker_id' => ['nullable', 'exists:workers,id'],
            'service_title' => ['nullable', 'string', 'max:180'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'slot_type' => ['required', Rule::in([
                ServiceBooking::SLOT_HALF_MORNING,
                ServiceBooking::SLOT_HALF_AFTERNOON,
                ServiceBooking::SLOT_FULL_DAY,
            ])],
            'preferred_start_time' => ['nullable', 'date_format:H:i'],
            'service_address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'work_description' => ['required', 'string', 'max:2000'],
            'additional_instructions' => ['nullable', 'string', 'max:1000'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if (! empty($validated['preferred_start_time'])) {
            $validated['preferred_start_time'] .= ':00';
        }

        $booking = $service->createBooking($customer, $validated, $request->file('photos', []));

        return redirect()->route('customer.bookings.show', $booking)
            ->with('success', "Booking {$booking->booking_code} confirmed and recorded.");
    }

    public function show(ServiceBooking $booking): View
    {
        $this->authorize('view', $booking);

        $booking->load(['serviceCategory', 'assignedWorker', 'statusHistory.changedByUser', 'payment.receipt', 'review', 'photos']);

        return view('customer.bookings.show', compact('booking'));
    }

    public function confirmCompletion(Request $request, ServiceBooking $booking): RedirectResponse
    {
        $this->authorize('cancel', $booking);

        if ($booking->status !== ServiceBooking::STATUS_COMPLETED) {
            return back()->withErrors(['booking' => 'Completion can only be confirmed once the professional marks the service completed.']);
        }

        $booking->update(['customer_confirmed_at' => now()]);

        return back()->with('success', 'Thank you for confirming service completion.');
    }

    public function cancel(Request $request, ServiceBooking $booking, BookingAllocationService $service): RedirectResponse
    {
        $this->authorize('cancel', $booking);

        if (in_array($booking->status, [ServiceBooking::STATUS_COMPLETED, ServiceBooking::STATUS_CANCELLED], true)) {
            return back()->withErrors(['booking' => 'This booking cannot be cancelled.']);
        }

        $windowHours = (int) SystemSetting::getValue('cancellation_window_hours', 6);
        $bookingStart = Carbon::parse($booking->booking_date->toDateString() . ' ' . ($booking->preferred_start_time ?: '09:00:00'));

        if (now()->diffInHours($bookingStart, false) < $windowHours && ! $request->user()->hasRole('super_admin')) {
            return back()->withErrors([
                'booking' => "Cancellations must be made at least {$windowHours} hours before the scheduled service start.",
            ]);
        }

        $validated = $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $service->updateStatus(
            $booking,
            ServiceBooking::STATUS_CANCELLED,
            $request->user(),
            $validated['cancellation_reason'] ?? 'Cancelled by customer'
        );

        return back()->with('success', 'Booking cancelled.');
    }

    public function storeReview(Request $request, ServiceBooking $booking): RedirectResponse
    {
        $this->authorize('cancel', $booking);

        if ($booking->status !== ServiceBooking::STATUS_COMPLETED || ! $booking->assigned_worker_id) {
            return back()->withErrors(['review' => 'Reviews can only be submitted for completed bookings with an assigned worker.']);
        }

        if ($booking->review) {
            return back()->withErrors(['review' => 'You have already reviewed this booking.']);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1500'],
        ]);

        Review::create([
            'service_booking_id' => $booking->id,
            'customer_id' => $booking->customer_id,
            'worker_id' => $booking->assigned_worker_id,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
            'is_approved' => true,
        ]);

        $worker = $booking->assignedWorker;
        $stats = Review::where('worker_id', $worker->id)->where('is_approved', true)
            ->selectRaw('COUNT(*) as total, AVG(rating) as avg_rating')
            ->first();

        $worker->update([
            'total_reviews' => (int) ($stats->total ?? 0),
            'average_rating' => round((float) ($stats->avg_rating ?? 0), 2),
        ]);

        return back()->with('success', 'Thank you for your review!');
    }
}
