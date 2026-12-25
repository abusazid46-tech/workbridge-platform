<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Customer;
use App\Models\Employer;
use App\Models\JobSeeker;
use App\Models\Role;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\Worker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends ApiController
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:25'],
            'role' => ['required', Rule::in([Role::JOB_SEEKER, Role::EMPLOYER, Role::WORKER, Role::CUSTOMER])],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'city' => ['nullable', 'string', 'max:100'],
            'company_name' => ['required_if:role,' . Role::EMPLOYER, 'nullable', 'string', 'max:160'],
            'service_category_id' => ['required_if:role,' . Role::WORKER, 'nullable', 'exists:service_categories,id'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => strtolower($validated['email']),
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
                'status' => User::STATUS_ACTIVE,
                'approval_status' => 'approved',
                'last_login_at' => now(),
            ]);

            UserProfile::create([
                'user_id' => $user->id,
                'city' => $validated['city'] ?? null,
            ]);

            $user->assignRole($validated['role']);

            match ($validated['role']) {
                Role::JOB_SEEKER => JobSeeker::create(['user_id' => $user->id, 'current_location' => $validated['city'] ?? null]),
                Role::EMPLOYER => Employer::create([
                    'user_id' => $user->id,
                    'company_name' => $validated['company_name'],
                    'slug' => Str::slug($validated['company_name']) . '-' . $user->id,
                    'contact_person' => $validated['name'],
                    'contact_email' => $validated['email'],
                    'contact_phone' => $validated['phone'],
                    'city' => $validated['city'] ?? null,
                ]),
                Role::WORKER => Worker::create([
                    'user_id' => $user->id,
                    'service_category_id' => $validated['service_category_id'],
                    'full_name' => $validated['name'],
                    'phone' => $validated['phone'],
                    'primary_city' => $validated['city'] ?: 'Guwahati',
                ]),
                default => Customer::create(['user_id' => $user->id, 'city' => $validated['city'] ?? null]),
            };

            return $user;
        });

        $token = $user->createToken($validated['device_name'] ?? 'mobile-client')->plainTextToken;

        return $this->ok([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->primaryRoleName(),
                'status' => $user->status,
            ],
        ], 'Registration successful.', 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', strtolower($validated['email']))->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return $this->fail('Invalid credentials.', 401);
        }

        if ($user->status !== User::STATUS_ACTIVE) {
            return $this->fail('Account is ' . $user->status . '.', 403);
        }

        $user->forceFill(['last_login_at' => now()])->save();
        $token = $user->createToken($validated['device_name'] ?? 'mobile-client')->plainTextToken;

        return $this->ok([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->primaryRoleName(),
                'status' => $user->status,
            ],
        ], 'Authenticated.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('roles', 'profile');

        return $this->ok([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->primaryRoleName(),
            'status' => $user->status,
            'profile' => $user->profile,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->ok(null, 'Logged out.');
    }
}
