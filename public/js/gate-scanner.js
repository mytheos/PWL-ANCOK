/**
 * Pemindai kamera untuk petugas gerbang: membaca QR e-tiket, mengisi kolom kode, lalu mengirim form validasi.
 * Memakai BarcodeDetector bila browser punya, jika tidak jatuh ke jsQR. Kamera hanya jalan saat panel dibuka.
 */
(function () {
    'use strict';

    var openBtn = document.getElementById('scan-open');
    var closeBtn = document.getElementById('scan-close');
    var panel = document.getElementById('scan-panel');
    var video = document.getElementById('scan-video');
    var status = document.getElementById('scan-status');
    var input = document.getElementById('booking_code');
    if (!openBtn || !panel || !video || !input) { return; }

    var form = input.form;
    var CODE_PATTERN = /^TKT-[A-Z0-9]{4,10}$/;
    var stream = null;
    var rafId = 0;
    var canvas = document.createElement('canvas');
    var ctx = canvas.getContext('2d', { willReadFrequently: true });
    var detector = ('BarcodeDetector' in window) ? new window.BarcodeDetector({ formats: ['qr_code'] }) : null;
    var lastRejected = '';

    /** Menampilkan pesan singkat di bawah video; alert=true untuk pesan galat. */
    function say(text, alert) {
        status.textContent = text;
        status.classList.toggle('text-danger', Boolean(alert));
    }

    /** Mematikan kamera dan menyembunyikan panel agar lampu kamera tidak menyala sia-sia. */
    function stop() {
        cancelAnimationFrame(rafId);
        if (stream) {
            stream.getTracks().forEach(function (t) { t.stop(); });
            stream = null;
        }
        video.srcObject = null;
        panel.hidden = true;
        openBtn.setAttribute('aria-expanded', 'false');
    }

    /** Menerima hasil baca: kode tiket valid mengisi form dan mengirimnya, selain itu diabaikan dengan pesan. */
    function handle(raw) {
        var code = String(raw || '').trim().toUpperCase();
        if (CODE_PATTERN.test(code)) {
            input.value = code;
            stop();
            form.requestSubmit();
            return true;
        }
        if (code && code !== lastRejected) {
            lastRejected = code;
            say('QR terbaca, tetapi bukan kode tiket ArenaTiket.', true);
        }
        return false;
    }

    /** Membaca satu frame video; berhenti memindai begitu ada kode tiket yang cocok. */
    async function tick() {
        if (!stream) { return; }
        if (video.readyState >= 2 && video.videoWidth > 0) {
            try {
                if (detector) {
                    var found = await detector.detect(video);
                    if (found.length && handle(found[0].rawValue)) { return; }
                } else if (typeof window.jsQR === 'function') {
                    var w = Math.min(video.videoWidth, 640);
                    var h = Math.round(video.videoHeight * (w / video.videoWidth));
                    canvas.width = w;
                    canvas.height = h;
                    ctx.drawImage(video, 0, 0, w, h);
                    var hit = window.jsQR(ctx.getImageData(0, 0, w, h).data, w, h, { inversionAttempts: 'dontInvert' });
                    if (hit && handle(hit.data)) { return; }
                }
            } catch (e) { /* frame gagal dibaca: coba lagi di frame berikutnya */ }
        }
        rafId = requestAnimationFrame(tick);
    }

    /** Menerjemahkan galat kamera ke pesan yang bisa ditindaklanjuti petugas. */
    function explain(err) {
        if (!window.isSecureContext) { return 'Kamera hanya bisa dipakai lewat HTTPS atau localhost. Ketik kode secara manual.'; }
        switch (err && err.name) {
            case 'NotAllowedError': return 'Izin kamera ditolak. Izinkan kamera di pengaturan browser, atau ketik kode secara manual.';
            case 'NotFoundError': return 'Kamera tidak ditemukan di perangkat ini. Ketik kode secara manual.';
            case 'NotReadableError': return 'Kamera sedang dipakai aplikasi lain.';
            default: return 'Kamera tidak bisa dibuka. Ketik kode secara manual.';
        }
    }

    /** Membuka panel, meminta kamera belakang, lalu mulai memindai. */
    async function start() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            panel.hidden = false;
            say('Browser ini tidak mendukung akses kamera. Ketik kode secara manual.', true);
            return;
        }
        lastRejected = '';
        panel.hidden = false;
        openBtn.setAttribute('aria-expanded', 'true');
        say('Membuka kamera…', false);
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
            video.srcObject = stream;
            await video.play();
            say('Arahkan kamera ke QR di e-tiket penonton.', false);
            rafId = requestAnimationFrame(tick);
        } catch (err) {
            stop();
            panel.hidden = false;
            say(explain(err), true);
        }
    }

    openBtn.addEventListener('click', function () { if (stream) { stop(); } else { start(); } });
    closeBtn.addEventListener('click', stop);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && stream) { stop(); } });
    document.addEventListener('visibilitychange', function () { if (document.hidden && stream) { stop(); } });
    window.addEventListener('pagehide', stop);
})();
