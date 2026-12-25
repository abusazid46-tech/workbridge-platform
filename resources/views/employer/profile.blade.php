@extends('layouts.dashboard')

@section('page-title', 'Company Profile & Verification')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 wb-card p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-slate-900">Organisation Details</h2>
            <x-status-badge :status="$employer->verification_status" />
        </div>
        <form method="POST" action="{{ route('employer.profile.update') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div><label class="wb-label">Company Name</label><input name="company_name" value="{{ old('company_name', $employer->company_name) }}" required class="wb-input"></div>
                <div><label class="wb-label">Industry</label><input name="industry" value="{{ old('industry', $employer->industry) }}" class="wb-input"></div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div><label class="wb-label">Registration Number</label><input name="registration_number" value="{{ old('registration_number', $employer->registration_number) }}" class="wb-input"></div>
                <div><label class="wb-label">Tax ID / GST</label><input name="tax_id" value="{{ old('tax_id', $employer->tax_id) }}" class="wb-input"></div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div><label class="wb-label">Contact Person</label><input name="contact_person" value="{{ old('contact_person', $employer->contact_person) }}" required class="wb-input"></div>
                <div><label class="wb-label">Contact Email</label><input name="contact_email" type="email" value="{{ old('contact_email', $employer->contact_email) }}" required class="wb-input"></div>
                <div><label class="wb-label">Contact Phone</label><input name="contact_phone" value="{{ old('contact_phone', $employer->contact_phone) }}" required class="wb-input"></div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div><label class="wb-label">City</label><input name="city" value="{{ old('city', $employer->city) }}" required class="wb-input"></div>
                <div><label class="wb-label">State</label><input name="state" value="{{ old('state', $employer->state) }}" class="wb-input"></div>
                <div><label class="wb-label">Website</label><input name="website" type="url" value="{{ old('website', $employer->website) }}" class="wb-input"></div>
            </div>
            <div><label class="wb-label">About Company</label><textarea name="description" rows="3" class="wb-input">{{ old('description', $employer->description) }}</textarea></div>
            <div><label class="wb-label">Company Logo</label><input name="logo" type="file" accept="image/*" class="wb-input"></div>
            <button type="submit" class="wb-btn-primary">Save Company Profile</button>
        </form>
    </div>

    <div class="wb-card p-6 h-fit space-y-4">
        <h2 class="text-base font-bold text-slate-900">Verification Documents</h2>
        <ul class="space-y-2 text-xs">
            @forelse($employer->documents as $doc)
                <li class="flex items-center justify-between rounded border border-slate-200 p-2.5">
                    <div>
                        <div class="font-semibold">{{ $doc->document_type }}</div>
                        <a href="{{ route('documents.employer', $doc) }}" class="text-indigo-600 hover:underline">{{ $doc->original_name }}</a>
                    </div>
                    <x-status-badge :status="$doc->verification_status" />
                </li>
            @empty
                <li class="text-slate-500">No verification documents uploaded yet.</li>
            @endforelse
        </ul>
        <form method="POST" action="{{ route('employer.profile.documents.store') }}" enctype="multipart/form-data" class="space-y-3 pt-2 border-t border-slate-100">
            @csrf
            <input name="document_type" type="text" placeholder="e.g., Incorporation Certificate / GST" required class="wb-input">
            <input name="document" type="file" accept=".pdf,.jpg,.jpeg,.png" required class="wb-input">
            <button type="submit" class="wb-btn-secondary w-full text-xs">Upload Document</button>
        </form>
    </div>
</div>
@endsection
