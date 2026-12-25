@extends('layouts.app')

@section('title', 'Forgot Password — WorkBridge')

@section('content')
<div class="mx-auto max-w-md px-4 py-14">
    <div class="wb-card p-6 sm:p-8">
        <h1 class="text-xl font-bold text-slate-900">Reset your password</h1>
        <p class="mt-1 text-sm text-slate-600">Enter your registered email address to receive a password reset link.</p>
        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="email" class="wb-label">Email Address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required class="wb-input">
            </div>
            <button type="submit" class="wb-btn-primary w-full">Send Password Reset Link</button>
        </form>
    </div>
</div>
@endsection
