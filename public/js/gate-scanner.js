/** Pemindaian QR untuk pertandingan yang dipilih. */
(function () {
    'use strict';

    document.getElementById('gate-result')?.focus();
    const form = document.getElementById('scan-form');
    if (!form) { return; }

    const openBtn = document.getElementById('scan-open');
    const closeBtn = document.getElementById('scan-close');
    const galleryBtn = document.getElementById('scan-gallery');
    const imageInput = document.getElementById('scan-image');
    const panel = document.getElementById('scan-panel');
    const video = document.getElementById('scan-video');
    const status = document.getElementById('scan-status');
    const codeInput = form.elements.namedItem('booking_code');
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    let detector = null;
    try {
        if ('BarcodeDetector' in window) {
            detector = new window.BarcodeDetector({ formats: ['qr_code'] });
        }
    } catch {
        // jsQR masih bisa membaca gambar ketika detektor bawaan tidak tersedia.
    }

    let stream = null;
    let frame = 0;
    let generation = 0;

    function say(message, error = false) {
        status.textContent = message;
        status.classList.toggle('text-danger', error);
    }

    if (!detector && (!ctx || typeof window.jsQR !== 'function')) {
        say('Pemindai QR tidak tersedia. Pilih tiket dari daftar.', true);
        return;
    }

    function stop() {
        generation += 1;
        cancelAnimationFrame(frame);
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;
        video.srcObject = null;
        panel.hidden = true;
        openBtn.setAttribute('aria-expanded', 'false');
    }

    async function readQr(source, width, height, maxDimension) {
        if (detector) {
            try {
                const [result] = await detector.detect(source);
                if (result) { return result.rawValue; }
            } catch {
                // Coba jsQR bila browser gagal membaca dengan detektor bawaan.
            }
        }

        if (!ctx || typeof window.jsQR !== 'function') { return ''; }
        const scale = Math.min(1, maxDimension / Math.max(width, height));
        canvas.width = Math.max(1, Math.round(width * scale));
        canvas.height = Math.max(1, Math.round(height * scale));
        ctx.drawImage(source, 0, 0, canvas.width, canvas.height);
        const pixels = ctx.getImageData(0, 0, canvas.width, canvas.height);
        return window.jsQR(pixels.data, canvas.width, canvas.height)?.data ?? '';
    }

    function submitCode(raw) {
        const code = raw.trim().toUpperCase();
        if (!/^TKT-[A-Z0-9]{4,10}$/.test(code)) {
            say('QR terbaca, tetapi bukan kode tiket ticketqu.', true);
            return false;
        }

        stop();
        codeInput.value = code;
        form.requestSubmit();
        return true;
    }

    async function scanFrame(attempt) {
        if (!stream || attempt !== generation) { return; }
        if (video.readyState >= 2 && video.videoWidth > 0) {
            let code = '';
            try {
                code = await readQr(video, video.videoWidth, video.videoHeight, 640);
            } catch {
                // Lanjutkan bila frame ini belum bisa dibaca.
            }
            if (attempt !== generation) { return; }
            if (code && submitCode(code)) { return; }
        }
        frame = requestAnimationFrame(() => scanFrame(attempt));
    }

    async function start() {
        if (!navigator.mediaDevices?.getUserMedia) {
            say('Kamera tidak tersedia. Gunakan galeri atau pilih tiket dari daftar.', true);
            return;
        }

        stop();
        const attempt = generation;
        panel.hidden = false;
        openBtn.setAttribute('aria-expanded', 'true');
        say('Membuka kamera…');

        try {
            const camera = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
                audio: false,
            });
            if (attempt !== generation) {
                camera.getTracks().forEach((track) => track.stop());
                return;
            }

            stream = camera;
            video.srcObject = stream;
            await video.play();
            if (attempt !== generation) { return; }
            say('Arahkan kamera ke QR di e-tiket penonton.');
            frame = requestAnimationFrame(() => scanFrame(attempt));
        } catch (error) {
            if (attempt !== generation) { return; }
            stop();
            const reason = error.name === 'NotAllowedError' ? 'Izin kamera ditolak.' : 'Kamera tidak bisa dibuka.';
            say(`${reason} Gunakan galeri atau pilih tiket dari daftar.`, true);
        }
    }

    async function scanImage(file) {
        stop();
        const attempt = generation;
        const url = URL.createObjectURL(file);
        const image = new Image();
        say('Membaca QR dari gambar…');

        try {
            image.src = url;
            await image.decode();
            const code = await readQr(image, image.naturalWidth, image.naturalHeight, 1600);
            if (attempt !== generation) { return; }
            if (code) {
                submitCode(code);
            } else {
                say('QR tiket tidak ditemukan. Pilih gambar yang lebih jelas atau pilih tiket dari daftar.', true);
            }
        } catch {
            if (attempt === generation) {
                say('Gambar tidak bisa dibaca. Pilih gambar lain atau pilih tiket dari daftar.', true);
            }
        } finally {
            URL.revokeObjectURL(url);
        }
    }

    function closeCamera() {
        if (panel.contains(document.activeElement)) { openBtn.focus(); }
        stop();
        say('');
    }

    openBtn.addEventListener('click', () => { if (panel.hidden) { start(); } else { closeCamera(); } });
    closeBtn.addEventListener('click', closeCamera);
    galleryBtn.addEventListener('click', () => imageInput.click());
    imageInput.addEventListener('change', () => {
        const [file] = imageInput.files;
        imageInput.value = '';
        if (file) { scanImage(file); }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) { closeCamera(); }
    });
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && !panel.hidden) { closeCamera(); }
    });
    window.addEventListener('pagehide', stop);
    document.getElementById('scan-options').classList.replace('d-none', 'd-flex');
})();
