<?php

namespace Tests;

use App\Models\Customer;
use App\Models\Employer;
use App\Models\JobSeeker;
use App\Models\Role;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\Worker;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function seedCore(): void
    {
        $this->seed(DatabaseSeeder::class);
    }

    protected function createUserWithRole(string $roleName, array $overrides = []): User
    {
        if (! Role::where('name', $roleName)->exists()) {
            $this->seedCore();
        }

        $email = $overrides['email'] ?? strtolower($roleName) . '-' . Str::random(6) . '@example.test';
        $user = User::create([
            'name' => $overrides['name'] ?? ucfirst(str_replace('_', ' ', $roleName)) . ' User',
            'email' => $email,
            'phone' => $overrides['phone'] ?? '9876543210',
            'password' => Hash::make($overrides['password'] ?? 'TestPass123!'),
            'status' => $overrides['status'] ?? User::STATUS_ACTIVE,
            'approval_status' => 'approved',
            'email_verified_at' => now(),
        ]);

        UserProfile::create(['user_id' => $user->id, 'city' => $overrides['city'] ?? 'Guwahati']);
        $user->assignRole($roleName);

        if ($roleName === Role::JOB_SEEKER) {
            JobSeeker::create([
                'user_id' => $user->id,
                'current_location' => 'Guwahati',
                'total_experience_years' => 3,
            ]);
        } elseif ($roleName === Role::EMPLOYER) {
            Employer::create([
                'user_id' => $user->id,
                'company_name' => $overrides['company_name'] ?? 'Assam Tech Works',
                'slug' => Str::slug(($overrides['company_name'] ?? 'Assam Tech Works') . '-' . $user->id),
                'contact_person' => $user->name,
                'contact_email' => $user->email,
                'contact_phone' => $user->phone,
                'city' => 'Guwahati',
                'verification_status' => $overrides['verification_status'] ?? Employer::VERIFICATION_VERIFIED,
            ]);
        } elseif ($roleName === Role::WORKER) {
            $categoryId = $overrides['service_category_id'] ?? ServiceCategory::firstOrFail()->id;
            Worker::create([
                'user_id' => $user->id,
                'service_category_id' => $categoryId,
                'full_name' => $user->name,
                'phone' => $user->phone,
                'primary_city' => $overrides['city'] ?? 'Guwahati',
                'half_day_rate' => 600,
                'full_day_rate' => 1100,
                'verification_status' => $overrides['verification_status'] ?? Worker::VERIFICATION_VERIFIED,
                'is_available' => $overrides['is_available'] ?? true,
            ]);
        } elseif ($roleName === Role::CUSTOMER) {
            Customer::create([
                'user_id' => $user->id,
                'default_address' => '12 GS Road',
                'city' => 'Guwahati',
                'postal_code' => '781005',
            ]);
        }

        return $user->fresh();
    }
}
