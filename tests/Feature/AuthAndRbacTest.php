<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    public function test_users_can_register_for_each_public_role_and_cannot_self_assign_super_admin(): void
    {
        $this->seedCore();
        $category = ServiceCategory::firstOrFail();

        $this->post('/register', [
            'name' => 'Seeker One',
            'email' => 'seeker1@example.test',
            'phone' => '9000000001',
            'role' => Role::JOB_SEEKER,
            'city' => 'Guwahati',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'terms' => '1',
        ])->assertRedirect(route('job-seeker.dashboard'));

        $this->post('/logout');

        $this->post('/register', [
            'name' => 'Employer One',
            'email' => 'employer1@example.test',
            'phone' => '9000000002',
            'role' => Role::EMPLOYER,
            'company_name' => 'Brahmaputra BuildCorp',
            'city' => 'Guwahati',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'terms' => '1',
        ])->assertRedirect(route('employer.dashboard'));

        $this->post('/logout');

        $this->post('/register', [
            'name' => 'Worker One',
            'email' => 'worker1@example.test',
            'phone' => '9000000003',
            'role' => Role::WORKER,
            'service_category_id' => $category->id,
            'city' => 'Guwahati',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'terms' => '1',
        ])->assertRedirect(route('worker.dashboard'));

        $this->post('/logout');

        $this->post('/register', [
            'name' => 'Customer One',
            'email' => 'customer1@example.test',
            'phone' => '9000000004',
            'role' => Role::CUSTOMER,
            'city' => 'Guwahati',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'terms' => '1',
        ])->assertRedirect(route('customer.dashboard'));

        $this->post('/logout');

        // Attempt privilege escalation via registration
        $this->post('/register', [
            'name' => 'Hacker',
            'email' => 'hacker@example.test',
            'phone' => '9000000005',
            'role' => Role::SUPER_ADMIN,
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'terms' => '1',
        ])->assertSessionHasErrors('role');
    }

    public function test_role_based_access_prevents_cross_portal_access_and_blocks_suspended_users(): void
    {
        $this->seedCore();
        $seeker = $this->createUserWithRole(Role::JOB_SEEKER);
        $admin = $this->createUserWithRole(Role::SUPER_ADMIN);

        $this->actingAs($seeker)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($seeker)->get('/employer/dashboard')->assertForbidden();
        $this->actingAs($seeker)->get('/worker/dashboard')->assertForbidden();
        $this->actingAs($seeker)->get('/customer/dashboard')->assertForbidden();
        $this->actingAs($seeker)->get('/job-seeker/dashboard')->assertOk();

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();

        // Suspend user and verify access is blocked
        $seeker->update(['status' => User::STATUS_SUSPENDED]);
        $this->actingAs($seeker)->get('/job-seeker/dashboard')->assertRedirect('/login');
    }

    public function test_password_reset_flow_updates_password(): void
    {
        $this->seedCore();
        $user = $this->createUserWithRole(Role::CUSTOMER);
        $token = Password::createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewSecret99',
            'password_confirmation' => 'NewSecret99',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('NewSecret99', $user->fresh()->password));
    }
}
