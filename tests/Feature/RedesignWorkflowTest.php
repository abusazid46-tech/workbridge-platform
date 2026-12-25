<?php

namespace Tests\Feature;

use App\Models\BookingPhoto;
use App\Models\CustomerAddress;
use App\Models\Job;
use App\Models\Role;
use App\Models\ServiceBooking;
use App\Models\ServiceCategory;
use App\Models\SystemSetting;
use App\Models\WorkerAvailability;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RedesignWorkflowTest extends TestCase
{
    public function test_all_twelve_service_categories_exist_with_distinct_local_webp_images(): void
    {
        $this->seedCore();

        $required = [
            'Electrician',
            'Plumber',
            'Carpenter',
            'AC Technician',
            'Painter',
            'Mechanic',
            'Cleaning Staff',
            'Construction Worker',
            'Appliance Repair',
            'General Labour',
            'Delivery Worker',
            'Other Skilled Services',
        ];

        $paths = [];
        foreach ($required as $name) {
            $category = ServiceCategory::where('name', $name)->first();
            $this->assertNotNull($category, "Missing category: {$name}");
            $this->assertFileExists(public_path($category->image_path));
            $paths[] = $category->image_path;
        }

        $this->assertCount(12, array_unique($paths), 'Each of the 12 categories must have a distinct photograph.');
    }

    public function test_support_placeholder_removed_and_admin_settings_drive_footer_and_contact_page(): void
    {
        $this->seedCore();

        $this->get('/')
            ->assertOk()
            ->assertSee('Find Meaningful Careers. Hire Skilled Professionals.')
            ->assertDontSee('support@workbridge.local');

        $admin = $this->createUserWithRole(Role::SUPER_ADMIN);
        $this->actingAs($admin)->put('/admin/settings', [
            'settings' => [
                'support_email' => 'care@lumereglobal.com',
                'support_phone' => '+91-9876543210',
                'support_address' => 'Guwahati, Assam',
            ],
        ])->assertRedirect();

        $this->assertEquals('care@lumereglobal.com', SystemSetting::getValue('support_email'));
        $this->get('/contact-us')->assertOk()->assertSee('care@lumereglobal.com')->assertSee('Guwahati, Assam');
    }

    public function test_worker_search_filters_and_profile_sections_render_cleanly(): void
    {
        $this->seedCore();

        $category = ServiceCategory::where('name', 'Electrician')->firstOrFail();
        $workerUser = $this->createUserWithRole(Role::WORKER, ['service_category_id' => $category->id]);
        $worker = $workerUser->worker;
        $worker->update([
            'experience_years' => 7,
            'qualifications' => 'ITI Licensed Wireman',
        ]);
        $worker->serviceAreas()->create(['city' => 'Guwahati', 'postal_code' => '781005', 'radius_km' => 15]);
        WorkerAvailability::create([
            'worker_id' => $worker->id,
            'day_of_week' => 1,
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'supports_half_day' => true,
            'supports_full_day' => true,
            'is_active' => true,
        ]);

        $this->get('/workers?city=781005&min_experience=5&available_only=1&sort=experience')
            ->assertOk()
            ->assertSee($worker->full_name);

        $this->get("/workers/{$worker->id}")
            ->assertOk()
            ->assertSee('ITI Licensed Wireman')
            ->assertSee('781005')
            ->assertSee('Monday');
    }

    public function test_multistep_booking_problem_photos_saved_addresses_completion_confirmation_and_idor_guards(): void
    {
        Storage::fake('local');
        $this->seedCore();

        $category = ServiceCategory::where('name', 'Electrician')->firstOrFail();
        $customerUser = $this->createUserWithRole(Role::CUSTOMER);
        $strangerCustomer = $this->createUserWithRole(Role::CUSTOMER);
        $workerUser = $this->createUserWithRole(Role::WORKER, ['service_category_id' => $category->id]);

        $this->actingAs($customerUser)->post('/customer/addresses', [
            'label' => 'Home',
            'address_line' => '21 Zoo Tiniali',
            'city' => 'Guwahati',
            'postal_code' => '781024',
            'is_default' => '1',
        ])->assertRedirect();

        $address = CustomerAddress::firstOrFail();
        $this->actingAs($strangerCustomer)->delete("/customer/addresses/{$address->id}")->assertForbidden();

        $this->actingAs($customerUser)
            ->getJson('/customer/bookings/professionals?category_id=' . $category->id . '&city=Guwahati&booking_date=' . now()->addDays(2)->toDateString() . '&slot_type=half_day_morning')
            ->assertOk()
            ->assertJsonCount(1, 'workers');

        $photo = UploadedFile::fake()->createWithContent(
            'breaker-panel.webp',
            file_get_contents(public_path('images/services/electrician.webp'))
        );

        $this->actingAs($customerUser)->post('/customer/bookings', [
            'service_category_id' => $category->id,
            'worker_id' => $workerUser->worker->id,
            'service_title' => 'Breaker Panel Replacement',
            'booking_date' => now()->addDays(2)->toDateString(),
            'slot_type' => ServiceBooking::SLOT_HALF_MORNING,
            'service_address' => '21 Zoo Tiniali',
            'city' => 'Guwahati',
            'postal_code' => '781024',
            'work_description' => 'Main MCB keeps tripping.',
            'additional_instructions' => 'Call at gate.',
            'photos' => [$photo],
        ])->assertRedirect();

        $booking = ServiceBooking::firstOrFail();
        $bookingPhoto = BookingPhoto::firstOrFail();
        Storage::disk('local')->assertExists($bookingPhoto->file_path);

        $this->actingAs($strangerCustomer)->get("/documents/booking-photos/{$bookingPhoto->id}")->assertForbidden();
        $this->actingAs($customerUser)->get("/documents/booking-photos/{$bookingPhoto->id}")->assertOk();
        $this->actingAs($workerUser)->get("/documents/booking-photos/{$bookingPhoto->id}")->assertOk();

        $this->actingAs($workerUser)->post("/worker/bookings/{$booking->id}/respond", ['decision' => 'accept'])->assertRedirect();
        $this->assertDatabaseHas('booking_status_history', ['service_booking_id' => $booking->id, 'to_status' => 'Accepted']);
        $this->assertDatabaseHas('booking_status_history', ['service_booking_id' => $booking->id, 'to_status' => 'Confirmed']);

        $this->actingAs($workerUser)->patch("/worker/bookings/{$booking->id}/progress", [
            'status' => ServiceBooking::STATUS_COMPLETED,
            'notes' => 'Replaced 32A MCB and tested load.',
        ])->assertRedirect();

        $this->assertEquals('Replaced 32A MCB and tested load.', $booking->fresh()->completion_notes);

        $this->actingAs($customerUser)->post("/customer/bookings/{$booking->id}/confirm-completion")->assertRedirect();
        $this->assertNotNull($booking->fresh()->customer_confirmed_at);
    }

    public function test_job_seeker_saved_jobs_and_admin_availability_reports_and_cms_work(): void
    {
        $this->seedCore();

        $admin = $this->createUserWithRole(Role::SUPER_ADMIN);
        $employer = $this->createUserWithRole(Role::EMPLOYER);
        $seeker = $this->createUserWithRole(Role::JOB_SEEKER);
        $workerUser = $this->createUserWithRole(Role::WORKER);

        $job = Job::create([
            'employer_id' => $employer->employer->id,
            'title' => 'Electrical Supervisor',
            'slug' => 'electrical-supervisor-' . uniqid(),
            'company_name_snapshot' => $employer->employer->company_name,
            'category_name' => 'Engineering',
            'description' => 'Supervise wiring operations.',
            'employment_type' => 'full_time',
            'vacancies_count' => 2,
            'location_city' => 'Guwahati',
            'work_mode' => 'onsite',
            'status' => 'active',
            'published_at' => now(),
        ]);

        $this->actingAs($seeker)->post("/job-seeker/saved-jobs/{$job->id}/toggle")->assertRedirect();
        $this->assertDatabaseHas('saved_jobs', ['job_id' => $job->id, 'job_seeker_id' => $seeker->jobSeeker->id]);
        $this->actingAs($seeker)->get('/job-seeker/saved-jobs')->assertOk()->assertSee('Electrical Supervisor');

        // Non-admin blocked from new Admin endpoints
        $this->actingAs($seeker)->get('/admin/availability')->assertForbidden();
        $this->actingAs($seeker)->get('/admin/reports')->assertForbidden();

        // Super Admin manages availability, reports, and CMS
        $this->actingAs($admin)->get('/admin/availability')->assertOk()->assertSee($workerUser->worker->full_name);
        $this->actingAs($admin)->patch("/admin/availability/workers/{$workerUser->worker->id}/toggle")->assertRedirect();
        $this->assertFalse($workerUser->worker->fresh()->is_available);

        $this->actingAs($admin)->get('/admin/reports')->assertOk()->assertSee('Service Category Performance');

        $this->actingAs($admin)->post('/admin/cms', [
            'key' => 'home_notice',
            'title' => '24/7 Support Available',
            'body' => 'Verified professionals on demand.',
        ])->assertRedirect();
        $this->assertDatabaseHas('cms_contents', ['key' => 'home_notice']);
    }
}
