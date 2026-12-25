@extends('layouts.app')

@section('title', $worker->full_name . ' — WorkBridge')

@section('content')
<div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 py-10">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 wb-card p-6 sm:p-8 space-y-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-start gap-4">
                    <img
                        src="{{ $worker->photo_url }}"
                        alt="{{ $worker->full_name }}"
                        class="h-20 w-20 rounded-2xl object-cover border border-slate-200 shrink-0"
                        onerror="this.src='{{ asset(config('images.fallback_worker')) }}'"
                    >
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="rounded-lg bg-teal-50 px-2.5 py-1 text-xs font-bold text-teal-800">{{ $worker->serviceCategory?->name }}</span>
                            <x-status-badge :status="$worker->verification_status" />
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $worker->is_available ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                                {{ $worker->is_available ? 'Available' : 'Busy' }}
                            </span>
                        </div>
                        <h1 class="mt-2 text-2xl font-extrabold text-[#0B1F3A]">{{ $worker->full_name }}</h1>
                        <p class="text-sm text-slate-600">{{ $worker->primary_city }}{{ $worker->primary_state ? ', ' . $worker->primary_state : '' }} &bull; {{ $worker->experience_years }} yrs experience</p>
                    </div>
                </div>
                <div class="text-right">
                    @if($worker->total_reviews > 0)
                        <div class="text-lg font-bold text-amber-600">&#9733; {{ number_format($worker->average_rating, 1) }}</div>
                        <div class="text-xs text-slate-500">{{ $worker->total_reviews }} reviews &bull; {{ $worker->completed_bookings_count }} completed</div>
                    @else
                        <div class="text-xs font-semibold text-slate-500">{{ $worker->completed_bookings_count }} completed jobs</div>
                    @endif
                </div>
            </div>

            @if($worker->bio)
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Professional Introduction</h2>
                    <p class="mt-2 text-sm text-slate-700 leading-relaxed">{{ $worker->bio }}</p>
                </div>
            @endif

            @if($worker->qualifications || $worker->documents->isNotEmpty())
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Qualifications &amp; Verified Credentials</h2>
                    @if($worker->qualifications)
                        <p class="mt-2 text-sm text-slate-700">{{ $worker->qualifications }}</p>
                    @endif
                    @if($worker->documents->isNotEmpty())
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach($worker->documents as $doc)
                                <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800">
                                    Verified {{ ucfirst($doc->document_type) }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            @if($worker->skills->isNotEmpty())
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Skills</h2>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach($worker->skills as $skill)
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">{{ $skill->name }}</span>
                        @endforeach
                    </div>
                </div>
            @endif

            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Service Areas</h2>
                @if($worker->serviceAreas->isNotEmpty())
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach($worker->serviceAreas as $area)
                            <span class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs text-slate-700">
                                {{ $area->city }}{{ $area->area_name ? ' (' . $area->area_name . ')' : '' }}{{ $area->postal_code ? ' - ' . $area->postal_code : '' }} &bull; {{ $area->radius_km }} km
                            </span>
                        @endforeach
                    </div>
                @else
                    <p class="mt-1.5 text-xs text-slate-600">Primary Service City: <strong>{{ $worker->primary_city }}</strong></p>
                @endif
            </div>

            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Weekly Availability Calendar</h2>
                @if($worker->availabilities->isNotEmpty())
                    @php $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']; @endphp
                    <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                        @foreach($worker->availabilities as $slot)
                            <div class="flex items-center justify-between rounded-xl border border-slate-200 px-3 py-2 {{ $slot->is_active ? 'bg-white' : 'bg-slate-50 text-slate-400' }}">
                                <span class="font-semibold">{{ $dayNames[$slot->day_of_week] ?? 'Day' }}</span>
                                <span>
                                    @if($slot->is_active)
                                        {{ substr($slot->start_time, 0, 5) }} - {{ substr($slot->end_time, 0, 5) }}
                                        ({{ $slot->supports_half_day ? 'Half' : '' }}{{ $slot->supports_half_day && $slot->supports_full_day ? ' & ' : '' }}{{ $slot->supports_full_day ? 'Full' : '' }})
                                    @else
                                        Off Day
                                    @endif
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="mt-1.5 text-xs text-slate-600">Standard working hours available on request (subject to booking slot verification).</p>
                @endif
            </div>

            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Customer Reviews</h2>
                <div class="mt-3 space-y-3">
                    @forelse($worker->reviews as $review)
                        <div class="rounded-xl border border-slate-200 p-4">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-amber-600">{{ str_repeat('★', $review->rating) }}</span>
                                <span class="text-slate-400">{{ $review->created_at->format('d M Y') }}</span>
                            </div>
                            <p class="mt-1.5 text-sm text-slate-700">{{ $review->comment }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No approved customer reviews yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="wb-card p-6 h-fit space-y-4">
            <h2 class="text-lg font-extrabold text-[#0B1F3A]">Transparent Rates</h2>
            <div class="rounded-xl bg-slate-50 p-4 space-y-2 text-sm">
                <div class="flex justify-between"><span>Half-Day Slot</span><strong>&#8377;{{ number_format($worker->half_day_rate, 2) }}</strong></div>
                <div class="flex justify-between"><span>Full-Day Slot</span><strong>&#8377;{{ number_format($worker->full_day_rate, 2) }}</strong></div>
            </div>
            @if($worker->is_available)
                @auth
                    @if(auth()->user()->hasRole(\App\Models\Role::CUSTOMER))
                        <a href="{{ route('customer.bookings.create', ['worker_id' => $worker->id]) }}" class="wb-btn-teal w-full">Book This Professional</a>
                    @else
                        <p class="text-xs text-slate-500">Sign in with a Customer account to book this professional.</p>
                    @endif
                @else
                    <a href="{{ route('register', ['role' => 'customer']) }}" class="wb-btn-teal w-full">Register as Customer to Book</a>
                @endauth
            @else
                <x-alert type="warning">This professional is currently marked unavailable.</x-alert>
            @endif
        </div>
    </div>
</div>
@endsection
