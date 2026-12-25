@extends('layouts.dashboard')

@section('page-title', 'Service Categories & Photography Management')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="wb-card p-6 h-fit">
        <h2 class="text-base font-extrabold text-[#0B1F3A] mb-4">Add Service Category</h2>
        <form method="POST" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <input name="name" placeholder="Category Name" required class="wb-input">
            <textarea name="description" rows="2" placeholder="Description" class="wb-input"></textarea>
            <div class="grid grid-cols-2 gap-2">
                <input name="base_half_day_rate" type="number" step="0.01" value="500" required class="wb-input" placeholder="Half-day rate">
                <input name="base_full_day_rate" type="number" step="0.01" value="950" required class="wb-input" placeholder="Full-day rate">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <input name="service_charge_percent" type="number" step="0.01" value="5" required class="wb-input" placeholder="Service %">
                <input name="booking_fee_amount" type="number" step="0.01" value="25" required class="wb-input" placeholder="Booking fee">
            </div>
            <div>
                <label class="wb-label">Category Photo (JPG/PNG/WebP, max 3MB)</label>
                <input name="image" type="file" accept="image/*" class="wb-input">
            </div>
            <button type="submit" class="wb-btn-teal w-full">Create Category</button>
        </form>
    </div>

    <div class="lg:col-span-2 space-y-4">
        @foreach($categories as $category)
            <div class="wb-card p-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <img src="{{ $category->image_url }}" alt="{{ $category->name }}" class="h-16 w-24 rounded-xl object-cover border border-slate-200 shrink-0" onerror="this.src='{{ asset(config('images.fallback_category')) }}'">
                        <div>
                            <div class="font-extrabold text-[#0B1F3A]">{{ $category->name }}</div>
                            <div class="text-xs text-slate-500">{{ $category->workers_count }} workers &bull; {{ $category->bookings_count }} bookings</div>
                            <div class="text-xs font-semibold text-teal-700 mt-0.5">Half-day: &#8377;{{ $category->base_half_day_rate }} / Full-day: &#8377;{{ $category->base_full_day_rate }}</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <x-status-badge :status="$category->is_active ? 'active' : 'paused'" />
                        <form method="POST" action="{{ route('admin.categories.toggle', $category) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="wb-btn-secondary text-xs py-1.5 px-3">{{ $category->is_active ? 'Deactivate' : 'Activate' }}</button>
                        </form>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.categories.update', $category) }}" enctype="multipart/form-data" class="mt-4 pt-4 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-6 gap-2 items-end">
                    @csrf @method('PUT')
                    <input type="hidden" name="is_active" value="{{ $category->is_active ? 1 : 0 }}">
                    <div class="sm:col-span-2"><label class="wb-label">Name</label><input name="name" value="{{ $category->name }}" required class="wb-input text-xs py-1.5"></div>
                    <div><label class="wb-label">Half-Day</label><input name="base_half_day_rate" type="number" step="0.01" value="{{ $category->base_half_day_rate }}" required class="wb-input text-xs py-1.5"></div>
                    <div><label class="wb-label">Full-Day</label><input name="base_full_day_rate" type="number" step="0.01" value="{{ $category->base_full_day_rate }}" required class="wb-input text-xs py-1.5"></div>
                    <input type="hidden" name="service_charge_percent" value="{{ $category->service_charge_percent }}">
                    <input type="hidden" name="booking_fee_amount" value="{{ $category->booking_fee_amount }}">
                    <div><label class="wb-label">Replace Image</label><input name="image" type="file" accept="image/*" class="wb-input text-xs py-1"></div>
                    <button type="submit" class="wb-btn-primary text-xs py-2">Save</button>
                </form>
            </div>
        @endforeach
        <div>{{ $categories->links() }}</div>
    </div>
</div>
@endsection
