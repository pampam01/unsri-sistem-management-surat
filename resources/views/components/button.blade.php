@props([
    'variant' => 'primary',
    'type' => 'button',
])

@php
    $base = 'inline-flex min-h-11 items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all duration-150';
    $styles = match ($variant) {
        'secondary' => 'btn-secondary',
        default => 'btn-gold',
    };
@endphp

<button {{ $attributes->merge(['type' => $type, 'class' => "{$base} {$styles}"]) }}>
    {{ $slot }}
</button>
