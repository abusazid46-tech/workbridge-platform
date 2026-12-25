@props(['type' => 'info'])

@php
    $style = match ($type) {
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
        'error' => 'border-rose-200 bg-rose-50 text-rose-900',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-900',
        default => 'border-teal-200 bg-teal-50 text-teal-900',
    };
@endphp

<div {{ $attributes->merge(['class' => "rounded-xl border px-4 py-3 text-sm font-medium {$style}"]) }}>
    {{ $slot }}
</div>
