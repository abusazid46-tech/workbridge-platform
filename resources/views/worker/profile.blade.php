@extends('layouts.dashboard')

@section('page-title', 'Worker Profile, Availability & Documents')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="wb-card p-6">
            <h2 class="text-base font-bold text-slate-900 mb-4">Profile &amp; Rates</h2>
            <form method="POST" action="{{ route('worker.profile.update') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div><label class="wb-label">Full Name</label><input name="full_name" value="{{ old('full_name', $worker->full_name) }}" required class="wb-input"></div>
                    <div><label class="wb-label">Phone</label><input name="phone" value="{{ old('phone', $worker->phone) }}" required class="wb-input"></div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="wb-label">Category</label>
                        <select name="service_category_id" required class="wb-input">
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ old('service_category_id', $worker->service_category_id) == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><label class="wb-label">Experience (Yrs)</label><input name="experience_years" type="number" min="0" value="{{ old('experience_years', $worker->experience_years) }}" required class="wb-input"></div>
                    <div><label class="wb-label">Primary City</label><input name="primary_city" value="{{ old('primary_city', $worker->primary_city) }}" required class="wb-input"></div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div><label class="wb-label">Half-Day Rate</label><input name="half_day_rate" type="number" step="0.01" value="{{ old('half_day_rate', $worker->half_day_rate) }}" required class="wb-input"></div>
                    <div><label class="wb-label">Full-Day Rate</label><input name="full_day_rate" type="number" step="0.01" value="{{ old('full_day_rate', $worker->full_day_rate) }}" required class="wb-input"></div>
                    <div><label class="wb-label">Hourly Rate (optional)</label><input name="hourly_rate" type="number" step="0.01" value="{{ old('hourly_rate', $worker->hourly_rate) }}" class="wb-input"></div>
                </div>
                <div><label class="wb-label">Qualifications &amp; Trade Licenses</label><input name="qualifications" value="{{ old('qualifications', $worker->qualifications) }}" placeholder="e.g., ITI Certified Electrician, State Wireman Permit" class="wb-input"></div>
                <div><label class="wb-label">Bio</label><textarea name="bio" rows="3" class="wb-input">{{ old('bio', $worker->bio) }}</textarea></div>
                <div>
                    <label class="wb-label">Skills</label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 rounded-lg border border-slate-200 p-3 max-h-40 overflow-y-auto">
                        @php $selected = $worker->skills->pluck('id')->all(); @endphp
                        @foreach($skills as $skill)
                            <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="skills[]" value="{{ $skill->id }}" {{ in_array($skill->id, $selected, true) ? 'checked' : '' }}> {{ $skill->name }}</label>
                        @endforeach
                    </div>
                </div>
                <div><label class="wb-label">Profile Photo</label><input name="photo" type="file" accept="image/*" class="wb-input"></div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_available" value="1" {{ $worker->is_available ? 'checked' : '' }}> Available to accept new bookings</label>
                <button type="submit" class="wb-btn-primary">Save Profile</button>
            </form>
        </div>

        <div class="wb-card p-6">
            <h2 class="text-base font-bold text-slate-900 mb-4">Weekly Working Hours &amp; Availability</h2>
            <form method="POST" action="{{ route('worker.profile.availability.update') }}" class="space-y-3">
                @csrf @method('PUT')
                @php $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']; @endphp
                @foreach($dayNames as $idx => $dayName)
                    @php $rule = $availabilityByDay->get($idx); @endphp
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 items-center rounded border border-slate-200 p-2.5 text-xs">
                        <label class="flex items-center gap-2 font-semibold">
                            <input type="checkbox" name="days[{{ $idx }}][is_active]" value="1" {{ ($rule?->is_active ?? ($idx !== 0)) ? 'checked' : '' }}>
                            {{ $dayName }}
                        </label>
                        <input type="time" name="days[{{ $idx }}][start_time]" value="{{ substr($rule?->start_time ?? '09:00:00', 0, 5) }}" class="wb-input text-xs py-1">
                        <input type="time" name="days[{{ $idx }}][end_time]" value="{{ substr($rule?->end_time ?? '18:00:00', 0, 5) }}" class="wb-input text-xs py-1">
                        <label class="flex items-center gap-1"><input type="checkbox" name="days[{{ $idx }}][supports_half_day]" value="1" {{ ($rule?->supports_half_day ?? true) ? 'checked' : '' }}> Half-day</label>
                        <label class="flex items-center gap-1"><input type="checkbox" name="days[{{ $idx }}][supports_full_day]" value="1" {{ ($rule?->supports_full_day ?? true) ? 'checked' : '' }}> Full-day</label>
                    </div>
                @endforeach
                <button type="submit" class="wb-btn-secondary">Save Weekly Schedule</button>
            </form>
        </div>
    </div>

    <div class="space-y-6">
        <div class="wb-card p-5 space-y-3">
            <h3 class="text-sm font-bold text-slate-900">Service Areas</h3>
            <ul class="space-y-2 text-xs">
                @foreach($worker->serviceAreas as $area)
                    <li class="flex items-center justify-between rounded border border-slate-200 p-2">
                        <span>{{ $area->city }} {{ $area->area_name ? '(' . $area->area_name . ')' : '' }} &bull; {{ $area->radius_km }}km</span>
                        <form method="POST" action="{{ route('worker.profile.areas.destroy', $area) }}">@csrf @method('DELETE')
                            <button type="submit" class="text-rose-600 hover:underline">Remove</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <form method="POST" action="{{ route('worker.profile.areas.store') }}" class="space-y-2">
                @csrf
                <input name="city" placeholder="City" required class="wb-input text-xs">
                <input name="area_name" placeholder="Locality / Area" class="wb-input text-xs">
                <div class="grid grid-cols-2 gap-2">
                    <input name="postal_code" placeholder="PIN Code" class="wb-input text-xs">
                    <input name="radius_km" type="number" value="15" min="1" required class="wb-input text-xs">
                </div>
                <button type="submit" class="wb-btn-secondary w-full text-xs">Add Service Area</button>
            </form>
        </div>

        <div class="wb-card p-5 space-y-3">
            <h3 class="text-sm font-bold text-slate-900">ID &amp; Qualification Documents</h3>
            <ul class="space-y-2 text-xs">
                @foreach($worker->documents as $doc)
                    <li class="flex items-center justify-between rounded border border-slate-200 p-2">
                        <div>
                            <div class="font-semibold">{{ ucfirst($doc->document_type) }}</div>
                            <a href="{{ route('documents.worker', $doc) }}" class="text-indigo-600 hover:underline">{{ $doc->original_name }}</a>
                        </div>
                        <x-status-badge :status="$doc->verification_status" />
                    </li>
                @endforeach
            </ul>
            <form method="POST" action="{{ route('worker.profile.documents.store') }}" enctype="multipart/form-data" class="space-y-2">
                @csrf
                <select name="document_type" required class="wb-input text-xs">
                    <option value="identity">Identity Proof</option>
                    <option value="qualification">Trade Qualification</option>
                    <option value="certificate">Skill Certificate</option>
                </select>
                <input name="document" type="file" accept=".pdf,.jpg,.jpeg,.png" required class="wb-input text-xs">
                <button type="submit" class="wb-btn-secondary w-full text-xs">Upload Document</button>
            </form>
        </div>
    </div>
</div>
@endsection
