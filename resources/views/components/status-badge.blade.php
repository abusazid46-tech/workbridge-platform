@props(['status'])

@php
    $normalized = strtolower((string) $status);
    $classes = match (true) {
        in_array($normalized, ['active', 'verified', 'approved', 'confirmed', 'accepted', 'completed', 'paid', 'selected', 'processed'], true)
            => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        in_array($normalized, ['pending', 'requested', 'assigned', 'under review', 'shortlisted', 'interview scheduled', 'applied', 'in progress'], true)
            => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        in_array($normalized, ['paused', 'draft', 'withdrawn'], true)
            => 'bg-slate-100 text-slate-700 ring-slate-500/20',
        in_array($normalized, ['rejected', 'cancelled', 'suspended', 'deactivated', 'closed', 'failed', 'refunded', 'declined'], true)
            => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        default => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {$classes}"]) }}>
    {{ ucwords(str_replace('_', ' ', (string) $status)) }}
</span>
