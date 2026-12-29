function extractTrackingToken(raw) {
    const trimmed = String(raw || '').trim();
    if (!trimmed) return '';

    // Never redirect to arbitrary external URLs; only extract token segment safely.
    try {
        const parsed = new URL(trimmed);
        const match = parsed.pathname.match(/\/lacak\/([^/?#]+)/);
        if (match && match[1]) {
            return decodeURIComponent(match[1]);
        }
    } catch {
        // Not a URL; treat as raw tracking token.
    }

    return trimmed.replace(/[^A-Za-z0-9_-]/g, '');
}

async function decodeCanvas(canvas, ctx) {
    if ('BarcodeDetector' in window) {
        try {
            const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
            const codes = await detector.detect(canvas);
            if (codes.length > 0 && codes[0].rawValue) {
                return codes[0].rawValue;
            }
        } catch {
            // Fall through to jsQR if browser detector fails.
        }
    }

    const { default: jsQR } = await import('jsqr');
    const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
    const result = jsQR(imageData.data, imageData.width, imageData.height, {
        inversionAttempts: 'dontInvert',
    });

    return result ? result.data : null;
}

export function initQrScanner() {
    const scanBtn = document.getElementById('qr-scan-btn');
    const stopBtn = document.getElementById('qr-stop-btn');
    const fileInput = document.getElementById('qr-file-input');
    const panel = document.getElementById('qr-camera-panel');
    const video = document.getElementById('qr-video');
    const statusEl = document.getElementById('qr-scan-status');

    if (!scanBtn || !panel || !video || !statusEl) return;

    const baseUrl = scanBtn.getAttribute('data-tracking-base') || '/lacak';
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d', { willReadFrequently: true });

    let stream = null;
    let rafId = null;
    let scanning = false;

    const setStatus = (msg) => {
        statusEl.textContent = msg;
        statusEl.classList.toggle('hidden', !msg);
    };

    const goToToken = (raw) => {
        const token = extractTrackingToken(raw);
        if (!token) {
            setStatus('QR terbaca, tetapi tidak berisi token pelacakan yang valid.');
            return;
        }
        window.location.href = `${baseUrl}/${encodeURIComponent(token)}`;
    };

    const stopCamera = () => {
        scanning = false;
        if (rafId !== null) {
            cancelAnimationFrame(rafId);
            rafId = null;
        }
        if (stream) {
            stream.getTracks().forEach((t) => t.stop());
            stream = null;
        }
        video.srcObject = null;
        panel.classList.add('hidden');
    };

    const scanLoop = async () => {
        if (!scanning) return;
        if (video.readyState === video.HAVE_ENOUGH_DATA && ctx) {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            const decoded = await decodeCanvas(canvas, ctx);
            if (decoded) {
                stopCamera();
                goToToken(decoded);
                return;
            }
        }
        rafId = requestAnimationFrame(scanLoop);
    };

    scanBtn.addEventListener('click', async () => {
        setStatus('');
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setStatus('Browser ini tidak mendukung kamera. Silakan pilih gambar QR atau masukkan token secara manual.');
            return;
        }

        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
                audio: false,
            });
            video.srcObject = stream;
            await video.play();
            panel.classList.remove('hidden');
            scanning = true;
            setStatus('Arahkan kotak QR Code ke dalam bingkai.');
            rafId = requestAnimationFrame(scanLoop);
        } catch {
            stopCamera();
            setStatus('Izin kamera ditolak atau kamera tidak tersedia. Gunakan Unggah Gambar QR atau input token.');
        }
    });

    if (stopBtn) {
        stopBtn.addEventListener('click', () => {
            stopCamera();
            setStatus('');
        });
    }

    if (fileInput) {
        fileInput.addEventListener('change', async () => {
            const file = fileInput.files?.[0];
            if (!file || !ctx) return;

            setStatus('Membaca gambar QR...');
            const img = new Image();
            const objUrl = URL.createObjectURL(file);

            img.onload = async () => {
                canvas.width = img.naturalWidth;
                canvas.height = img.naturalHeight;
                ctx.drawImage(img, 0, 0);
                URL.revokeObjectURL(objUrl);

                const decoded = await decodeCanvas(canvas, ctx);
                fileInput.value = '';
                if (!decoded) {
                    setStatus('QR Code tidak terdeteksi pada gambar tersebut.');
                    return;
                }
                goToToken(decoded);
            };

            img.onerror = () => {
                URL.revokeObjectURL(objUrl);
                fileInput.value = '';
                setStatus('Gambar tidak dapat dibaca.');
            };

            img.src = objUrl;
        });
    }

    window.addEventListener('beforeunload', stopCamera);
}
