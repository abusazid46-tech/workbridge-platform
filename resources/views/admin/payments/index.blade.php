@extends('layouts.dashboard')

@section('page-title', 'Payments, Receipts & Worker Earnings')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="wb-card p-5"><div class="text-xs text-slate-500">Paid Revenue</div><div class="mt-1 text-2xl font-bold text-emerald-600">&#8377;{{ number_format($summary['total_paid'], 2) }}</div></div>
    <div class="wb-card p-5"><div class="text-xs text-slate-500">Pending Collection</div><div class="mt-1 text-2xl font-bold text-amber-600">&#8377;{{ number_format($summary['total_pending'], 2) }}</div></div>
    <div class="wb-card p-5"><div class="text-xs text-slate-500">Refunded</div><div class="mt-1 text-2xl font-bold text-rose-600">&#8377;{{ number_format($summary['total_refunded'], 2) }}</div></div>
    <div class="wb-card p-5"><div class="text-xs text-slate-500">Platform Fees Collected</div><div class="mt-1 text-2xl font-bold text-indigo-600">&#8377;{{ number_format($summary['platform_fees'], 2) }}</div></div>
</div>

<div class="wb-card overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
            <tr>
                <th class="px-4 py-3">Reference &amp; Booking</th>
                <th class="px-4 py-3">Customer</th>
                <th class="px-4 py-3">Amount &amp; Mode</th>
                <th class="px-4 py-3">Status &amp; Receipt</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @forelse($payments as $payment)
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-semibold">{{ $payment->payment_reference }}</div>
                        <div class="text-xs text-slate-500">{{ $payment->booking?->booking_code }} ({{ $payment->booking?->serviceCategory?->name }})</div>
                    </td>
                    <td class="px-4 py-3 text-xs">{{ $payment->customer?->user?->name }}</td>
                    <td class="px-4 py-3 text-xs">
                        <strong>&#8377;{{ number_format($payment->amount, 2) }}</strong><br>
                        <span class="text-slate-500">{{ ucwords(str_replace('_', ' ', $payment->payment_mode)) }}</span>
                    </td>
                    <td class="px-4 py-3 text-xs space-y-1">
                        <x-status-badge :status="$payment->status" />
                        @if($payment->receipt)
                            <div class="text-emerald-700 font-semibold">{{ $payment->receipt->receipt_number }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right">
                        @if($payment->status === \App\Models\Payment::STATUS_PENDING)
                            <form method="POST" action="{{ route('admin.payments.manual', $payment) }}" class="inline-flex gap-2">
                                @csrf
                                <input name="reference_note" type="text" placeholder="Offline receipt / UPI ref" required class="wb-input text-xs py-1 max-w-44">
                                <button type="submit" class="wb-btn-primary text-xs py-1 px-2.5">Verify Manual</button>
                            </form>
                        @elseif($payment->status === \App\Models\Payment::STATUS_PAID)
                            <form method="POST" action="{{ route('admin.payments.refund', $payment) }}" class="inline-flex gap-2" data-confirm="Mark payment as refunded?">
                                @csrf
                                <input name="refund_reason" type="text" placeholder="Refund reason" required class="wb-input text-xs py-1 max-w-40">
                                <button type="submit" class="wb-btn-danger text-xs py-1 px-2.5">Refund</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No payments found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div>{{ $payments->links() }}</div>

<div class="wb-card p-6">
    <h2 class="text-base font-bold text-slate-900 mb-4">Worker Earnings &amp; Settlements</h2>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-2">Worker</th>
                    <th class="px-4 py-2">Booking</th>
                    <th class="px-4 py-2">Net Payout</th>
                    <th class="px-4 py-2">Status</th>
                    <th class="px-4 py-2 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($earnings as $earning)
                    <tr>
                        <td class="px-4 py-2 font-medium">{{ $earning->worker?->full_name }}</td>
                        <td class="px-4 py-2 text-xs">{{ $earning->booking?->booking_code }}</td>
                        <td class="px-4 py-2 font-semibold">&#8377;{{ number_format($earning->net_amount, 2) }}</td>
                        <td class="px-4 py-2"><x-status-badge :status="$earning->payout_status" /></td>
                        <td class="px-4 py-2 text-right">
                            @if($earning->payout_status === 'pending')
                                <form method="POST" action="{{ route('admin.earnings.settle', $earning) }}">
                                    @csrf
                                    <button type="submit" class="wb-btn-secondary text-xs py-1 px-2.5">Mark Settled</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">No worker earnings recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
