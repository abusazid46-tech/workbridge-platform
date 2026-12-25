@extends('layouts.app')

@section('title', 'Service Categories — WorkBridge')

@section('content')
<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12">
    <div class="max-w-2xl">
        <span class="text-xs font-bold uppercase tracking-wider text-teal-700">Skilled Services</span>
        <h1 class="mt-1 text-3xl font-extrabold text-[#0B1F3A]">All Service Categories</h1>
        <p class="mt-1.5 text-sm text-slate-600">Select a service category to explore verified professionals or start a booking with half-day or full-day pricing.</p>
    </div>

    <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($categories as $category)
            <div class="wb-card-hover overflow-hidden flex flex-col">
                <div class="aspect-[16/10] bg-slate-100 overflow-hidden">
                    <img
                        src="{{ $category->image_url }}"
                        alt="{{ $category->name }}"
                        loading="lazy"
                        class="h-full w-full object-cover"
                        onerror="this.src='{{ asset(config('images.fallback_category')) }}'"
                    >
                </div>
                <div class="p-6 flex-1 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-lg font-extrabold text-[#0B1F3A]">{{ $category->name }}</h2>
                            <span class="rounded-full bg-teal-50 px-2.5 py-0.5 text-xs font-bold text-teal-800">{{ $category->workers_count }} verified</span>
                        </div>
                        <p class="mt-2 text-sm text-slate-600">{{ $category->description }}</p>
                    </div>
                    <div class="mt-5 pt-4 border-t border-slate-100 space-y-3">
                        <div class="flex items-center justify-between text-xs text-slate-700">
                            <span>Half-day: <strong class="text-[#0B1F3A]">&#8377;{{ number_format($category->base_half_day_rate, 0) }}</strong></span>
                            <span>Full-day: <strong class="text-[#0B1F3A]">&#8377;{{ number_format($category->base_full_day_rate, 0) }}</strong></span>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <a href="{{ route('workers.index', ['category_id' => $category->id]) }}" class="wb-btn-secondary py-2 text-xs text-center">View Professionals</a>
                            <a href="{{ auth()->check() && auth()->user()->hasRole('customer') ? route('customer.bookings.create', ['category_id' => $category->id]) : route('register', ['role' => 'customer']) }}" class="wb-btn-teal py-2 text-xs text-center">Book Service</a>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
