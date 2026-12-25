@props(['label', 'value', 'accent' => 'navy'])

@php
    $valueColor = match ($accent) {
        'teal' => 'text-teal-600',
        'emerald' => 'text-emerald-600',
        'amber' => 'text-amber-600',
        'rose' => 'text-rose-600',
        default => 'text-[#0B1F3A]',
    };
@endphp

<div {{ $attributes->merge(['class' => 'wb-card p-5']) }}>
    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $label }}</div>
    <div class="mt-1.5 text-2xl font-bold {{ $valueColor }}">{{ $value }}</div>
</div>
