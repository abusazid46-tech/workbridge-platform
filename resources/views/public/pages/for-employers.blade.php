@extends('layouts.app')
@section('title', 'For Employers — WorkBridge')
@section('content')
<div class="mx-auto max-w-4xl px-4 py-12 space-y-6">
    <h1 class="text-3xl font-bold text-slate-900">For Employers &amp; Recruiters</h1>
    <div class="wb-card p-6 sm:p-8 space-y-4 text-sm text-slate-700">
        <p>Publish verified job openings, review structured candidate profiles, download resumes securely, schedule interviews, and issue offers from one unified employer dashboard.</p>
        <a href="{{ route('register', ['role' => 'employer']) }}" class="wb-btn-primary">Register Your Company</a>
    </div>
</div>
@endsection
