@extends('layouts.app')
@section('title', 'Contact Us — WorkBridge')
@section('content')
@php
    $supportEmail = \App\Models\SystemSetting::getValue('support_email', '');
    $supportPhone = \App\Models\SystemSetting::getValue('support_phone', '');
    $supportAddress = \App\Models\SystemSetting::getValue('support_address', '');
@endphp
<div class="mx-auto max-w-4xl px-4 py-12">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="wb-card p-6 space-y-4 h-fit">
            <h1 class="text-2xl font-extrabold text-[#0B1F3A]">Contact Support</h1>
            <p class="text-sm text-slate-600">Send us a direct inquiry regarding job recruitment, worker verification, or service bookings.</p>
            @if($supportEmail || $supportPhone || $supportAddress)
                <div class="pt-3 border-t border-slate-100 space-y-2 text-xs text-slate-700">
                    @if($supportEmail)<div><strong>Email:</strong> <a href="mailto:{{ $supportEmail }}" class="text-teal-700 hover:underline">{{ $supportEmail }}</a></div>@endif
                    @if($supportPhone)<div><strong>Phone:</strong> {{ $supportPhone }}</div>@endif
                    @if($supportAddress)<div><strong>Address:</strong> {{ $supportAddress }}</div>@endif
                </div>
            @endif
        </div>

        <div class="lg:col-span-2 wb-card p-6 sm:p-8">
            <form method="POST" action="{{ route('pages.contact.submit') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div><label class="wb-label">Name</label><input name="name" type="text" value="{{ old('name') }}" required class="wb-input"></div>
                    <div><label class="wb-label">Email</label><input name="email" type="email" value="{{ old('email') }}" required class="wb-input"></div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div><label class="wb-label">Phone</label><input name="phone" type="text" value="{{ old('phone') }}" class="wb-input"></div>
                    <div><label class="wb-label">Subject</label><input name="subject" type="text" value="{{ old('subject') }}" required class="wb-input"></div>
                </div>
                <div><label class="wb-label">Message</label><textarea name="message" rows="4" required class="wb-input">{{ old('message') }}</textarea></div>
                <button type="submit" class="wb-btn-teal">Send Message</button>
            </form>
        </div>
    </div>
</div>
@endsection
