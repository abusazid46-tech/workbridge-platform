@extends('layouts.app')
@section('title', 'For Job Seekers — WorkBridge')
@section('content')
<div class="mx-auto max-w-4xl px-4 py-12 space-y-6">
    <h1 class="text-3xl font-bold text-slate-900">For Job Seekers</h1>
    <div class="wb-card p-6 sm:p-8 space-y-4 text-sm text-slate-700">
        <p>Create your career profile, upload your PDF CV to private encrypted storage, filter vacancies by location, salary, and work mode, and track every stage from application to interview and offer.</p>
        <a href="{{ route('register', ['role' => 'job_seeker']) }}" class="wb-btn-primary">Create Job Seeker Profile</a>
    </div>
</div>
@endsection
