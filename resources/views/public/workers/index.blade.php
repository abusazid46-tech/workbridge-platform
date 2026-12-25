@extends('layouts.app')

@section('title', 'Find Verified Professionals — WorkBridge')

@section('content')
<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0B1F3A]">Find Verified Professionals</h1>
    <p class="mt-1 text-sm text-slate-600">Search certified electricians, plumbers, technicians, and tradespeople by skill, category, location, experience, and availability.</p>

    <form method="GET" action="{{ route('workers.index') }}" class="wb-card mt-6 p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Name, skill, qualification" class="wb-input">
        <select name="category_id" class="wb-input">
            <option value="">All Service Categories</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
            @endforeach
        </select>
        <input type="text" name="city" value="{{ request('city') }}" placeholder="City or PIN code" class="wb-input">
        <input type="number" name="min_experience" min="0" value="{{ request('min_experience') }}" placeholder="Min exp (yrs)" class="wb-input">
        @if($hasApprovedReviews)
            <select name="min_rating" class="wb-input">
                <option value="">Any Rating</option>
                <option value="4" {{ request('min_rating') == '4' ? 'selected' : '' }}>4+ Stars</option>
                <option value="3" {{ request('min_rating') == '3' ? 'selected' : '' }}>3+ Stars</option>
            </select>
        @else
            <select name="sort" class="wb-input">
                <option value="">Sort: Recommended</option>
                <option value="experience" {{ request('sort') === 'experience' ? 'selected' : '' }}>Most Experienced</option>
                <option value="rate_asc" {{ request('sort') === 'rate_asc' ? 'selected' : '' }}>Lowest Rate</option>
                <option value="rate_desc" {{ request('sort') === 'rate_desc' ? 'selected' : '' }}>Highest Rate</option>
            </select>
        @endif
        <div class="flex items-center gap-2">
            <label class="flex items-center gap-1.5 text-xs font-medium text-slate-700 shrink-0">
                <input type="checkbox" name="available_only" value="1" {{ request('available_only') ? 'checked' : '' }}> Available
            </label>
            <button type="submit" class="wb-btn-teal w-full">Filter</button>
        </div>
    </form>

    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($workers as $worker)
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
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="text-base font-extrabold text-[#0B1F3A] truncate">{{ $worker->full_name }}</h2>
                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Verified</span>
                            </div>
                            <p class="text-xs font-semibold text-teal-700">{{ $worker->serviceCategory?->name }}</p>
                            <p class="text-xs text-slate-500">{{ $worker->primary_city }} &bull; {{ $worker->experience_years }} yrs exp</p>
                        </div>
                    </div>

                    <div class="mt-3 flex items-center justify-between text-xs rounded-xl bg-slate-50 px-3 py-2">
                        <span>
                            @if($worker->total_reviews > 0)
                                <strong class="text-amber-600">&#9733; {{ number_format($worker->average_rating, 1) }}</strong> ({{ $worker->total_reviews }})
                            @else
                                <span class="text-slate-500">No reviews yet</span>
                            @endif
                        </span>
                        <span class="font-semibold {{ $worker->is_available ? 'text-emerald-700' : 'text-amber-700' }}">
                            {{ $worker->is_available ? 'Available' : 'Currently Busy' }}
                        </span>
                    </div>

                    @if($worker->skills->isNotEmpty())
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @foreach($worker->skills->take(4) as $skill)
                                <span class="rounded-lg bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-700">{{ $skill->name }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between gap-2">
                    <div class="text-xs text-slate-700">
                        <div>Half-day: <strong>&#8377;{{ number_format($worker->half_day_rate, 0) }}</strong></div>
                        <div>Full-day: <strong>&#8377;{{ number_format($worker->full_day_rate, 0) }}</strong></div>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('workers.show', $worker) }}" class="wb-btn-secondary py-2 px-3 text-xs">View Profile</a>
                        <a href="{{ auth()->check() && auth()->user()->hasRole('customer') ? route('customer.bookings.create', ['worker_id' => $worker->id]) : route('register', ['role' => 'customer']) }}" class="wb-btn-teal py-2 px-3 text-xs">Book Now</a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full">
                <x-empty-state
                    title="No verified professionals matched your filters"
                    description="Try adjusting filters or submit a service request for WorkBridge admin allocation."
                    actionLabel="Request Admin Allocation"
                    :actionUrl="auth()->check() && auth()->user()->hasRole('customer') ? route('customer.bookings.create') : route('register', ['role' => 'customer'])"
                />
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $workers->links() }}</div>
</div>
@endsection
