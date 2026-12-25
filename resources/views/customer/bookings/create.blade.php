@extends('layouts.dashboard')

@section('page-title', 'Book a Skilled Service')

@section('content')
<div class="max-w-5xl space-y-6">
    {{-- Stepper Bar --}}
    <div class="wb-card p-4">
        <div class="grid grid-cols-5 gap-2 text-center text-xs font-semibold">
            @foreach(['1. Select Service', '2. Describe Need', '3. Find Pros', '4. Select Pro', '5. Summary'] as $idx => $label)
                <button type="button" data-step-indicator="{{ $idx + 1 }}" class="rounded-xl px-2 py-2.5 transition {{ $idx === 0 ? 'bg-[#0B1F3A] text-white' : 'bg-slate-100 text-slate-600' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    <form method="POST" action="{{ route('customer.bookings.store') }}" enctype="multipart/form-data" id="booking-wizard-form">
        @csrf

        {{-- STEP 1: SELECT SERVICE --}}
        <div data-step-panel="1" class="wb-card p-6 sm:p-8 space-y-6">
            <div>
                <h2 class="text-xl font-extrabold text-[#0B1F3A]">Step 1: Select Service Category</h2>
                <p class="mt-1 text-sm text-slate-600">Choose the service you need to see verified professionals and rates.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($categories as $category)
                    <label class="cursor-pointer rounded-2xl border-2 overflow-hidden transition hover:border-teal-600 {{ old('service_category_id', $selectedCategoryId) == $category->id ? 'border-teal-600 ring-2 ring-teal-600/20' : 'border-slate-200' }}" data-category-card>
                        <input
                            type="radio"
                            name="service_category_id"
                            value="{{ $category->id }}"
                            data-cat-name="{{ $category->name }}"
                            data-cat-half="{{ $category->base_half_day_rate }}"
                            data-cat-full="{{ $category->base_full_day_rate }}"
                            data-cat-pct="{{ $category->service_charge_percent }}"
                            data-cat-fee="{{ $category->booking_fee_amount }}"
                            class="sr-only"
                            {{ old('service_category_id', $selectedCategoryId) == $category->id ? 'checked' : '' }}
                            required
                        >
                        <div class="aspect-[16/10] bg-slate-100 overflow-hidden">
                            <img src="{{ $category->image_url }}" alt="{{ $category->name }}" class="h-full w-full object-cover" onerror="this.src='{{ asset(config('images.fallback_category')) }}'">
                        </div>
                        <div class="p-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-[#0B1F3A]">{{ $category->name }}</span>
                                <span class="text-xs font-bold text-teal-700">&#8377;{{ number_format($category->base_half_day_rate, 0) }}+</span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500 line-clamp-2">{{ $category->description }}</p>
                            <div class="mt-2 text-[11px] font-semibold text-slate-600">
                                {{ $category->workers_count > 0 ? $category->workers_count . ' verified pros' : 'Admin allocation available' }}
                            </div>
                        </div>
                    </label>
                @endforeach
            </div>

            <div class="flex justify-end">
                <button type="button" data-step-next="2" class="wb-btn-teal">Continue to Requirement Details &rarr;</button>
            </div>
        </div>

        {{-- STEP 2: DESCRIBE REQUIREMENT --}}
        <div data-step-panel="2" class="hidden wb-card p-6 sm:p-8 space-y-5">
            <div>
                <h2 class="text-xl font-extrabold text-[#0B1F3A]">Step 2: Describe Requirement &amp; Schedule</h2>
                <p class="mt-1 text-sm text-slate-600">Provide schedule, service address, work details, and optional problem photos.</p>
            </div>

            @if($customer->addresses->isNotEmpty())
                <div>
                    <label class="wb-label">Use Saved Address</label>
                    <select id="saved-address-picker" class="wb-input">
                        <option value="">-- Select a saved address or enter manually below --</option>
                        @foreach($customer->addresses as $addr)
                            <option
                                value="{{ $addr->id }}"
                                data-address="{{ $addr->address_line }}"
                                data-city="{{ $addr->city }}"
                                data-postal="{{ $addr->postal_code }}"
                            >
                                {{ $addr->label }}: {{ $addr->address_line }}, {{ $addr->city }} {{ $addr->postal_code }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="wb-label">Service Title</label>
                    <input name="service_title" id="wizard-title" type="text" value="{{ old('service_title') }}" placeholder="e.g., Main MCB trip &amp; wiring check" class="wb-input">
                </div>
                <div>
                    <label class="wb-label">Booking Date</label>
                    <input name="booking_date" id="wizard-date" type="date" min="{{ now()->toDateString() }}" value="{{ old('booking_date', now()->addDay()->toDateString()) }}" required class="wb-input">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="wb-label">Duration / Time Slot</label>
                    <select name="slot_type" id="wizard-slot" required class="wb-input">
                        <option value="half_day_morning" {{ old('slot_type') === 'half_day_morning' ? 'selected' : '' }}>Half-Day (Morning: 9 AM - 1 PM)</option>
                        <option value="half_day_afternoon" {{ old('slot_type') === 'half_day_afternoon' ? 'selected' : '' }}>Half-Day (Afternoon: 1:30 PM - 5:30 PM)</option>
                        <option value="full_day" {{ old('slot_type') === 'full_day' ? 'selected' : '' }}>Full-Day (9 AM - 6 PM)</option>
                    </select>
                </div>
                <div>
                    <label class="wb-label">Preferred Start Time</label>
                    <input name="preferred_start_time" id="wizard-time" type="time" value="{{ old('preferred_start_time', '09:00') }}" class="wb-input">
                </div>
            </div>

            <div>
                <label class="wb-label">Complete Service Address</label>
                <input name="service_address" id="wizard-address" type="text" value="{{ old('service_address', $customer->default_address) }}" required class="wb-input" placeholder="House/Flat No., Street, Landmark">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="wb-label">City / Locality</label>
                    <input name="city" id="wizard-city" type="text" value="{{ old('city', $customer->city) }}" required class="wb-input">
                </div>
                <div>
                    <label class="wb-label">PIN / Postal Code</label>
                    <input name="postal_code" id="wizard-postal" type="text" value="{{ old('postal_code', $customer->postal_code) }}" class="wb-input">
                </div>
            </div>

            <div>
                <label class="wb-label">Problem Description</label>
                <textarea name="work_description" id="wizard-desc" rows="3" required class="wb-input" placeholder="Describe what needs to be repaired, installed, or serviced...">{{ old('work_description') }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="wb-label">Additional Instructions (Optional)</label>
                    <textarea name="additional_instructions" id="wizard-instructions" rows="2" class="wb-input" placeholder="Gate access code, parking notes, tools needed...">{{ old('additional_instructions') }}</textarea>
                </div>
                <div>
                    <label class="wb-label">Upload Problem Photos (Optional, up to 5 JPG/PNG/WebP)</label>
                    <input name="photos[]" type="file" multiple accept="image/jpeg,image/png,image/webp" class="wb-input">
                    <p class="mt-1 text-[11px] text-slate-500">Stored privately and visible only to you, the assigned professional, and admin.</p>
                </div>
            </div>

            <div class="flex justify-between">
                <button type="button" data-step-prev="1" class="wb-btn-secondary">&larr; Back</button>
                <button type="button" data-step-next="3" id="load-professionals-btn" class="wb-btn-teal">Find Matching Professionals &rarr;</button>
            </div>
        </div>

        {{-- STEP 3 & 4: FIND & SELECT PROFESSIONAL --}}
        <div data-step-panel="3" class="hidden wb-card p-6 sm:p-8 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-extrabold text-[#0B1F3A]">Steps 3 &amp; 4: Select Verified Professional</h2>
                    <p class="mt-1 text-sm text-slate-600">Only verified professionals available for your selected date and slot are listed.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <input type="text" id="filter-pro-skill" placeholder="Filter by skill" class="wb-input text-xs py-1.5 w-36">
                    <input type="number" id="filter-pro-exp" min="0" placeholder="Min exp (yrs)" class="wb-input text-xs py-1.5 w-28">
                    <button type="button" id="refresh-pros-btn" class="wb-btn-secondary text-xs py-1.5">Filter / Refresh</button>
                </div>
            </div>

            <label class="flex cursor-pointer items-center gap-3 rounded-2xl border-2 p-4 transition hover:border-teal-600 {{ !$selectedWorker ? 'border-teal-600 bg-teal-50/40' : 'border-slate-200' }}" data-worker-option>
                <input type="radio" name="worker_id" value="" data-worker-name="WorkBridge Admin Allocation (Fastest Match)" {{ !$selectedWorker ? 'checked' : '' }}>
                <div>
                    <div class="font-bold text-[#0B1F3A]">Request WorkBridge Admin Allocation</div>
                    <div class="text-xs text-slate-600">Submit your booking now and our operations team will assign the best verified professional available.</div>
                </div>
            </label>

            <div id="professionals-list" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($workers as $worker)
                    <label class="cursor-pointer rounded-2xl border-2 p-4 flex items-start gap-3 transition hover:border-teal-600 {{ old('worker_id', $selectedWorker?->id) == $worker->id ? 'border-teal-600 bg-teal-50/40' : 'border-slate-200' }}" data-worker-option>
                        <input
                            type="radio"
                            name="worker_id"
                            value="{{ $worker->id }}"
                            data-worker-name="{{ $worker->full_name }}"
                            data-worker-half="{{ $worker->half_day_rate }}"
                            data-worker-full="{{ $worker->full_day_rate }}"
                            class="mt-1"
                            {{ old('worker_id', $selectedWorker?->id) == $worker->id ? 'checked' : '' }}
                        >
                        <img src="{{ $worker->photo_url }}" alt="{{ $worker->full_name }}" class="h-14 w-14 rounded-xl object-cover border border-slate-200 shrink-0" onerror="this.src='{{ asset(config('images.fallback_worker')) }}'">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-[#0B1F3A] truncate">{{ $worker->full_name }}</span>
                                <span class="text-xs font-bold text-emerald-700">Verified</span>
                            </div>
                            <p class="text-xs text-slate-500">{{ $worker->primary_city }} &bull; {{ $worker->experience_years }} yrs exp</p>
                            <div class="mt-1 text-xs font-semibold text-slate-700">
                                Half-day: &#8377;{{ number_format($worker->half_day_rate, 0) }} &bull; Full-day: &#8377;{{ number_format($worker->full_day_rate, 0) }}
                            </div>
                        </div>
                    </label>
                @endforeach
            </div>

            <div class="flex justify-between">
                <button type="button" data-step-prev="2" class="wb-btn-secondary">&larr; Back</button>
                <button type="button" data-step-next="5" id="to-summary-btn" class="wb-btn-teal">Review Booking Summary &rarr;</button>
            </div>
        </div>

        {{-- STEP 5: BOOKING SUMMARY & CONFIRMATION --}}
        <div data-step-panel="5" class="hidden wb-card p-6 sm:p-8 space-y-6">
            <div>
                <h2 class="text-xl font-extrabold text-[#0B1F3A]">Step 5: Booking Summary &amp; Confirmation</h2>
                <p class="mt-1 text-sm text-slate-600">Review your service details and estimated breakdown. Final pricing is verified server-side.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-5 space-y-2.5 text-sm">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Service Details</h3>
                    <div><span class="text-slate-500">Category:</span> <strong id="sum-category">-</strong></div>
                    <div><span class="text-slate-500">Professional:</span> <strong id="sum-worker">-</strong></div>
                    <div><span class="text-slate-500">Date &amp; Slot:</span> <strong id="sum-schedule">-</strong></div>
                    <div><span class="text-slate-500">Address:</span> <strong id="sum-address">-</strong></div>
                    <div><span class="text-slate-500">Work:</span> <span id="sum-desc" class="text-slate-700">-</span></div>
                </div>

                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-5 space-y-2.5 text-sm">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Estimated Payable</h3>
                    <div class="flex justify-between"><span>Base Service Rate</span><strong id="sum-base">&#8377;0.00</strong></div>
                    <div class="flex justify-between"><span>Platform Service Charge</span><strong id="sum-charge">&#8377;0.00</strong></div>
                    <div class="flex justify-between"><span>Booking Fee</span><strong id="sum-fee">&#8377;0.00</strong></div>
                    <div class="flex justify-between border-t border-slate-200 pt-2.5 text-base font-extrabold text-[#0B1F3A]">
                        <span>Estimated Total</span><span id="sum-total">&#8377;0.00</span>
                    </div>
                    <div class="pt-2 text-xs text-slate-500">
                        Payment Mode: <strong>{{ strtoupper(str_replace('_', ' ', $settings['payment_mode'])) }}</strong>
                    </div>
                </div>
            </div>

            <label class="flex items-center gap-2.5 text-sm text-slate-700">
                <input type="checkbox" required class="rounded border-slate-300 text-teal-600">
                <span>I confirm the service address, schedule, and booking terms.</span>
            </label>

            <div class="flex justify-between">
                <button type="button" data-step-prev="3" class="wb-btn-secondary">&larr; Back</button>
                <button type="submit" class="wb-btn-teal">Confirm &amp; Submit Booking</button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const panels = document.querySelectorAll('[data-step-panel]');
    const indicators = document.querySelectorAll('[data-step-indicator]');

    function showStep(stepNum) {
        panels.forEach(p => p.classList.toggle('hidden', p.getAttribute('data-step-panel') !== String(stepNum)));
        indicators.forEach(ind => {
            const idx = Number(ind.getAttribute('data-step-indicator'));
            const active = idx === Number(stepNum) || (stepNum === 3 && idx === 4);
            ind.classList.toggle('bg-[#0B1F3A]', active);
            ind.classList.toggle('text-white', active);
            ind.classList.toggle('bg-slate-100', !active);
            ind.classList.toggle('text-slate-600', !active);
        });
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    document.querySelectorAll('[data-step-next]').forEach(btn => {
        btn.addEventListener('click', () => {
            const next = Number(btn.getAttribute('data-step-next'));
            if (next === 2 && !document.querySelector('input[name="service_category_id"]:checked')) {
                alert('Please select a service category first.');
                return;
            }
            if (next === 3) {
                if (!document.getElementById('wizard-address').value.trim() || !document.getElementById('wizard-city').value.trim() || !document.getElementById('wizard-desc').value.trim()) {
                    alert('Please complete the service address, city, and problem description.');
                    return;
                }
                loadMatchingProfessionals();
            }
            if (next === 5) {
                populateSummary();
            }
            showStep(next);
        });
    });

    document.querySelectorAll('[data-step-prev]').forEach(btn => {
        btn.addEventListener('click', () => showStep(Number(btn.getAttribute('data-step-prev'))));
    });

    // Category card active ring
    document.querySelectorAll('[data-category-card] input').forEach(radio => {
        radio.addEventListener('change', () => {
            document.querySelectorAll('[data-category-card]').forEach(c => {
                c.classList.remove('border-teal-600', 'ring-2', 'ring-teal-600/20');
                c.classList.add('border-slate-200');
            });
            radio.closest('[data-category-card]').classList.add('border-teal-600', 'ring-2', 'ring-teal-600/20');
        });
    });

    // Saved address picker
    const addrPicker = document.getElementById('saved-address-picker');
    if (addrPicker) {
        addrPicker.addEventListener('change', () => {
            const opt = addrPicker.options[addrPicker.selectedIndex];
            if (opt && opt.value) {
                document.getElementById('wizard-address').value = opt.dataset.address || '';
                document.getElementById('wizard-city').value = opt.dataset.city || '';
                document.getElementById('wizard-postal').value = opt.dataset.postal || '';
            }
        });
    }

    async function loadMatchingProfessionals() {
        const catId = document.querySelector('input[name="service_category_id"]:checked')?.value || '';
        const city = document.getElementById('wizard-city').value.trim();
        const date = document.getElementById('wizard-date').value;
        const slot = document.getElementById('wizard-slot').value;
        const skill = document.getElementById('filter-pro-skill')?.value.trim() || '';
        const minExp = document.getElementById('filter-pro-exp')?.value.trim() || '';
        const container = document.getElementById('professionals-list');

        const url = `{{ route('customer.bookings.professionals') }}?category_id=${encodeURIComponent(catId)}&city=${encodeURIComponent(city)}&booking_date=${encodeURIComponent(date)}&slot_type=${encodeURIComponent(slot)}&skill=${encodeURIComponent(skill)}&min_experience=${encodeURIComponent(minExp)}`;
        try {
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            const currentSelected = document.querySelector('input[name="worker_id"]:checked')?.value || '';
            if (!json.workers || json.workers.length === 0) {
                container.innerHTML = `<div class="col-span-full rounded-2xl border border-slate-200 bg-slate-50 p-6 text-sm text-slate-600">No verified professionals matched this city/date right now. You can continue with <strong>WorkBridge Admin Allocation</strong> above.</div>`;
                return;
            }
            container.innerHTML = json.workers.map(w => `
                <label class="cursor-pointer rounded-2xl border-2 p-4 flex items-start gap-3 transition hover:border-teal-600 ${String(currentSelected) === String(w.id) ? 'border-teal-600 bg-teal-50/40' : 'border-slate-200'}" data-worker-option>
                    <input type="radio" name="worker_id" value="${w.id}" data-worker-name="${w.full_name}" data-worker-half="${w.half_day_rate}" data-worker-full="${w.full_day_rate}" class="mt-1" ${String(currentSelected) === String(w.id) ? 'checked' : ''}>
                    <img src="${w.photo_url}" alt="${w.full_name}" class="h-14 w-14 rounded-xl object-cover border border-slate-200 shrink-0">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-[#0B1F3A] truncate">${w.full_name}</span>
                            <span class="text-xs font-bold text-emerald-700">Available</span>
                        </div>
                        <p class="text-xs text-slate-500">${w.primary_city} &bull; ${w.experience_years} yrs exp ${w.total_reviews > 0 ? '&bull; ★ ' + w.average_rating : ''}</p>
                        <div class="mt-1 flex items-center justify-between text-xs font-semibold text-slate-700">
                            <span>Half: ₹${Math.round(w.half_day_rate)} &bull; Full: ₹${Math.round(w.full_day_rate)}</span>
                            <a href="${w.profile_url}" target="_blank" class="text-teal-700 hover:underline">Inspect Profile</a>
                        </div>
                    </div>
                </label>
            `).join('');
        } catch (err) {
            console.error(err);
        }
    }

    document.getElementById('refresh-pros-btn')?.addEventListener('click', loadMatchingProfessionals);

    function populateSummary() {
        const catRadio = document.querySelector('input[name="service_category_id"]:checked');
        const workerRadio = document.querySelector('input[name="worker_id"]:checked');
        const slot = document.getElementById('wizard-slot').value;
        const isFull = slot === 'full_day';

        const base = workerRadio && workerRadio.value
            ? parseFloat(isFull ? workerRadio.dataset.workerFull : workerRadio.dataset.workerHalf)
            : parseFloat(isFull ? catRadio.dataset.catFull : catRadio.dataset.catHalf);

        const pct = parseFloat(catRadio?.dataset.catPct || '5');
        const fee = parseFloat(catRadio?.dataset.catFee || '25');
        const charge = Math.round(base * (pct / 100) * 100) / 100;
        const total = Math.round((base + charge + fee) * 100) / 100;

        document.getElementById('sum-category').textContent = catRadio?.dataset.catName || '-';
        document.getElementById('sum-worker').textContent = workerRadio?.dataset.workerName || 'Admin Allocation';
        document.getElementById('sum-schedule').textContent = `${document.getElementById('wizard-date').value} (${slot.replace(/_/g, ' ')})`;
        document.getElementById('sum-address').textContent = `${document.getElementById('wizard-address').value}, ${document.getElementById('wizard-city').value}`;
        document.getElementById('sum-desc').textContent = document.getElementById('wizard-desc').value;
        document.getElementById('sum-base').textContent = `₹${base.toFixed(2)}`;
        document.getElementById('sum-charge').textContent = `₹${charge.toFixed(2)}`;
        document.getElementById('sum-fee').textContent = `₹${fee.toFixed(2)}`;
        document.getElementById('sum-total').textContent = `₹${total.toFixed(2)}`;
    }
});
</script>
@endsection
