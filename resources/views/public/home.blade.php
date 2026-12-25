@extends('layouts.app')

@section('title', 'WorkBridge — Find Meaningful Careers. Hire Skilled Professionals.')

@section('content')
{{-- Hero Section --}}
<section class="relative overflow-hidden bg-white border-b border-slate-200/80">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12 lg:py-20">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
            <div class="lg:col-span-7 space-y-6">
                <span class="inline-flex items-center gap-2 rounded-full bg-teal-50 px-3.5 py-1.5 text-xs font-bold text-teal-800 ring-1 ring-teal-600/20">
                    <span class="h-2 w-2 rounded-full bg-teal-600"></span>
                    Unified Self Employment &amp; Job Recruitment Platform
                </span>

                <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-[#0B1F3A] leading-[1.12]">
                    Find Meaningful Careers. Hire Skilled Professionals.
                </h1>

                <p class="max-w-2xl text-base sm:text-lg text-slate-600 leading-relaxed">
                    Discover career opportunities, connect with verified employers, and book trusted professionals for your everyday service needs.
                </p>

                {{-- Two Distinct Search Experiences --}}
                <div class="wb-card p-3 sm:p-4 bg-slate-50/70">
                    <div class="flex flex-wrap gap-2 mb-3">
                        <button type="button" data-hero-tab="jobs" class="rounded-xl bg-[#0B1F3A] px-4 py-2 text-xs sm:text-sm font-semibold text-white transition">
                            A. Job Search
                        </button>
                        <button type="button" data-hero-tab="services" class="rounded-xl bg-slate-100 px-4 py-2 text-xs sm:text-sm font-semibold text-slate-700 transition hover:bg-slate-200">
                            B. Service Booking
                        </button>
                    </div>

                    <form data-hero-panel="jobs" method="GET" action="{{ route('jobs.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                        <div class="sm:col-span-4">
                            <input type="text" name="q" placeholder="Keyword / job title" class="wb-input">
                        </div>
                        <div class="sm:col-span-3">
                            <select name="category" class="wb-input">
                                <option value="">Job Category</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <input type="text" name="location" placeholder="Location" class="wb-input">
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="wb-btn-teal w-full">Search Jobs</button>
                        </div>
                    </form>

                    <form data-hero-panel="services" method="GET" action="{{ route('workers.index') }}" class="hidden grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                        <div class="sm:col-span-5">
                            <select name="category_id" class="wb-input">
                                <option value="">Service Category</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-4">
                            <input type="text" name="city" placeholder="City / PIN code" class="wb-input">
                        </div>
                        <div class="sm:col-span-3">
                            <button type="submit" class="wb-btn-teal w-full">Find Professionals</button>
                        </div>
                    </form>
                </div>

                {{-- Database-driven Trust Statistics --}}
                @php
                    $hasAnyStats = ($stats['active_jobs'] + $stats['verified_employers'] + $stats['verified_workers'] + $stats['completed_bookings']) > 0;
                @endphp
                @if($hasAnyStats)
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
                        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                            <div class="text-xl font-extrabold text-[#0B1F3A]">{{ number_format($stats['active_jobs']) }}</div>
                            <div class="text-xs font-medium text-slate-500">Active Jobs</div>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                            <div class="text-xl font-extrabold text-[#0B1F3A]">{{ number_format($stats['verified_employers']) }}</div>
                            <div class="text-xs font-medium text-slate-500">Verified Employers</div>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                            <div class="text-xl font-extrabold text-teal-700">{{ number_format($stats['verified_workers']) }}</div>
                            <div class="text-xs font-medium text-slate-500">Verified Professionals</div>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                            <div class="text-xl font-extrabold text-emerald-700">{{ number_format($stats['completed_bookings']) }}</div>
                            <div class="text-xs font-medium text-slate-500">Completed Bookings</div>
                        </div>
                    </div>
                @else
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600">
                        Platform metrics update directly from MySQL records as verified employers publish openings and professionals complete bookings.
                    </div>
                @endif
            </div>

            <div class="lg:col-span-5">
                <div class="relative rounded-3xl overflow-hidden shadow-2xl border border-slate-200 bg-slate-100 aspect-[4/3]">
                    <img
                        src="{{ asset(config('images.hero')) }}"
                        alt="Skilled professionals including electrician, plumber, AC technician, and hiring specialist on WorkBridge"
                        class="h-full w-full object-cover"
                        onerror="this.src='{{ asset(config('images.fallback_category')) }}'"
                    >
                    <div class="absolute inset-x-4 bottom-4 rounded-2xl bg-[#0B1F3A]/90 backdrop-blur-md p-4 text-white flex items-center justify-between gap-3">
                        <div>
                            <div class="text-xs font-semibold text-teal-300 uppercase tracking-wider">Verified Marketplace</div>
                            <div class="text-sm font-bold mt-0.5">Background-Checked Trades &amp; Employers</div>
                        </div>
                        <a href="{{ auth()->check() && auth()->user()->hasRole('customer') ? route('customer.bookings.create') : route('categories.index') }}" class="rounded-xl bg-teal-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-teal-500 shrink-0">Book Service</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Popular Service Categories (All 12 preserved categories with distinct photos & half/full-day pricing) --}}
