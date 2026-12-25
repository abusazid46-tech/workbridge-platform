<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\BookingResource;
use App\Models\Role;
use App\Models\ServiceBooking;
use App\Models\Worker;
use App\Services\BookingAllocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookingController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = ServiceBooking::with(['serviceCategory', 'assignedWorker', 'payment']);

        if ($user->hasRole(Role::SUPER_ADMIN)) {
            // Super admin sees all bookings
        } elseif ($user->hasRole(Role::CUSTOMER) && $user->customer) {
            $query->where('customer_id', $user->customer->id);
        } elseif ($user->hasRole(Role::WORKER) && $user->worker) {
            $query->where('assigned_worker_id', $user->worker->id);
        } else {
            return $this->fail('Forbidden.', 403);
        }

        $bookings = $query->latest()->paginate(15);

        return $this->paginated($bookings, BookingResource::collection($bookings), 'Bookings retrieved.');
    }

    public function store(Request $request, BookingAllocationService $service): JsonResponse
    {
        $customer = $request->user()->customer;
        if (! $customer) {
            return $this->fail('Only customers can create service bookings.', 403);
        }

        $validated = $request->validate([
            'service_category_id' => ['required', 'exists:service_categories,id'],
            'worker_id' => ['nullable', 'exists:workers,id'],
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
        ]);

        if (! empty($validated['preferred_start_time'])) {
            $validated['preferred_start_time'] .= ':00';
        }

        $booking = $service->createBooking($customer, $validated);

        return $this->ok(new BookingResource($booking), 'Service booking created.', 201);
    }

    public function show(ServiceBooking $booking): JsonResponse
    {
        $this->authorize('view', $booking);

        return $this->ok(new BookingResource($booking->load(['serviceCategory', 'assignedWorker', 'payment'])), 'Booking retrieved.');
    }

    public function assign(Request $request, ServiceBooking $booking, BookingAllocationService $service): JsonResponse
    {
        if (! $request->user()->hasRole(Role::SUPER_ADMIN)) {
            return $this->fail('Only administrators can assign workers.', 403);
        }

        $validated = $request->validate(['worker_id' => ['required', 'exists:workers,id']]);
        $worker = Worker::findOrFail($validated['worker_id']);
        $service->assignWorker($booking, $worker, $request->user());

        return $this->ok(new BookingResource($booking->fresh(['serviceCategory', 'assignedWorker', 'payment'])), 'Worker assigned.');
    }

    public function respond(Request $request, ServiceBooking $booking, BookingAllocationService $service): JsonResponse
    {
        $this->authorize('respondAsWorker', $booking);

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['accept', 'reject'])],
            'rejection_reason' => ['required_if:decision,reject', 'nullable', 'string', 'max:500'],
        ]);

        $updated = $service->workerRespond(
            $booking,
            $request->user()->worker,
            $validated['decision'] === 'accept',
            $validated['rejection_reason'] ?? null
        );

        return $this->ok(new BookingResource($updated->load(['serviceCategory', 'assignedWorker', 'payment'])), 'Response recorded.');
    }

    public function updateStatus(Request $request, ServiceBooking $booking, BookingAllocationService $service): JsonResponse
    {
        $user = $request->user();
        $allowed = $user->hasRole(Role::SUPER_ADMIN)
            || ($user->worker && $user->worker->id === $booking->assigned_worker_id);

        if (! $allowed) {
            return $this->fail('Forbidden.', 403);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(ServiceBooking::STATUSES)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $service->updateStatus($booking, $validated['status'], $user, $validated['notes'] ?? null);

        return $this->ok(new BookingResource($updated->load(['serviceCategory', 'assignedWorker', 'payment'])), 'Status updated.');
    }
}
