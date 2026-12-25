@extends('layouts.app')
@section('title', 'For Workers & Technicians — WorkBridge')
@section('content')
<div class="mx-auto max-w-4xl px-4 py-12 space-y-6">
    <h1 class="text-3xl font-bold text-slate-900">For Skilled Workers &amp; Technicians</h1>
    <div class="wb-card p-6 sm:p-8 space-y-4 text-sm text-slate-700">
        <p>Showcase your skills, upload trade certifications, configure your working days and service areas, set half-day and full-day rates, and accept verified customer bookings with transparent earnings tracking.</p>
        <a href="{{ route('register', ['role' => 'worker']) }}" class="wb-btn-primary">Register as a Worker</a>
    </div>
</div>
@endsection
