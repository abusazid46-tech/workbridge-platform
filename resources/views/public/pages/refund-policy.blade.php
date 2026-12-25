@extends('layouts.app')
@section('title', 'Refund & Cancellation Policy — WorkBridge')
@section('content')
<div class="mx-auto max-w-4xl px-4 py-12 space-y-4">
    <h1 class="text-3xl font-bold text-slate-900">Refund &amp; Cancellation Policy</h1>
    <div class="wb-card p-6 sm:p-8 space-y-3 text-sm text-slate-700 leading-relaxed">
        <p>Customers may cancel service bookings prior to the configured cancellation window (currently {{ \App\Models\SystemSetting::getValue('cancellation_window_hours', 6) }} hours before the scheduled service start). Verified paid bookings eligible for refund are tracked and recorded by platform administrators.</p>
    </div>
</div>
@endsection
