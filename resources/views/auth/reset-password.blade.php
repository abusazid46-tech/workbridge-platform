@extends('layouts.app')

@section('title', 'Set New Password — WorkBridge')

@section('content')
<div class="mx-auto max-w-md px-4 py-14">
    <div class="wb-card p-6 sm:p-8">
        <h1 class="text-xl font-bold text-slate-900">Set a new password</h1>
        <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div>
                <label for="email" class="wb-label">Email Address</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required class="wb-input">
            </div>
            <div>
                <label for="password" class="wb-label">New Password</label>
                <input id="password" name="password" type="password" required class="wb-input">
            </div>
            <div>
                <label for="password_confirmation" class="wb-label">Confirm New Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required class="wb-input">
            </div>
            <button type="submit" class="wb-btn-primary w-full">Reset Password</button>
        </form>
    </div>
</div>
@endsection
