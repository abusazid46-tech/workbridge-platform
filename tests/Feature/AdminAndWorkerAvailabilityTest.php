<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\ServiceBooking;
use App\Models\ServiceCategory;
use App\Models\WorkerAvailability;
use Carbon\Carbon;
use Tests\TestCase;

class AdminAndWorkerAvailabilityTest extends TestCase
{
    public function test_worker_availability_schedule_blocks_unavailable_days(): void
    {
        $this->seedCore();

        $category = ServiceCategory::firstOrFail();
        $workerUser = $this->createUserWithRole(Role::WORKER, ['service_category_id' => $category->id]);
        $customerUser = $this->createUserWithRole(Role::CUSTOMER);
        $worker = $workerUser->worker;

        $targetDate = now()->addDays(5)->toDateString();
        $dayOfWeek = Carbon::parse($targetDate)->dayOfWeek;

        // Mark that weekday inactive via worker availability endpoint
        $daysPayload = [];
        for ($d = 0; $d <= 6; $d++) {
            $daysPayload[$d] = [
                'is_active' => $d === $dayOfWeek ? '0' : '1',
                'start_time' => '09:00',
                'end_time' => '18:00',
                'supports_half_day' => '1',
                'supports_full_day' => '1',
            ];
        }

        $this->actingAs($workerUser)->put('/worker/profile/availability', [
            'days' => $daysPayload,
        ])->assertRedirect();

        $this->assertDatabaseHas('worker_availability', [
            'worker_id' => $worker->id,
            'day_of_week' => $dayOfWeek,
            'is_active' => false,
        ]);

        // Customer trying to book that worker on their off-day is rejected
        $this->actingAs($customerUser)->post('/customer/bookings', [
            'service_category_id' => $category->id,
            'worker_id' => $worker->id,
            'booking_date' => $targetDate,
            'slot_type' => ServiceBooking::SLOT_HALF_MORNING,
            'service_address' => '10 GS Road',
            'city' => 'Guwahati',
            'work_description' => 'Switch repair.',
        ])->assertSessionHasErrors('worker_id');
    }

    public function test_admin_can_verify_users_manage_categories_and_create_admin_via_artisan(): void
    {
        $this->seedCore();

        $admin = $this->createUserWithRole(Role::SUPER_ADMIN);
        $employerUser = $this->createUserWithRole(Role::EMPLOYER, ['verification_status' => 'pending']);
        $workerUser = $this->createUserWithRole(Role::WORKER, ['verification_status' => 'pending']);

        $this->actingAs($admin)->patch("/admin/verifications/employers/{$employerUser->employer->id}", [
            'verification_status' => 'verified',
        ])->assertRedirect();

        $this->assertEquals('verified', $employerUser->employer->fresh()->verification_status);

        $this->actingAs($admin)->patch("/admin/verifications/workers/{$workerUser->worker->id}", [
            'verification_status' => 'verified',
            'is_featured' => '1',
        ])->assertRedirect();

        $this->assertEquals('verified', $workerUser->worker->fresh()->verification_status);
        $this->assertTrue($workerUser->worker->fresh()->is_featured);

        $this->actingAs($admin)->post('/admin/categories', [
            'name' => 'Solar Installer',
            'description' => 'Rooftop PV installation',
            'base_half_day_rate' => 700,
            'base_full_day_rate' => 1300,
            'service_charge_percent' => 5,
            'booking_fee_amount' => 30,
        ])->assertRedirect();

        $this->assertDatabaseHas('service_categories', ['name' => 'Solar Installer']);

        $this->artisan('workbridge:create-admin', [
            '--name' => 'Platform Ops',
            '--email' => 'ops@example.test',
            '--password' => 'OpsSecret123!',
        ])->assertExitCode(0);

        $this->assertDatabaseHas('users', ['email' => 'ops@example.test']);
    }
}
