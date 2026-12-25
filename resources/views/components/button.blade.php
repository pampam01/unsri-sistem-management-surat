@props([
    'variant' => 'primary',
    'type' => 'button',
])

@php
    $base = 'inline-flex min-h-[44px] items-center justify-center rounded-md px-4 py-2 text-sm font-semibold transition-colors';
    $styles = match ($variant) {
        'secondary' => 'border border-border bg-panel text-ink hover:bg-active-surface active:bg-primary/20',
        default => 'border border-focus/40 bg-primary text-ink hover:bg-primary-hover active:bg-primary-hover',
    };
@endphp

<button {{ $attributes->merge(['type' => $type, 'class' => "{$base} {$styles}"]) }}>
    {{ $slot }}
</button>
