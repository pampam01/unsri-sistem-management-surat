@props([
    'id',
    'title',
    'open' => false,
    'size' => 'max-w-xl',
])

<div
    id="{{ $id }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}-title"
    @class([
        'app-modal fixed inset-0 z-50 items-center justify-center bg-ink/35 p-4 backdrop-blur-[2px]',
        'hidden' => ! $open,
        'flex' => $open,
    ])
    data-modal-backdrop="{{ $id }}"
>
    <div class="surface-card flex max-h-[90dvh] w-full {{ $size }} flex-col overflow-hidden rounded-2xl bg-panel">
        <div class="flex shrink-0 items-center justify-between gap-4 border-b border-border/70 px-5 py-4">
            <h2 id="{{ $id }}-title" class="text-base font-semibold text-ink">{{ $title }}</h2>
            <button
                type="button"
                data-close-modal="{{ $id }}"
                aria-label="Tutup dialog"
                class="btn-secondary inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl text-lg leading-none font-medium text-ink"
            >
                &times;
            </button>
        </div>
        <div class="flex-1 overflow-y-auto px-5 py-5">
            {{ $slot }}
        </div>
    </div>
</div>
