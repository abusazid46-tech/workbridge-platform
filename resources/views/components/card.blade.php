@props(['hover' => false])

<div {{ $attributes->merge(['class' => $hover ? 'wb-card-hover' : 'wb-card']) }}>
    {{ $slot }}
</div>
