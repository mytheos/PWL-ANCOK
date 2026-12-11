/**
 * QR e-tiket: menggambar kode pemesanan sebagai QR sungguhan supaya bisa dipindai kamera petugas gerbang.
 * Hanya kode pemesanan yang dikodekan; data pemesan tidak ikut masuk ke QR.
 */
(function () {
    'use strict';

    var host = document.getElementById('ticket-qr');
    if (!host || typeof window.qrcode !== 'function') {
        return; // tanpa pustaka (offline), tampilan teks kode di bawahnya tetap dipakai
    }

    /** Membuat QR tingkat koreksi M dan menyisipkannya sebagai SVG yang bisa diskalakan. */
    function renderQr(code) {
        var qr = window.qrcode(0, 'M');
        qr.addData(code);
        qr.make();
        host.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
        var svg = host.querySelector('svg');
        if (svg) {
            svg.setAttribute('role', 'img');
            svg.setAttribute('aria-label', 'QR kode tiket ' + code);
        }
    }

    renderQr(host.dataset.code || '');
})();
