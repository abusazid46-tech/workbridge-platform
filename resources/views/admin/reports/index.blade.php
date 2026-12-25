@extends('layouts.dashboard')

@section('page-title', 'Platform Operational & Financial Reports')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <x-stat-card label="Verified Revenue" :value="'₹' . number_format($financials['paid_total'], 2)" accent="emerald" />
    <x-stat-card label="Pending Payments" :value="'₹' . number_format($financials['pending_total'], 2)" accent="amber" />
    <x-stat-card label="Refunded Amount" :value="'₹' . number_format($financials['refunded_total'], 2)" accent="rose" />
    <x-stat-card label="Active Job Vacancies" :value="$financials['active_jobs']" accent="teal" />
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="wb-card p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-extrabold text-[#0B1F3A]">Bookings by Status</h2>
            <a href="{{ route('admin.bookings.export') }}" class="text-xs font-semibold text-teal-700 hover:underline">Export CSV</a>
        </div>
        <div class="space-y-2 text-sm">
            @forelse($bookingsByStatus as $row)
                <div class="flex justify-between rounded-xl border border-slate-200 px-3.5 py-2.5">
                    <span><x-status-badge :status="$row->status" /></span>
                    <span><strong>{{ $row->total }}</strong> bookings &bull; &#8377;{{ number_format($row->volume, 2) }}</span>
                </div>
            @empty
                <p class="text-xs text-slate-500">No bookings recorded yet.</p>
            @endforelse
        </div>
    </div>

    <div class="wb-card p-6">
        <h2 class="text-base font-extrabold text-[#0B1F3A] mb-4">Recruitment Funnel</h2>
        <div class="space-y-2 text-sm">
            @forelse($applicationsByStatus as $row)
                <div class="flex justify-between rounded-xl border border-slate-200 px-3.5 py-2.5">
                    <span><x-status-badge :status="$row->status" /></span>
                    <span><strong>{{ $row->total }}</strong> applications</span>
                </div>
            @empty
                <p class="text-xs text-slate-500">No job applications submitted yet.</p>
            @endforelse
        </div>
    </div>
</div>

<div class="wb-card p-6 overflow-x-auto">
    <h2 class="text-base font-extrabold text-[#0B1F3A] mb-4">Service Category Performance</h2>
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
            <tr>
                <th class="px-4 py-2.5">Category</th>
                <th class="px-4 py-2.5">Registered Workers</th>
                <th class="px-4 py-2.5">Total Bookings</th>
                <th class="px-4 py-2.5">Half / Full Rate</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @foreach($categoryPerformance as $cat)
                <tr>
                    <td class="px-4 py-2.5 font-semibold">{{ $cat->name }}</td>
                    <td class="px-4 py-2.5">{{ $cat->workers_count }}</td>
                    <td class="px-4 py-2.5">{{ $cat->bookings_count }}</td>
                    <td class="px-4 py-2.5 text-xs">&#8377;{{ number_format($cat->base_half_day_rate, 0) }} / &#8377;{{ number_format($cat->base_full_day_rate, 0) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
