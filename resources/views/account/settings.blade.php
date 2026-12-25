@extends('layouts.dashboard')

@section('page-title', 'Account Settings')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="wb-card p-6">
        <h2 class="text-base font-bold text-slate-900">Personal Details</h2>
        <form method="POST" action="{{ route('account.settings.update') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="wb-label">Full Name</label>
                <input name="name" type="text" value="{{ old('name', $user->name) }}" required class="wb-input">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="wb-label">Phone</label>
                    <input name="phone" type="text" value="{{ old('phone', $user->phone) }}" class="wb-input">
                </div>
                <div>
                    <label class="wb-label">City</label>
                    <input name="city" type="text" value="{{ old('city', $user->profile?->city) }}" class="wb-input">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="wb-label">State</label>
                    <input name="state" type="text" value="{{ old('state', $user->profile?->state) }}" class="wb-input">
                </div>
                <div>
                    <label class="wb-label">Postal Code</label>
                    <input name="postal_code" type="text" value="{{ old('postal_code', $user->profile?->postal_code) }}" class="wb-input">
                </div>
            </div>
            <div>
                <label class="wb-label">Address</label>
                <input name="address_line" type="text" value="{{ old('address_line', $user->profile?->address_line) }}" class="wb-input">
            </div>
            <div>
                <label class="wb-label">Profile Photo (JPG/PNG/WEBP, max 2MB)</label>
                <input name="avatar" type="file" accept="image/*" class="wb-input">
            </div>
            <button type="submit" class="wb-btn-primary">Save Settings</button>
        </form>
    </div>

    <div class="wb-card p-6 h-fit">
        <h2 class="text-base font-bold text-slate-900">Change Password</h2>
        <form method="POST" action="{{ route('account.password.update') }}" class="mt-4 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="wb-label">Current Password</label>
                <input name="current_password" type="password" required class="wb-input">
            </div>
            <div>
                <label class="wb-label">New Password</label>
                <input name="password" type="password" required class="wb-input">
            </div>
            <div>
                <label class="wb-label">Confirm New Password</label>
                <input name="password_confirmation" type="password" required class="wb-input">
            </div>
            <button type="submit" class="wb-btn-secondary">Update Password</button>
        </form>
    </div>
</div>
@endsection