<section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-14">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-teal-700">On-Demand Skilled Services</span>
            <h2 class="mt-1 text-2xl sm:text-3xl font-extrabold text-[#0B1F3A]">Popular Service Categories</h2>
            <p class="mt-1 text-sm text-slate-600">Transparent half-day and full-day pricing across all 12 skilled service trades.</p>
        </div>
        <a href="{{ route('categories.index') }}" class="wb-btn-secondary shrink-0">View All Categories &rarr;</a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        @foreach($categories as $category)
            <div class="wb-card-hover overflow-hidden flex flex-col">
                <div class="aspect-[16/10] w-full overflow-hidden bg-slate-100">
                    <img
                        src="{{ $category->image_url }}"
                        alt="{{ $category->name }} professional service"
                        loading="lazy"
                        class="h-full w-full object-cover transition duration-300 hover:scale-105"
                        onerror="this.src='{{ asset(config('images.fallback_category')) }}'"
                    >
                </div>
                <div class="p-4 flex-1 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-extrabold text-[#0B1F3A]">{{ $category->name }}</h3>
                            <span class="rounded-full bg-teal-50 px-2 py-0.5 text-[11px] font-bold text-teal-800">{{ $category->workers_count }} pros</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-600 line-clamp-2">{{ $category->description }}</p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-100 space-y-2.5">
                        <div class="flex items-center justify-between text-xs text-slate-700">
                            <span>Half-day: <strong class="text-[#0B1F3A]">&#8377;{{ number_format($category->base_half_day_rate, 0) }}</strong></span>
                            <span>Full-day: <strong class="text-[#0B1F3A]">&#8377;{{ number_format($category->base_full_day_rate, 0) }}</strong></span>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <a href="{{ route('workers.index', ['category_id' => $category->id]) }}" class="wb-btn-secondary py-2 px-2 text-xs text-center">View Pros</a>
                            <a href="{{ auth()->check() && auth()->user()->hasRole('customer') ? route('customer.bookings.create', ['category_id' => $category->id]) : route('register', ['role' => 'customer']) }}" class="wb-btn-teal py-2 px-2 text-xs text-center">Book Service</a>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</section>

