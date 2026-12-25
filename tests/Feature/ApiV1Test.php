<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\ServiceBooking;
use App\Models\ServiceCategory;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiV1Test extends TestCase
{
    public function test_api_v1_authentication_jobs_and_booking_workflow(): void
    {
        $this->seedCore();

        // Register via API
        $regRes = $this->postJson('/api/v1/auth/register', [
            'name' => 'Mobile Customer',
            'email' => 'mobile.customer@example.test',
            'phone' => '9876500001',
            'role' => Role::CUSTOMER,
            'city' => 'Guwahati',
            'password' => 'MobilePass123',
            'password_confirmation' => 'MobilePass123',
        ]);

        $regRes->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'email', 'role']]]);

        // Login via API
        $loginRes = $this->postJson('/api/v1/auth/login', [
            'email' => 'mobile.customer@example.test',
            'password' => 'MobilePass123',
        ]);
        $loginRes->assertOk()->assertJsonPath('success', true);
        $token = $loginRes->json('data.token');

        // Public catalog endpoints
        $this->getJson('/api/v1/services/categories')->assertOk()->assertJsonPath('success', true);
        $this->getJson('/api/v1/jobs')->assertOk()->assertJsonPath('success', true);
        $this->getJson('/api/v1/workers')->assertOk()->assertJsonPath('success', true);

        // Protected endpoint without token fails
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();

        // Protected endpoint with Bearer token succeeds
        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'mobile.customer@example.test');

        // Customer creates booking via API
        $category = ServiceCategory::firstOrFail();
        $bookingRes = $this->withToken($token)->postJson('/api/v1/bookings', [
            'service_category_id' => $category->id,
            'booking_date' => now()->addDays(2)->toDateString(),
            'slot_type' => ServiceBooking::SLOT_HALF_MORNING,
            'service_address' => '18 Chandmari',
            'city' => 'Guwahati',
            'work_description' => 'Switchboard check.',
        ]);

        $bookingRes->assertCreated()->assertJsonPath('success', true);

        // Role guard: customer cannot post a job via API
        $this->withToken($token)->postJson('/api/v1/jobs', [
            'title' => 'Unauthorized Job',
        ])->assertForbidden();

        // Employer authenticated via Sanctum can post job via API
        $employer = $this->createUserWithRole(Role::EMPLOYER);
        Sanctum::actingAs($employer);

        $this->postJson('/api/v1/jobs', [
            'title' => 'Field Technician',
            'category_name' => 'Maintenance',
            'description' => 'On-site field work.',
            'experience_min_years' => 1,
            'employment_type' => 'full_time',
            'vacancies_count' => 2,
            'location_city' => 'Guwahati',
            'work_mode' => 'onsite',
        ])->assertCreated()->assertJsonPath('data.title', 'Field Technician');
    }
}
