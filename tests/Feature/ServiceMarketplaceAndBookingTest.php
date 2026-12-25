<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\ServiceBooking;
use App\Models\ServiceCategory;
use App\Models\WorkerAvailability;
use Carbon\Carbon;
use Tests\TestCase;

class ServiceMarketplaceAndBookingTest extends TestCase
{
    public function test_customer_booking_admin_assignment_conflict_prevention_rejection_reassignment_and_completion(): void
    {
        $this->seedCore();

        $admin = $this->createUserWithRole(Role::SUPER_ADMIN);
        $category = ServiceCategory::firstOrFail();
        $workerUser1 = $this->createUserWithRole(Role::WORKER, ['name' => 'Raju Electrician', 'service_category_id' => $category->id]);
        $workerUser2 = $this->createUserWithRole(Role::WORKER, ['name' => 'Bikash Electrician', 'service_category_id' => $category->id]);
        $customerUser = $this->createUserWithRole(Role::CUSTOMER);
        $otherCustomer = $this->createUserWithRole(Role::CUSTOMER);

        $worker1 = $workerUser1->worker;
        $worker2 = $workerUser2->worker;

        $targetDate = now()->addDays(3)->toDateString();
        $dayOfWeek = Carbon::parse($targetDate)->dayOfWeek;

        // Configure worker availability for that weekday
        WorkerAvailability::create([
            'worker_id' => $worker1->id,
            'day_of_week' => $dayOfWeek,
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'supports_half_day' => true,
            'supports_full_day' => true,
            'is_active' => true,
        ]);

        // Customer creates booking 1 (half-day morning, unassigned)
        $this->actingAs($customerUser)->post('/customer/bookings', [
            'service_category_id' => $category->id,
            'booking_date' => $targetDate,
            'slot_type' => ServiceBooking::SLOT_HALF_MORNING,
            'service_address' => '45 Zoo Road',
            'city' => 'Guwahati',
            'work_description' => 'Fix main distribution board MCB.',
        ])->assertRedirect();

        $booking1 = ServiceBooking::firstOrFail();
        $this->assertEquals(ServiceBooking::STATUS_REQUESTED, $booking1->status);

        // Other customer cannot view booking1 (IDOR protection)
        $this->actingAs($otherCustomer)->get("/customer/bookings/{$booking1->id}")->assertForbidden();

        // Admin assigns worker1 to booking1
        $this->actingAs($admin)->post("/admin/bookings/{$booking1->id}/assign", [
            'worker_id' => $worker1->id,
        ])->assertRedirect();
        $this->assertEquals(ServiceBooking::STATUS_ASSIGNED, $booking1->fresh()->status);

        // Customer creates booking 2 on SAME date as full_day with worker1 -> must fail with conflict!
        $conflictRes = $this->actingAs($customerUser)->post('/customer/bookings', [
            'service_category_id' => $category->id,
            'worker_id' => $worker1->id,
            'booking_date' => $targetDate,
            'slot_type' => ServiceBooking::SLOT_FULL_DAY,
            'service_address' => '99 Beltola',
            'city' => 'Guwahati',
            'work_description' => 'Full house rewiring.',
        ]);
        $conflictRes->assertSessionHasErrors('worker_id');

        // Worker1 rejects booking1 -> slot lock is released
        $this->actingAs($workerUser1)->post("/worker/bookings/{$booking1->id}/respond", [
            'decision' => 'reject',
            'rejection_reason' => 'Out of station on that date.',
        ])->assertRedirect();
        $this->assertEquals(ServiceBooking::STATUS_REJECTED, $booking1->fresh()->status);
        $this->assertNull($booking1->fresh()->assigned_worker_id);

        // Admin reassigns booking1 to worker2
        $this->actingAs($admin)->post("/admin/bookings/{$booking1->id}/assign", [
            'worker_id' => $worker2->id,
        ])->assertRedirect();

        // Worker2 accepts, marks in progress, and completes
        $this->actingAs($workerUser2)->post("/worker/bookings/{$booking1->id}/respond", [
            'decision' => 'accept',
        ])->assertRedirect();
        $this->assertEquals(ServiceBooking::STATUS_CONFIRMED, $booking1->fresh()->status);

        $this->actingAs($workerUser2)->patch("/worker/bookings/{$booking1->id}/progress", [
            'status' => ServiceBooking::STATUS_IN_PROGRESS,
        ])->assertRedirect();

        $this->actingAs($workerUser2)->patch("/worker/bookings/{$booking1->id}/progress", [
            'status' => ServiceBooking::STATUS_COMPLETED,
        ])->assertRedirect();

        $this->assertEquals(ServiceBooking::STATUS_COMPLETED, $booking1->fresh()->status);
        $this->assertDatabaseHas('worker_earnings', [
            'worker_id' => $worker2->id,
            'service_booking_id' => $booking1->id,
        ]);

        // Customer submits rating & review
        $this->actingAs($customerUser)->post("/customer/bookings/{$booking1->id}/review", [
            'rating' => 5,
            'comment' => 'Prompt and clean work.',
        ])->assertRedirect();

        $this->assertEquals(1, $worker2->fresh()->total_reviews);
        $this->assertEquals(5.00, (float) $worker2->fresh()->average_rating);
    }
}