{{-- Latest Job Opportunities --}}
<section class="bg-white border-y border-slate-200/80 py-14">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-teal-700">Career Opportunities</span>
                <h2 class="mt-1 text-2xl sm:text-3xl font-extrabold text-[#0B1F3A]">Latest Job Opportunities</h2>
                <p class="mt-1 text-sm text-slate-600">Active roles posted by verified employers across industries.</p>
            </div>
            <a href="{{ route('jobs.index') }}" class="wb-btn-secondary shrink-0">Explore All Jobs &rarr;</a>
        </div>

        @php $displayJobs = $latestJobs->isNotEmpty() ? $latestJobs : $featuredJobs; @endphp
        @if($displayJobs->isEmpty())
            <x-empty-state
                title="No active job opportunities published yet"
                description="Employers can register and publish full-time, part-time, or contract positions directly to our job board."
                actionLabel="Employer Registration"
                :actionUrl="route('register', ['role' => 'employer'])"
            />
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($displayJobs as $job)
                    <div class="wb-card-hover p-5 flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if($job->employer?->logo_path)
                                        <img src="{{ asset('storage/' . $job->employer->logo_path) }}" alt="{{ $job->company_name_snapshot }}" class="h-11 w-11 rounded-xl object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#0B1F3A] text-white font-bold text-sm shrink-0">
                                            {{ strtoupper(substr($job->company_name_snapshot, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <h3 class="font-bold text-slate-900 truncate">
                                            <a href="{{ route('jobs.show', $job->slug) }}" class="hover:text-teal-700">{{ $job->title }}</a>
                                        </h3>
                                        <p class="text-xs font-medium text-slate-600 truncate">{{ $job->company_name_snapshot }}</p>
                                    </div>
                                </div>
                                <span class="rounded-lg bg-teal-50 px-2.5 py-1 text-[11px] font-semibold text-teal-800 shrink-0">{{ ucfirst($job->work_mode) }}</span>
                            </div>

                            <div class="mt-4 flex flex-wrap gap-2 text-xs text-slate-600">
                                <span class="rounded-lg bg-slate-100 px-2.5 py-1">{{ $job->location_city }}</span>
                                <span class="rounded-lg bg-slate-100 px-2.5 py-1">{{ ucwords(str_replace('_', ' ', $job->employment_type)) }}</span>
                                <span class="rounded-lg bg-slate-100 px-2.5 py-1">{{ $job->experience_min_years }}+ yrs exp</span>
                            </div>
                        </div>

                        <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between gap-2">
                            <div class="text-xs">
                                <div class="font-bold text-[#0B1F3A]">
                                    @if($job->salary_min || $job->salary_max)
                                        {{ $job->salary_currency }} {{ number_format($job->salary_min ?? 0, 0) }} - {{ number_format($job->salary_max ?? $job->salary_min ?? 0, 0) }} / {{ $job->salary_period }}
                                    @else
                                        Salary Negotiable
                                    @endif
                                </div>
                                <div class="text-slate-400">Posted {{ ($job->published_at ?? $job->created_at)->diffForHumans() }}</div>
                            </div>
                            <a href="{{ route('jobs.show', $job->slug) }}" class="wb-btn-primary py-2 px-3.5 text-xs">Apply Now</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- Featured Verified Professionals --}}
<section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-14">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-teal-700">Trusted Experts</span>
            <h2 class="mt-1 text-2xl sm:text-3xl font-extrabold text-[#0B1F3A]">Featured Verified Professionals</h2>
            <p class="mt-1 text-sm text-slate-600">Only verified and active professionals appear in our public marketplace.</p>
        </div>
        <a href="{{ route('workers.index') }}" class="wb-btn-secondary shrink-0">Browse All Professionals &rarr;</a>
    </div>

    @if($featuredWorkers->isEmpty())
        <x-empty-state
            title="Verified professionals are onboarding"
            description="Once technicians complete identity &amp; qualification verification by WorkBridge administrators, they appear here."
            actionLabel="Worker Registration"
            :actionUrl="route('register', ['role' => 'worker'])"
        />
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($featuredWorkers as $worker)
                <div class="wb-card-hover p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-start gap-4">
                            <img
                                src="{{ $worker->photo_url }}"
                                alt="{{ $worker->full_name }}"
                                loading="lazy"
                                class="h-16 w-16 rounded-2xl object-cover border border-slate-200 shrink-0"
                                onerror="this.src='{{ asset(config('images.fallback_worker')) }}'"
                            >
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h3 class="font-bold text-slate-900 truncate">{{ $worker->full_name }}</h3>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-600/20">Verified</span>
                                </div>
                                <p class="text-xs font-semibold text-teal-700 mt-0.5">{{ $worker->serviceCategory?->name }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $worker->primary_city }} &bull; {{ $worker->experience_years }} yrs exp</p>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center justify-between text-xs rounded-xl bg-slate-50 px-3.5 py-2.5">
                            <div>
                                @if($worker->total_reviews > 0)
                                    <span class="font-bold text-amber-600">&#9733; {{ number_format($worker->average_rating, 1) }}</span>
                                    <span class="text-slate-500">({{ $worker->total_reviews }} reviews)</span>
                                @else
                                    <span class="font-medium text-slate-600">Verified Specialist</span>
                                @endif
                            </div>
                            <span class="font-semibold text-emerald-700">{{ $worker->is_available ? 'Available' : 'Busy' }}</span>
                        </div>
                    </div>

                    <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between gap-2">
                        <div class="text-xs">
                            <span class="text-slate-500 block">Half-day / Full-day</span>
                            <strong class="text-sm text-[#0B1F3A]">&#8377;{{ number_format($worker->half_day_rate, 0) }} / &#8377;{{ number_format($worker->full_day_rate, 0) }}</strong>
                        </div>
                        <div class="flex gap-2">
                            <a href="{{ route('workers.show', $worker) }}" class="wb-btn-secondary py-2 px-3 text-xs">View Profile</a>
                            <a href="{{ auth()->check() && auth()->user()->hasRole('customer') ? route('customer.bookings.create', ['worker_id' => $worker->id]) : route('register', ['role' => 'customer']) }}" class="wb-btn-teal py-2 px-3 text-xs">Book Now</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>

{{-- Why Choose WorkBridge --}}
<section class="bg-[#0B1F3A] text-white py-14">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl mb-10">
            <span class="text-xs font-bold uppercase tracking-wider text-teal-400">Platform Standards</span>
            <h2 class="mt-1 text-2xl sm:text-3xl font-extrabold">Why Choose WorkBridge</h2>
            <p class="mt-2 text-sm text-slate-300">Built for accountability across career hiring and doorstep service bookings.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach([
                ['Verified Documents & Profiles', 'Employers and skilled workers undergo administrative verification with private document storage before publishing or accepting jobs.'],
                ['Conflict-Free Slot Engine', 'Server-side transaction locks prevent overlapping half-day or full-day assignments on the same professional and date.'],
                ['Transparent Pricing', 'Standardized half-day and full-day category rates with server-calculated service charges, booking fees, and verifiable receipts.'],
                ['Four Unified Portals', 'Dedicated dashboards for Job Seekers, Employers, Workers, and Customers under one secure account infrastructure.'],
            ] as [$title, $desc])
                <div class="rounded-2xl bg-slate-900/60 border border-slate-700/60 p-6">
                    <div class="h-9 w-9 rounded-xl bg-teal-600/20 text-teal-300 flex items-center justify-center font-bold mb-4">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <h3 class="font-bold text-base">{{ $title }}</h3>
                    <p class="mt-2 text-xs text-slate-300 leading-relaxed">{{ $desc }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- How Job Recruitment & Service Booking Work --}}
