@extends('layouts.app')
@section('title', 'How It Works — WorkBridge')
@section('content')
<div class="mx-auto max-w-5xl px-4 py-12 space-y-8">
    <h1 class="text-3xl font-bold text-slate-900">How WorkBridge Works</h1>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="wb-card p-6 space-y-3">
            <h2 class="text-lg font-bold text-indigo-700">A. Job Recruitment System</h2>
            <ol class="list-decimal pl-5 space-y-2 text-sm text-slate-700">
                <li>Employers register, submit company verification details, and publish vacancies.</li>
                <li>Job seekers build resumes with education, experience, skills, and private PDF CVs.</li>
                <li>Job seekers apply directly with duplicate-application protection.</li>
                <li>Employers shortlist candidates, schedule interviews, and issue employment offers.</li>
            </ol>
        </div>
        <div class="wb-card p-6 space-y-3">
            <h2 class="text-lg font-bold text-emerald-700">B. Skilled Service Marketplace</h2>
            <ol class="list-decimal pl-5 space-y-2 text-sm text-slate-700">
                <li>Workers register their trade category, rates, service areas, and weekly availability.</li>
                <li>Customers select a category, date, and half-day or full-day slot.</li>
                <li>Double-booking protection prevents overlapping worker assignments.</li>
                <li>Workers accept, complete jobs, earn payouts, and receive verified customer ratings.</li>
            </ol>
        </div>
    </div>
</div>
@endsection
