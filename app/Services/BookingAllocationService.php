<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\BookingAssignment;
use App\Models\BookingPhoto;
use App\Models\BookingStatusHistory;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\ServiceBooking;
use App\Models\ServiceCategory;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Worker;
use App\Models\WorkerEarning;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingAllocationService
{
    public function __construct(
        private NotificationService $notifications,
        private FileStorageService $files
    ) {}

    public function createBooking(Customer $customer, array $data, array $photoFiles = []): ServiceBooking
    {
        $category = ServiceCategory::where('id', $data['service_category_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $preferredWorker = null;
        if (! empty($data['worker_id'])) {
            $preferredWorker = Worker::findOrFail($data['worker_id']);
        }

        $slotType = $data['slot_type'];
        $durationType = $slotType === ServiceBooking::SLOT_FULL_DAY ? 'full_day' : 'half_day';

        $baseAmount = $durationType === 'full_day'
            ? (float) ($preferredWorker?->full_day_rate ?? $category->base_full_day_rate)
            : (float) ($preferredWorker?->half_day_rate ?? $category->base_half_day_rate);

        $serviceChargePercent = (float) ($category->service_charge_percent ?? SystemSetting::getValue('service_charge_percent', 5));
        $bookingFee = (float) ($category->booking_fee_amount ?? SystemSetting::getValue('booking_fee_amount', 25));
        $serviceChargeAmount = round($baseAmount * ($serviceChargePercent / 100), 2);
        $totalAmount = round($baseAmount + $serviceChargeAmount + $bookingFee, 2);

        return DB::transaction(function () use ($customer, $category, $preferredWorker, $data, $photoFiles, $slotType, $durationType, $baseAmount, $serviceChargeAmount, $bookingFee, $totalAmount) {
            $booking = ServiceBooking::create([
                'booking_code' => 'BK-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                'customer_id' => $customer->id,
                'service_category_id' => $category->id,
                'assigned_worker_id' => null,
                'service_title' => $data['service_title'] ?? $category->name . ' Service',
                'booking_date' => $data['booking_date'],
                'slot_type' => $slotType,
                'duration_type' => $durationType,
                'preferred_start_time' => $data['preferred_start_time'] ?? ($slotType === ServiceBooking::SLOT_HALF_AFTERNOON ? '13:30:00' : '09:00:00'),
                'service_address' => $data['service_address'],
                'city' => $data['city'],
                'postal_code' => $data['postal_code'] ?? null,
                'work_description' => $data['work_description'],
                'additional_instructions' => $data['additional_instructions'] ?? null,
                'status' => ServiceBooking::STATUS_REQUESTED,
                'base_amount' => $baseAmount,
                'service_charge_amount' => $serviceChargeAmount,
                'booking_fee_amount' => $bookingFee,
                'total_amount' => $totalAmount,
            ]);

            foreach ($photoFiles as $photoFile) {
                $stored = $this->files->storePrivateDocument($photoFile, 'bookings/photos');
                BookingPhoto::create([
                    'service_booking_id' => $booking->id,
                    'file_path' => $stored['file_path'],
                    'original_name' => $stored['original_name'],
                    'mime_type' => $stored['mime_type'],
                    'file_size' => $stored['file_size'],
                ]);
            }

            $this->logStatus($booking, null, ServiceBooking::STATUS_REQUESTED, $customer->user_id, 'Booking created by customer.');

            Payment::create([
                'payment_reference' => 'PAY-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6)),
                'service_booking_id' => $booking->id,
                'customer_id' => $customer->id,
                'amount' => $totalAmount,
                'service_charge' => $serviceChargeAmount,
                'booking_fee' => $bookingFee,
                'currency' => (string) SystemSetting::getValue('default_currency', 'INR'),
                'payment_mode' => (string) SystemSetting::getValue('payment_mode', Payment::MODE_MANUAL_OFFLINE),
                'status' => Payment::STATUS_PENDING,
            ]);

            if ($preferredWorker) {
                $this->assignWorker($booking, $preferredWorker, $customer->user);
            } else {
                $this->notifications->notifyAdmins(
                    'New Service Booking Requested',
                    "Booking {$booking->booking_code} ({$category->name}) needs worker assignment.",
                    'booking',
                    route('admin.bookings.index', [], false),
                    ['booking_id' => $booking->id]
                );
            }

            $this->notifications->notifyUser(
                $customer->user,
                'Booking Request Received',
                "Your booking {$booking->booking_code} for {$category->name} on {$booking->booking_date->format('d M Y')} is {$booking->fresh()->status}.",
                'booking',
                route('customer.bookings.index', [], false),
                ['booking_id' => $booking->id]
            );

            return $booking->fresh(['serviceCategory', 'assignedWorker', 'payment']);
        });
    }

    public function hasConflict(Worker $worker, string $bookingDate, string $slotType, ?int $ignoreBookingId = null): bool
    {
        $conflictingSlots = match ($slotType) {
            ServiceBooking::SLOT_FULL_DAY => [
                ServiceBooking::SLOT_FULL_DAY,
                ServiceBooking::SLOT_HALF_MORNING,
                ServiceBooking::SLOT_HALF_AFTERNOON,
            ],
            ServiceBooking::SLOT_HALF_MORNING => [
                ServiceBooking::SLOT_FULL_DAY,
                ServiceBooking::SLOT_HALF_MORNING,
            ],
            ServiceBooking::SLOT_HALF_AFTERNOON => [
                ServiceBooking::SLOT_FULL_DAY,
                ServiceBooking::SLOT_HALF_AFTERNOON,
            ],
            default => [$slotType],
        };

        $assignmentConflict = BookingAssignment::query()
            ->where('worker_id', $worker->id)
            ->whereDate('booking_date', $bookingDate)
            ->whereIn('status', BookingAssignment::ACTIVE_STATUSES)
            ->whereIn('slot_key', $conflictingSlots)
            ->when($ignoreBookingId, fn ($q) => $q->where('service_booking_id', '!=', $ignoreBookingId))
            ->exists();

        if ($assignmentConflict) {
            return true;
        }

        return ServiceBooking::query()
            ->where('assigned_worker_id', $worker->id)
            ->whereDate('booking_date', $bookingDate)
            ->whereIn('status', [
                ServiceBooking::STATUS_ASSIGNED,
                ServiceBooking::STATUS_ACCEPTED,
                ServiceBooking::STATUS_CONFIRMED,
                ServiceBooking::STATUS_IN_PROGRESS,
            ])
            ->whereIn('slot_type', $conflictingSlots)
            ->when($ignoreBookingId, fn ($q) => $q->where('id', '!=', $ignoreBookingId))
            ->exists();
    }

    public function isWorkerAvailableOnDate(Worker $worker, string $bookingDate, string $durationType): bool
    {
        if (! $worker->is_available) {
            return false;
        }

        $availabilities = $worker->availabilities()->get();
        if ($availabilities->isEmpty()) {
            return true;
        }

        $dayOfWeek = Carbon::parse($bookingDate)->dayOfWeek;
        $dayRule = $availabilities->firstWhere('day_of_week', $dayOfWeek);

        if (! $dayRule || ! $dayRule->is_active) {
            return false;
        }

        return $durationType === 'full_day'
            ? (bool) $dayRule->supports_full_day
            : (bool) $dayRule->supports_half_day;
    }

    public function assignWorker(ServiceBooking $booking, Worker $worker, ?User $actor = null): BookingAssignment
    {
        return DB::transaction(function () use ($booking, $worker, $actor) {
            $lockedWorker = Worker::where('id', $worker->id)->lockForUpdate()->firstOrFail();
            $lockedBooking = ServiceBooking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedBooking->status, [ServiceBooking::STATUS_COMPLETED, ServiceBooking::STATUS_CANCELLED], true)) {
                throw ValidationException::withMessages([
                    'booking' => 'Completed or cancelled bookings cannot be reassigned.',
                ]);
            }

            if ($lockedWorker->verification_status !== Worker::VERIFICATION_VERIFIED && $actor?->hasRole('super_admin') === false) {
                throw ValidationException::withMessages([
                    'worker_id' => 'Selected worker is not yet verified.',
                ]);
            }

            $dateString = $lockedBooking->booking_date->toDateString();

            if (! $this->isWorkerAvailableOnDate($lockedWorker, $dateString, $lockedBooking->duration_type)) {
                throw ValidationException::withMessages([
                    'worker_id' => 'This worker is not available for the selected date or duration.',
                ]);
            }

            if ($this->hasConflict($lockedWorker, $dateString, $lockedBooking->slot_type, $lockedBooking->id)) {
                throw ValidationException::withMessages([
                    'worker_id' => 'Worker already has a conflicting booking on this date and slot.',
                ]);
            }

            // Release any prior pending/active assignment lock on this booking before reassigning
            BookingAssignment::where('service_booking_id', $lockedBooking->id)
                ->whereIn('status', BookingAssignment::ACTIVE_STATUSES)
                ->update([
                    'status' => 'reassigned',
                    'active_slot_lock' => null,
                ]);

            $lockKey = $lockedWorker->id . ':' . $dateString . ':' . $lockedBooking->slot_type;

            $assignment = BookingAssignment::create([
                'service_booking_id' => $lockedBooking->id,
                'worker_id' => $lockedWorker->id,
                'assigned_by' => $actor?->id,
                'booking_date' => $dateString,
                'slot_key' => $lockedBooking->slot_type,
                'active_slot_lock' => $lockKey,
                'status' => 'pending',
            ]);

            $previousStatus = $lockedBooking->status;
            $lockedBooking->update([
                'assigned_worker_id' => $lockedWorker->id,
                'status' => ServiceBooking::STATUS_ASSIGNED,
            ]);

            $this->logStatus(
                $lockedBooking,
                $previousStatus,
                ServiceBooking::STATUS_ASSIGNED,
                $actor?->id,
                "Assigned to worker {$lockedWorker->full_name}."
            );

            AuditLog::record('booking.worker_assigned', $lockedBooking, ['status' => $previousStatus], [
                'worker_id' => $lockedWorker->id,
                'status' => ServiceBooking::STATUS_ASSIGNED,
            ], $actor?->id);

            $this->notifications->notifyUser(
                $lockedWorker->user,
                'New Service Booking Assigned',
                "You have a new booking assignment ({$lockedBooking->booking_code}) on {$lockedBooking->booking_date->format('d M Y')}.",
                'booking',
                route('worker.bookings.index', [], false),
                ['booking_id' => $lockedBooking->id]
            );

            $this->notifications->notifyUser(
                $lockedBooking->customer->user,
                'Worker Assigned to Booking',
                "{$lockedWorker->full_name} has been assigned to booking {$lockedBooking->booking_code}.",
                'booking',
                route('customer.bookings.index', [], false),
                ['booking_id' => $lockedBooking->id]
            );

            return $assignment;
        });
    }

    public function workerRespond(ServiceBooking $booking, Worker $worker, bool $accept, ?string $reason = null): ServiceBooking
    {
        return DB::transaction(function () use ($booking, $worker, $accept, $reason) {
            $lockedBooking = ServiceBooking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            $assignment = BookingAssignment::where('service_booking_id', $lockedBooking->id)
                ->where('worker_id', $worker->id)
                ->where('status', 'pending')
                ->latest('id')
                ->first();

            if (! $assignment) {
                throw ValidationException::withMessages([
                    'assignment' => 'No pending assignment found for you on this booking.',
                ]);
            }

            $fromStatus = $lockedBooking->status;

            if ($accept) {
                $assignment->update([
                    'status' => 'accepted',
                    'responded_at' => now(),
                ]);

                $this->logStatus($lockedBooking, $fromStatus, ServiceBooking::STATUS_ACCEPTED, $worker->user_id, 'Worker accepted the service request.');

                $lockedBooking->update([
                    'status' => ServiceBooking::STATUS_CONFIRMED,
                ]);

                $this->logStatus($lockedBooking, ServiceBooking::STATUS_ACCEPTED, ServiceBooking::STATUS_CONFIRMED, $worker->user_id, 'Booking confirmed automatically upon worker acceptance.');

                $this->notifications->notifyUser(
                    $lockedBooking->customer->user,
                    'Booking Confirmed',
                    "{$worker->full_name} accepted your booking {$lockedBooking->booking_code}.",
                    'booking',
                    route('customer.bookings.index', [], false),
                    ['booking_id' => $lockedBooking->id]
                );
            } else {
                $assignment->update([
                    'status' => 'rejected',
                    'active_slot_lock' => null,
                    'rejection_reason' => $reason,
                    'responded_at' => now(),
                ]);

                $lockedBooking->update([
                    'assigned_worker_id' => null,
                    'status' => ServiceBooking::STATUS_REJECTED,
                ]);

                $this->logStatus($lockedBooking, $fromStatus, ServiceBooking::STATUS_REJECTED, $worker->user_id, 'Worker rejected: ' . ($reason ?: 'No reason provided'));

                $this->notifications->notifyAdmins(
                    'Worker Rejected Booking',
                    "Worker {$worker->full_name} rejected {$lockedBooking->booking_code}. Reassignment required.",
                    'booking',
                    route('admin.bookings.index', [], false),
                    ['booking_id' => $lockedBooking->id]
                );

                $this->notifications->notifyUser(
                    $lockedBooking->customer->user,
                    'Booking Pending Reassignment',
                    "Your booking {$lockedBooking->booking_code} is being reassigned to another available specialist.",
                    'booking',
                    route('customer.bookings.index', [], false),
                    ['booking_id' => $lockedBooking->id]
                );
            }

            return $lockedBooking->fresh();
        });
    }

    public function updateStatus(ServiceBooking $booking, string $targetStatus, User $actor, ?string $notes = null): ServiceBooking
    {
        if (! in_array($targetStatus, ServiceBooking::STATUSES, true)) {
            throw ValidationException::withMessages(['status' => 'Invalid booking status.']);
        }

        return DB::transaction(function () use ($booking, $targetStatus, $actor, $notes) {
            $lockedBooking = ServiceBooking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
            $fromStatus = $lockedBooking->status;

            $updates = ['status' => $targetStatus];

            if ($targetStatus === ServiceBooking::STATUS_COMPLETED) {
                $updates['completed_at'] = now();
                if ($notes) {
                    $updates['completion_notes'] = $notes;
                }
            } elseif ($targetStatus === ServiceBooking::STATUS_CANCELLED) {
                $updates['cancelled_at'] = now();
                $updates['cancelled_by'] = $actor->id;
                $updates['cancellation_reason'] = $notes;
            }

            $lockedBooking->update($updates);

            if (in_array($targetStatus, [ServiceBooking::STATUS_COMPLETED, ServiceBooking::STATUS_CANCELLED], true)) {
                BookingAssignment::where('service_booking_id', $lockedBooking->id)
                    ->whereIn('status', BookingAssignment::ACTIVE_STATUSES)
                    ->update([
                        'status' => $targetStatus === ServiceBooking::STATUS_COMPLETED ? 'completed' : 'cancelled',
                        'active_slot_lock' => null,
                    ]);
            }

            if ($targetStatus === ServiceBooking::STATUS_COMPLETED && $lockedBooking->assignedWorker) {
                $worker = $lockedBooking->assignedWorker;
                $worker->increment('completed_bookings_count');

                $commissionPercent = (float) SystemSetting::getValue('platform_commission_percent', 10);
                $gross = (float) $lockedBooking->base_amount;
                $commission = round($gross * ($commissionPercent / 100), 2);
                $net = round($gross - $commission, 2);

                WorkerEarning::firstOrCreate(
                    ['service_booking_id' => $lockedBooking->id],
                    [
                        'worker_id' => $worker->id,
                        'payment_id' => $lockedBooking->payment?->id,
                        'gross_amount' => $gross,
                        'platform_commission' => $commission,
                        'net_amount' => $net,
                        'payout_status' => 'pending',
                    ]
                );
            }

            $this->logStatus($lockedBooking, $fromStatus, $targetStatus, $actor->id, $notes);

            if ($lockedBooking->customer?->user) {
                $this->notifications->notifyUser(
                    $lockedBooking->customer->user,
                    'Booking Status Updated',
                    "Booking {$lockedBooking->booking_code} status changed from {$fromStatus} to {$targetStatus}.",
                    'booking',
                    route('customer.bookings.index', [], false),
                    ['booking_id' => $lockedBooking->id, 'status' => $targetStatus]
                );
            }

            return $lockedBooking->fresh();
        });
    }

    private function logStatus(ServiceBooking $booking, ?string $fromStatus, string $toStatus, ?int $userId, ?string $notes = null): void
    {
        BookingStatusHistory::create([
            'service_booking_id' => $booking->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'changed_by' => $userId,
            'notes' => $notes,
            'created_at' => now(),
        ]);
    }
}