<section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-14">
    <div class="text-center max-w-2xl mx-auto mb-10">
        <span class="text-xs font-bold uppercase tracking-wider text-teal-700">Simple &amp; Transparent</span>
        <h2 class="mt-1 text-2xl sm:text-3xl font-extrabold text-[#0B1F3A]">How WorkBridge Works</h2>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="wb-card p-6 sm:p-8 border-t-4 border-t-[#0B1F3A]">
            <h3 class="text-lg font-extrabold text-[#0B1F3A]">How Job Recruitment Works</h3>
            <p class="mt-1 text-xs text-slate-500">From profile creation to verified employment offer</p>
            <div class="mt-6 grid grid-cols-2 sm:grid-cols-3 gap-4">
                @foreach(['Register', 'Create Profile', 'Find Jobs', 'Apply', 'Interview', 'Get Hired'] as $idx => $step)
                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-[#0B1F3A] text-white text-xs font-bold">{{ $idx + 1 }}</span>
                        <div class="mt-2 text-sm font-bold text-slate-900">{{ $step }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="wb-card p-6 sm:p-8 border-t-4 border-t-teal-600">
            <h3 class="text-lg font-extrabold text-[#0B1F3A]">How Service Booking Works</h3>
            <p class="mt-1 text-xs text-slate-500">Conflict-free half-day and full-day professional booking</p>
            <div class="mt-6 grid grid-cols-2 sm:grid-cols-3 gap-4">
                @foreach(['Choose Service', 'Select Professional', 'Choose Date & Slot', 'Confirm Booking', 'Professional Accepts', 'Service Completed'] as $idx => $step)
                    <div class="rounded-xl bg-teal-50/50 border border-teal-200/70 p-3.5">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-teal-600 text-white text-xs font-bold">{{ $idx + 1 }}</span>
                        <div class="mt-2 text-sm font-bold text-slate-900">{{ $step }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- Four Role Registration & Booking CTAs --}}
<section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pb-14">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        @php
            $entries = [
                [
                    'title' => 'Job Seeker Registration',
                    'desc' => 'Upload your PDF CV, highlight skills, and track interviews.',
                    'img' => asset(config('images.entries.job_seeker')),
                    'cta' => 'Register as Job Seeker',
                    'url' => route('register', ['role' => 'job_seeker']),
                ],
                [
                    'title' => 'Employer Registration',
                    'desc' => 'Publish verified vacancies, shortlist candidates, and hire faster.',
                    'img' => asset(config('images.entries.employer')),
                    'cta' => 'Register as Employer',
                    'url' => route('register', ['role' => 'employer']),
                ],
                [
                    'title' => 'Worker Registration',
                    'desc' => 'Set your half-day/full-day rates, availability, and grow earnings.',
                    'img' => asset(config('images.entries.worker')),
                    'cta' => 'Register as Worker',
                    'url' => route('register', ['role' => 'worker']),
                ],
                [
                    'title' => 'Customer Service Booking',
                    'desc' => 'Book verified electricians, plumbers, technicians, and more.',
                    'img' => asset(config('images.entries.customer')),
                    'cta' => 'Book a Service',
                    'url' => auth()->check() && auth()->user()->hasRole('customer') ? route('customer.bookings.create') : route('register', ['role' => 'customer']),
                ],
            ];
        @endphp
        @foreach($entries as $entry)
            <div class="wb-card-hover overflow-hidden flex flex-col">
                <div class="aspect-[16/10] bg-slate-100 overflow-hidden">
                    <img src="{{ $entry['img'] }}" alt="{{ $entry['title'] }}" loading="lazy" class="h-full w-full object-cover" onerror="this.src='{{ asset(config('images.fallback_category')) }}'">
                </div>
                <div class="p-5 flex-1 flex flex-col justify-between">
                    <div>
                        <h3 class="font-extrabold text-[#0B1F3A]">{{ $entry['title'] }}</h3>
                        <p class="mt-1.5 text-xs text-slate-600 leading-relaxed">{{ $entry['desc'] }}</p>
                    </div>
                    <a href="{{ $entry['url'] }}" class="wb-btn-primary mt-4 w-full py-2 text-xs">{{ $entry['cta'] }}</a>
                </div>
            </div>
        @endforeach
    </div>
</section>

{{-- Genuine Testimonials (Database-driven only) --}}
@if($testimonials->isNotEmpty())
    <section class="bg-white border-t border-slate-200/80 py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-xl mx-auto mb-8">
                <span class="text-xs font-bold uppercase tracking-wider text-teal-700">Verified Reviews</span>
                <h2 class="mt-1 text-2xl font-extrabold text-[#0B1F3A]">Genuine Customer Testimonials</h2>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                @foreach($testimonials as $review)
                    <div class="wb-card p-6 space-y-3">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-amber-600">{{ str_repeat('★', $review->rating) }}</span>
                            <span class="text-slate-400">{{ $review->created_at->format('d M Y') }}</span>
                        </div>
                        <p class="text-sm text-slate-700 leading-relaxed">"{{ $review->comment }}"</p>
                        <div class="pt-2 border-t border-slate-100 text-xs text-slate-500">
                            <strong class="text-slate-900">{{ $review->customer?->user?->name ?? 'Verified Customer' }}</strong>
                            &bull; {{ $review->worker?->serviceCategory?->name }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
@endsection
