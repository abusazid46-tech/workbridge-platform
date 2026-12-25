@extends('layouts.app')
@section('title', 'FAQ — WorkBridge')
@section('content')
<div class="mx-auto max-w-4xl px-4 py-12 space-y-4">
    <h1 class="text-3xl font-bold text-slate-900">Frequently Asked Questions</h1>
    <div class="wb-card p-6 space-y-4 text-sm text-slate-700">
        <div><h2 class="font-bold text-slate-900">How does half-day vs full-day booking work?</h2><p class="mt-1">Customers can pick Morning Half-Day, Afternoon Half-Day, or Full-Day slots. Our allocation engine prevents overlapping bookings on the same worker and date.</p></div>
        <div><h2 class="font-bold text-slate-900">Are uploaded CVs and identity documents public?</h2><p class="mt-1">No. All CVs, employer registration records, and worker identity documents are stored privately and served only through authorized controller checks.</p></div>
        <div><h2 class="font-bold text-slate-900">How are payments verified?</h2><p class="mt-1">Online payments require server-side signature verification, and when gateway credentials are absent, manual/offline payment verification is explicitly labelled and recorded by administrators.</p></div>
    </div>
</div>
@endsection
