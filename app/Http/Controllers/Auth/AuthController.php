<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Employer;
use App\Models\JobSeeker;
use App\Models\Role;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\Worker;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ])->onlyInput('email');
        }

        $user = Auth::user();
        if ($user->status !== User::STATUS_ACTIVE) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'Your account is currently ' . $user->status . '. Please contact platform support.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route($user->dashboardRouteName()));
    }

    public function showRegister(Request $request): View
    {
        $selectedRole = in_array($request->query('role'), [
            Role::JOB_SEEKER,
            Role::EMPLOYER,
            Role::WORKER,
            Role::CUSTOMER,
        ], true) ? $request->query('role') : Role::JOB_SEEKER;

        $categories = ServiceCategory::active()->orderBy('sort_order')->get();

        return view('auth.register', compact('selectedRole', 'categories'));
    }

    public function register(Request $request, NotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:25'],
            'role' => ['required', Rule::in([Role::JOB_SEEKER, Role::EMPLOYER, Role::WORKER, Role::CUSTOMER])],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
            'city' => ['nullable', 'string', 'max:100'],
            'company_name' => ['required_if:role,' . Role::EMPLOYER, 'nullable', 'string', 'max:160'],
            'service_category_id' => ['required_if:role,' . Role::WORKER, 'nullable', 'exists:service_categories,id'],
            'terms' => ['accepted'],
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
                Role::JOB_SEEKER => JobSeeker::create([
                    'user_id' => $user->id,
                    'current_location' => $validated['city'] ?? null,
                ]),
                Role::EMPLOYER => Employer::create([
                    'user_id' => $user->id,
                    'company_name' => $validated['company_name'],
                    'slug' => Str::slug($validated['company_name']) . '-' . $user->id,
                    'contact_person' => $validated['name'],
                    'contact_email' => $validated['email'],
                    'contact_phone' => $validated['phone'],
                    'city' => $validated['city'] ?? null,
                    'verification_status' => Employer::VERIFICATION_PENDING,
                ]),
                Role::WORKER => Worker::create([
                    'user_id' => $user->id,
                    'service_category_id' => $validated['service_category_id'],
                    'full_name' => $validated['name'],
                    'phone' => $validated['phone'],
                    'primary_city' => $validated['city'] ?: 'Guwahati',
                    'verification_status' => Worker::VERIFICATION_PENDING,
                    'is_available' => true,
                ]),
                default => Customer::create([
                    'user_id' => $user->id,
                    'city' => $validated['city'] ?? null,
                ]),
            };

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        $notifications->notifyUser(
            $user,
            'Welcome to WorkBridge',
            'Your account has been created successfully. Complete your profile to get started.',
            'account',
            route($user->dashboardRouteName(), [], false)
        );

        return redirect()->route($user->dashboardRouteName())
            ->with('success', 'Welcome! Your account has been created.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'You have been logged out securely.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));
                $user->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withErrors(['email' => [__($status)]]);
    }
}
