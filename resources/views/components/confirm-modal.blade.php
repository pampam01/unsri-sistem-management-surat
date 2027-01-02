@props([
    'id',
    'title',
    'message',
    'action',
    'confirmLabel' => 'Ya, Lanjutkan',
])

<x-modal :id="$id" :title="$title" size="max-w-md">
    <form method="POST" action="{{ $action }}" class="space-y-4">
        @csrf
        <p class="text-sm text-ink">{{ $message }}</p>
        <div class="flex justify-end gap-2 pt-2">
            <x-button type="button" variant="secondary" data-close-modal="{{ $id }}">Batal</x-button>
            <x-button type="submit" variant="primary">{{ $confirmLabel }}</x-button>
        </div>
    </form>
</x-modal>
