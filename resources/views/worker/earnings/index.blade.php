@extends('layouts.dashboard')

@section('page-title', 'Earnings & Payout Records')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="wb-card p-5"><div class="text-xs text-slate-500">Gross Earnings</div><div class="mt-1 text-2xl font-bold">&#8377;{{ number_format($summary['gross'], 2) }}</div></div>
    <div class="wb-card p-5"><div class="text-xs text-slate-500">Platform Commission</div><div class="mt-1 text-2xl font-bold text-slate-700">&#8377;{{ number_format($summary['commission'], 2) }}</div></div>
    <div class="wb-card p-5"><div class="text-xs text-slate-500">Net Earnings</div><div class="mt-1 text-2xl font-bold text-indigo-600">&#8377;{{ number_format($summary['net'], 2) }}</div></div>
    <div class="wb-card p-5"><div class="text-xs text-slate-500">Settled Payouts</div><div class="mt-1 text-2xl font-bold text-emerald-600">&#8377;{{ number_format($summary['settled'], 2) }}</div></div>
</div>

<div class="wb-card overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
            <tr>
                <th class="px-4 py-3">Booking</th>
                <th class="px-4 py-3">Gross</th>
                <th class="px-4 py-3">Commission</th>
                <th class="px-4 py-3">Net</th>
                <th class="px-4 py-3">Payout Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @forelse($earnings as $earning)
                <tr>
                    <td class="px-4 py-3">{{ $earning->booking?->booking_code }} ({{ $earning->booking?->serviceCategory?->name }})</td>
                    <td class="px-4 py-3">&#8377;{{ number_format($earning->gross_amount, 2) }}</td>
                    <td class="px-4 py-3">&#8377;{{ number_format($earning->platform_commission, 2) }}</td>
                    <td class="px-4 py-3 font-semibold">&#8377;{{ number_format($earning->net_amount, 2) }}</td>
                    <td class="px-4 py-3"><x-status-badge :status="$earning->payout_status" /></td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No earnings recorded yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div>{{ $earnings->links() }}</div>
@endsection
