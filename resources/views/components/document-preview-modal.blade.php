<div
    id="modal-document-preview"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-document-preview-title"
    class="app-modal fixed inset-0 z-50 hidden items-center justify-center bg-ink/35 p-4 backdrop-blur-[2px]"
    data-modal-backdrop="modal-document-preview"
>
    <div class="surface-card flex h-[88dvh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-panel">
        <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-b border-border/70 px-5 py-3.5">
            <div class="min-w-0 flex-1">
                <h2 id="modal-document-preview-title" class="truncate text-base font-semibold text-ink">Lihat Dokumen</h2>
            </div>
            <div class="flex items-center gap-2">
                <label for="doc-preview-select" class="sr-only">Pilih dokumen</label>
                <select id="doc-preview-select" class="field-control hidden min-h-10 max-w-xs rounded-xl px-3 py-1.5 text-sm text-ink"></select>
                <button
                    type="button"
                    data-close-modal="modal-document-preview"
                    aria-label="Tutup dialog"
                    class="btn-secondary inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl text-lg leading-none font-medium text-ink"
                >
                    &times;
                </button>
            </div>
        </div>

        <div class="relative flex-1 overflow-auto bg-canvas/60 p-4">
            <p id="doc-preview-loading" class="hidden py-10 text-center text-sm text-ink-muted">Memuat dokumen...</p>

            <div id="doc-preview-empty" class="hidden flex-col items-center justify-center py-16 text-center">
                <p class="text-sm font-medium text-ink">Belum ada dokumen yang diunggah untuk surat ini.</p>
                <p class="mt-1 text-xs text-ink-muted">Unggah lampiran melalui halaman Detail surat.</p>
            </div>

            <div id="doc-preview-unsupported" class="hidden flex-col items-center justify-center gap-3 py-16 text-center">
                <p id="doc-preview-unsupported-name" class="text-sm font-medium text-ink"></p>
                <p class="text-xs text-ink-muted">Format berkas ini tidak dapat ditampilkan langsung di browser. Silakan unduh untuk membukanya.</p>
                <a id="doc-preview-unsupported-download" href="#" class="btn-primary inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-medium text-panel no-underline">Unduh Dokumen</a>
            </div>

            <div id="doc-preview-error" class="hidden flex-col items-center justify-center gap-3 py-16 text-center">
                <p class="text-sm font-medium text-ink">Gagal memuat pratinjau dokumen.</p>
                <a id="doc-preview-error-download" href="#" class="btn-secondary inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-medium text-ink no-underline">Unduh Dokumen</a>
            </div>

            <iframe
                id="doc-preview-frame"
                src="about:blank"
                width="100%"
                height="100%"
                title="Pratinjau dokumen PDF"
                class="hidden h-full min-h-[60vh] w-full rounded-xl border border-border/70 bg-panel"
            ></iframe>

            <div id="doc-preview-image-wrap" class="hidden min-h-full items-start justify-center">
                <img
                    id="doc-preview-image"
                    src=""
                    alt=""
                    class="max-w-full rounded-xl border border-border/70 bg-panel"
                >
            </div>
        </div>

        <div class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-t border-border/70 px-5 py-3">
            <span id="doc-preview-filename" class="min-w-0 truncate text-xs text-ink-muted"></span>
            <div class="flex items-center gap-2">
                <a id="doc-preview-open-tab" href="#" target="_blank" rel="noopener" class="btn-secondary hidden min-h-10 items-center rounded-xl px-3.5 text-xs font-medium text-ink no-underline">Buka Tab Baru</a>
                <a id="doc-preview-download" href="#" class="btn-secondary hidden min-h-10 items-center rounded-xl px-3.5 text-xs font-medium text-ink no-underline">Unduh</a>
                <button type="button" data-close-modal="modal-document-preview" class="btn-secondary inline-flex min-h-10 items-center rounded-xl px-3.5 text-xs font-medium text-ink">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__docPreviewBound) return;
        window.__docPreviewBound = true;

        const modal = document.getElementById('modal-document-preview');
        if (!modal) return;

        const titleEl = document.getElementById('modal-document-preview-title');
        const selectEl = document.getElementById('doc-preview-select');
        const loadingEl = document.getElementById('doc-preview-loading');
        const emptyEl = document.getElementById('doc-preview-empty');
        const unsupportedEl = document.getElementById('doc-preview-unsupported');
        const unsupportedNameEl = document.getElementById('doc-preview-unsupported-name');
        const unsupportedDlEl = document.getElementById('doc-preview-unsupported-download');
        const errorEl = document.getElementById('doc-preview-error');
        const errorDlEl = document.getElementById('doc-preview-error-download');
        const frameEl = document.getElementById('doc-preview-frame');
        const imageWrapEl = document.getElementById('doc-preview-image-wrap');
        const imageEl = document.getElementById('doc-preview-image');
        const filenameEl = document.getElementById('doc-preview-filename');
        const openTabEl = document.getElementById('doc-preview-open-tab');
        const downloadEl = document.getElementById('doc-preview-download');

        let currentFiles = [];
        let lastTrigger = null;

        function hideAllViews() {
            [loadingEl, emptyEl, unsupportedEl, errorEl, frameEl, imageWrapEl].forEach(function (el) {
                if (!el) return;
                el.classList.add('hidden');
                el.classList.remove('flex');
            });
            openTabEl.classList.add('hidden');
            openTabEl.classList.remove('inline-flex');
            downloadEl.classList.add('hidden');
            downloadEl.classList.remove('inline-flex');
        }

        function clearMedia() {
            frameEl.src = 'about:blank';
            imageEl.removeAttribute('src');
            imageEl.alt = '';
        }

        function renderFile(file) {
            hideAllViews();
            clearMedia();

            if (!file) {
                filenameEl.textContent = '';
                emptyEl.classList.remove('hidden');
                emptyEl.classList.add('flex');
                return;
            }

            filenameEl.textContent = file.name || '';
            downloadEl.href = file.downloadUrl || '#';
            downloadEl.classList.remove('hidden');
            downloadEl.classList.add('inline-flex');

            const mime = (file.mime || '').toLowerCase();
            const isPdf = mime === 'application/pdf' || (file.name || '').toLowerCase().endsWith('.pdf');
            const isImage = mime.startsWith('image/');

            if (!isPdf && !isImage) {
                unsupportedNameEl.textContent = file.name || 'Berkas';
                unsupportedDlEl.href = file.downloadUrl || '#';
                unsupportedEl.classList.remove('hidden');
                unsupportedEl.classList.add('flex');
                return;
            }

            openTabEl.href = file.previewUrl || '#';
            openTabEl.classList.remove('hidden');
            openTabEl.classList.add('inline-flex');
            loadingEl.classList.remove('hidden');

            if (isPdf) {
                frameEl.onload = function () {
                    loadingEl.classList.add('hidden');
                    frameEl.classList.remove('hidden');
                };
                frameEl.onerror = function () {
                    loadingEl.classList.add('hidden');
                    errorDlEl.href = file.downloadUrl || '#';
                    errorEl.classList.remove('hidden');
                    errorEl.classList.add('flex');
                };
                frameEl.src = file.previewUrl;
                return;
            }

            imageEl.onload = function () {
                loadingEl.classList.add('hidden');
                imageWrapEl.classList.remove('hidden');
                imageWrapEl.classList.add('flex');
            };
            imageEl.onerror = function () {
                loadingEl.classList.add('hidden');
                errorDlEl.href = file.downloadUrl || '#';
                errorEl.classList.remove('hidden');
                errorEl.classList.add('flex');
            };
            imageEl.alt = file.name || 'Pratinjau lampiran';
            imageEl.src = file.previewUrl;
        }

        function closePreview() {
            clearMedia();
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            if (lastTrigger) {
                lastTrigger.focus();
                lastTrigger = null;
            }
        }

        selectEl.addEventListener('change', function () {
            const idx = parseInt(selectEl.value, 10);
            renderFile(currentFiles[idx] || null);
        });

        modal.querySelectorAll('[data-close-modal="modal-document-preview"]').forEach(function (btn) {
            btn.addEventListener('click', closePreview);
        });

        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closePreview();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                closePreview();
            }
        });

        document.addEventListener('click', function (event) {
            const trigger = event.target.closest('[data-preview-files]');
            if (!trigger) return;

            lastTrigger = trigger;
            const title = trigger.getAttribute('data-preview-title') || 'Lihat Dokumen';
            titleEl.textContent = title;

            try {
                currentFiles = JSON.parse(trigger.getAttribute('data-preview-files') || '[]');
            } catch (e) {
                currentFiles = [];
            }

            selectEl.innerHTML = '';
            if (currentFiles.length > 1) {
                currentFiles.forEach(function (file, idx) {
                    const opt = document.createElement('option');
                    opt.value = String(idx);
                    opt.textContent = file.label || file.name || ('Dokumen ' + (idx + 1));
                    selectEl.appendChild(opt);
                });
                selectEl.classList.remove('hidden');
            } else {
                selectEl.classList.add('hidden');
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            renderFile(currentFiles[0] || null);

            const closeBtn = modal.querySelector('[data-close-modal="modal-document-preview"]');
            if (closeBtn) closeBtn.focus();
        });
    })();
</script>
