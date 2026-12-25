@props([
    'status',
])

@php
    $meta = match ($status) {
        'in_progress' => ['label' => 'Dalam Proses', 'style' => 'border-solid border-focus bg-active-surface font-semibold'],
        'forwarded' => ['label' => 'Diteruskan', 'style' => 'border-dashed border-ink-muted bg-panel font-medium'],
        'archived' => ['label' => 'Diarsipkan', 'style' => 'border-dotted border-ink-muted bg-canvas font-medium'],
        'completed' => ['label' => 'Selesai', 'style' => 'border-double border-2 border-ink bg-panel font-semibold'],
        'returned' => ['label' => 'Dikembalikan', 'style' => 'border-solid border-2 border-focus bg-panel font-semibold'],
        default => ['label' => (string) $status, 'style' => 'border-solid border-border bg-panel font-medium'],
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-md border px-2.5 py-1 text-xs text-ink {$meta['style']}"]) }}>
    {{ $meta['label'] }}
</span>
