@extends('layouts.app')

@section('title', 'Sign In — WorkBridge')

@section('content')
<div class="mx-auto max-w-md px-4 py-12 sm:py-16">
    <div class="wb-card p-6 sm:p-8">
        <h1 class="text-2xl font-bold text-slate-900">Welcome back</h1>
        <p class="mt-1 text-sm text-slate-600">Sign in to access your WorkBridge portal.</p>

        <form method="POST" action="{{ route('login.submit') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="email" class="wb-label">Email Address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="wb-input">
            </div>
            <div>
                <div class="flex items-center justify-between">
                    <label for="password" class="wb-label">Password</label>
                    <a href="{{ route('password.request') }}" class="text-xs font-medium text-indigo-600 hover:underline">Forgot password?</a>
                </div>
                <input id="password" name="password" type="password" required class="wb-input">
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600">
                Keep me signed in
            </label>
            <button type="submit" class="wb-btn-primary w-full">Sign In</button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            New to WorkBridge?
            <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:underline">Create an account</a>
        </p>
    </div>
</div>
@endsection
