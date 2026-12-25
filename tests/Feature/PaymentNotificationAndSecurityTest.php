<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\JobApplication;
use App\Models\Payment;
use App\Models\Role;
use App\Models\ServiceBooking;
use App\Models\ServiceCategory;
use App\Services\BookingAllocationService;
use App\Services\PaymentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PaymentNotificationAndSecurityTest extends TestCase
{
    public function test_payment_verification_manual_and_razorpay_hmac_validation(): void
    {
        $this->seedCore();
        config(['services.razorpay.key_secret' => 'test_secret_123', 'services.razorpay.webhook_secret' => 'wh_secret_123']);

        $admin = $this->createUserWithRole(Role::SUPER_ADMIN);
        $customerUser = $this->createUserWithRole(Role::CUSTOMER);
        $category = ServiceCategory::firstOrFail();

        $bookingService = app(BookingAllocationService::class);
        $booking = $bookingService->createBooking($customerUser->customer, [
            'service_category_id' => $category->id,
            'booking_date' => now()->addDays(2)->toDateString(),
            'slot_type' => ServiceBooking::SLOT_HALF_MORNING,
            'service_address' => '10 Panbazar',
            'city' => 'Guwahati',
            'work_description' => 'AC servicing.',
        ]);

        $payment = $booking->payment;
        $paymentService = app(PaymentService::class);

        // Forged Razorpay signature must fail
        $this->expectException(ValidationException::class);
        $paymentService->verifyRazorpayPayment($payment, 'order_123', 'pay_123', 'invalid_signature');
    }

    public function test_valid_razorpay_signature_and_manual_admin_verification_generate_receipts(): void
    {
        $this->seedCore();
        config(['services.razorpay.key_secret' => 'test_secret_123', 'services.razorpay.webhook_secret' => 'wh_secret_123']);

        $admin = $this->createUserWithRole(Role::SUPER_ADMIN);
        $customerUser = $this->createUserWithRole(Role::CUSTOMER);
        $category = ServiceCategory::firstOrFail();
        $bookingService = app(BookingAllocationService::class);

        $booking1 = $bookingService->createBooking($customerUser->customer, [
            'service_category_id' => $category->id,
            'booking_date' => now()->addDays(2)->toDateString(),
            'slot_type' => ServiceBooking::SLOT_HALF_MORNING,
            'service_address' => '10 Panbazar',
            'city' => 'Guwahati',
            'work_description' => 'Tap replacement.',
        ]);

        $validSig = hash_hmac('sha256', 'order_abc|pay_xyz', 'test_secret_123');
        $paid1 = app(PaymentService::class)->verifyRazorpayPayment($booking1->payment, 'order_abc', 'pay_xyz', $validSig);
        $this->assertEquals(Payment::STATUS_PAID, $paid1->status);
        $this->assertNotNull($paid1->receipt);

        // Booking 2 verified via manual admin offline route
        $booking2 = $bookingService->createBooking($customerUser->customer, [
            'service_category_id' => $category->id,
            'booking_date' => now()->addDays(4)->toDateString(),
            'slot_type' => ServiceBooking::SLOT_FULL_DAY,
            'service_address' => '22 Dispur',
            'city' => 'Guwahati',
            'work_description' => 'Wiring check.',
        ]);

        $this->actingAs($admin)->post("/admin/payments/{$booking2->payment->id}/record-manual", [
            'reference_note' => 'Cash paid at desk #44',
        ])->assertRedirect();

        $this->assertEquals(Payment::STATUS_PAID, $booking2->payment->fresh()->status);
        $this->assertNotNull($booking2->payment->fresh()->receipt);

        // Webhook validation
        $payload = json_encode(['event' => 'payment.captured']);
        $whSig = hash_hmac('sha256', $payload, 'wh_secret_123');
        $this->postJson('/api/v1/payments/webhooks/razorpay', ['event' => 'payment.captured'], [
            'X-Razorpay-Signature' => $whSig,
        ])->assertOk();

        $this->postJson('/api/v1/payments/webhooks/razorpay', ['event' => 'payment.captured'], [
            'X-Razorpay-Signature' => 'bad_sig',
        ])->assertStatus(400);
    }

    public function test_file_upload_security_and_private_document_authorization(): void
    {
        Storage::fake('local');
        $this->seedCore();

        $employer = $this->createUserWithRole(Role::EMPLOYER);
        $seeker = $this->createUserWithRole(Role::JOB_SEEKER);
        $stranger = $this->createUserWithRole(Role::JOB_SEEKER);

        $job = Job::create([
            'employer_id' => $employer->employer->id,
            'title' => 'Technician',
            'slug' => 'tech-' . uniqid(),
            'company_name_snapshot' => $employer->employer->company_name,
            'category_name' => 'Maintenance',
            'description' => 'Repair work.',
            'employment_type' => 'full_time',
            'vacancies_count' => 1,
            'location_city' => 'Guwahati',
            'work_mode' => 'onsite',
            'status' => 'active',
            'published_at' => now(),
        ]);

        // Reject executable/non-PDF CV upload
        $badFile = UploadedFile::fake()->create('exploit.php', 10, 'application/x-php');
        $this->actingAs($seeker)->post("/job-seeker/jobs/{$job->id}/apply", [
            'cv' => $badFile,
        ])->assertSessionHasErrors('cv');

        // Valid PDF upload
        $pdf = UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf');
        $this->actingAs($seeker)->post("/job-seeker/jobs/{$job->id}/apply", [
            'cv' => $pdf,
        ])->assertRedirect();

        $app = JobApplication::firstOrFail();

        // Stranger cannot download seeker's CV
        $this->actingAs($stranger)->get("/documents/applications/{$app->id}/cv")->assertForbidden();

        // Owner and employer can download
        $this->actingAs($seeker)->get("/documents/applications/{$app->id}/cv")->assertOk();
        $this->actingAs($employer)->get("/documents/applications/{$app->id}/cv")->assertOk();

        // Notifications were generated for seeker and employer
        $this->assertGreaterThan(0, $seeker->notifications()->count());
        $this->assertGreaterThan(0, $employer->notifications()->count());
    }
}
