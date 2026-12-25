@extends('layouts.app')

@section('title', $job->title . ' — WorkBridge')

@section('content')
<div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 py-10">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 wb-card p-6 sm:p-8 space-y-6">
            <div>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="rounded bg-indigo-50 px-2.5 py-1 font-semibold text-indigo-700">{{ $job->category_name }}</span>
                    <span class="rounded bg-slate-100 px-2.5 py-1 font-semibold text-slate-700">{{ ucwords(str_replace('_', ' ', $job->employment_type)) }}</span>
                    <span class="rounded bg-emerald-50 px-2.5 py-1 font-semibold text-emerald-700">{{ ucfirst($job->work_mode) }}</span>
                </div>
                <h1 class="mt-3 text-2xl sm:text-3xl font-bold text-slate-900">{{ $job->title }}</h1>
                <p class="mt-1 text-base font-medium text-slate-700">{{ $job->company_name_snapshot }} &bull; {{ $job->location_city }}{{ $job->location_state ? ', ' . $job->location_state : '' }}</p>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 rounded-xl bg-slate-50 p-4 text-xs">
                <div><span class="text-slate-500 block">Experience</span><strong class="text-slate-900">{{ $job->experience_min_years }}{{ $job->experience_max_years ? ' - ' . $job->experience_max_years : '+' }} yrs</strong></div>
                <div><span class="text-slate-500 block">Vacancies</span><strong class="text-slate-900">{{ $job->vacancies_count }}</strong></div>
                <div><span class="text-slate-500 block">Salary</span><strong class="text-slate-900">{{ $job->salary_min ? $job->salary_currency . ' ' . number_format($job->salary_min, 0) : 'Negotiable' }}</strong></div>
                <div><span class="text-slate-500 block">Deadline</span><strong class="text-slate-900">{{ $job->application_deadline?->format('d M Y') ?? 'Open' }}</strong></div>
            </div>

            <div>
                <h2 class="text-base font-bold text-slate-900">Job Description</h2>
                <div class="mt-2 text-sm text-slate-700 whitespace-pre-line leading-relaxed">{{ $job->description }}</div>
            </div>

            @if($job->required_qualifications)
                <div>
                    <h2 class="text-base font-bold text-slate-900">Required Qualifications</h2>
                    <div class="mt-2 text-sm text-slate-700 whitespace-pre-line">{{ $job->required_qualifications }}</div>
                </div>
            @endif

            @if($job->skills->isNotEmpty())
                <div>
                    <h2 class="text-base font-bold text-slate-900">Required Skills</h2>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach($job->skills as $skill)
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">{{ $skill->name }}</span>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="wb-card p-6 h-fit space-y-4">
            <h2 class="text-lg font-bold text-slate-900">Apply for this Vacancy</h2>

            @auth
                @if(auth()->user()->hasRole(\App\Models\Role::JOB_SEEKER))
                    @if($hasApplied)
                        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                            You have already applied for this position. Track updates in your <a href="{{ route('job-seeker.applications.index') }}" class="font-semibold underline">Applications portal</a>.
                        </div>
                    @else
                        @php $isSaved = auth()->user()->jobSeeker?->savedJobs()->where('job_id', $job->id)->exists(); @endphp
                        <form method="POST" action="{{ route('job-seeker.saved-jobs.toggle', $job) }}" class="mb-3">
                            @csrf
                            <button type="submit" class="wb-btn-secondary w-full text-xs">
                                {{ $isSaved ? 'Saved in Bookmarks (Remove)' : 'Save Job for Later' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('job-seeker.applications.store', $job) }}" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div>
                                <label class="wb-label">Cover Letter</label>
                                <textarea name="cover_letter" rows="4" class="wb-input" placeholder="Briefly explain why you are a strong fit..."></textarea>
                            </div>
                            <div>
                                <label class="wb-label">Attach CV/Resume (PDF, max 5MB)</label>
                                <input type="file" name="cv" accept="application/pdf" class="wb-input">
                                <p class="mt-1 text-[11px] text-slate-500">Leave blank to use your saved profile CV.</p>
                            </div>
                            <button type="submit" class="wb-btn-primary w-full">Submit Application</button>
                        </form>
                    @endif
                @else
                    <p class="text-sm text-slate-600">Only Job Seeker accounts can submit job applications.</p>
                @endif
            @else
                <p class="text-sm text-slate-600">Sign in or register as a Job Seeker to apply for this vacancy.</p>
                <a href="{{ route('login') }}" class="wb-btn-primary w-full">Sign In to Apply</a>
                <a href="{{ route('register', ['role' => 'job_seeker']) }}" class="wb-btn-secondary w-full">Register as Job Seeker</a>
            @endauth
        </div>
    </div>
</div>
@endsection
