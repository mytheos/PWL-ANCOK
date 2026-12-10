@extends('layouts.app')

@section('title', 'Pembayaran Simulasi '.$booking['booking_code'])

@section('content')
@php
    $status = $booking['status'] ?? 'pending';
    $vaNumber = '8808 '.substr(preg_replace('/\D/', '', sha1($booking['booking_code'])).'000000000000', 0, 12);
    $statusMeta = match ($status) {
        'paid' => ['label' => 'Lunas', 'class' => 'text-success border-success-subtle bg-success-subtle'],
        'expired' => ['label' => 'Kedaluwarsa', 'class' => 'text-danger border-danger-subtle bg-danger-subtle'],
        'cancelled' => ['label' => 'Dibatalkan', 'class' => 'text-secondary border-secondary-subtle bg-secondary-subtle'],
        default => ['label' => 'Menunggu pembayaran', 'class' => 'text-warning-emphasis border-warning-subtle bg-warning-subtle'],
    };
@endphp

<div class="container py-5" style="max-width: 720px">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="{{ route('bookings.index') }}" class="link-secondary text-decoration-none small">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke riwayat tiket
        </a>
        <span class="at-mono small at-text-2">{{ $booking['booking_code'] }}</span>
    </div>

    @if(session('status'))
        <div class="alert alert-success small mb-3" role="alert">{{ session('status') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger small mb-3" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="at-card p-4 p-sm-5 d-grid gap-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 pb-3 border-bottom">
            <div>
                <span class="badge border rounded-pill px-3 py-1 fw-medium {{ $statusMeta['class'] }}">{{ $statusMeta['label'] }}</span>
                <h1 class="h4 mt-2 mb-1">{{ $booking['match']['home_team'] }} vs {{ $booking['match']['away_team'] }}</h1>
                <p class="small at-text-2 mb-0">{{ $booking['match']['kickoff_label'] }} · {{ $booking['match']['stadium_name'] }}</p>
            </div>
            @if($status === 'pending')
                <div class="text-sm-end">
                    <span class="d-block small at-text-2">Sisa waktu kunci kursi</span>
                    <span id="payment-countdown" class="at-mono fs-4 fw-semibold at-accent" data-expires-at="{{ $booking['expires_at'] ?? '' }}">15:00</span>
                </div>
            @endif
        </div>

        <div class="row g-3">
            <div class="col-sm-4">
                <div class="at-summary p-3 h-100">
                    <span class="d-block small at-text-2">Sektor</span>
                    <span class="at-mono fs-5">{{ $booking['sector']['code'] }}</span>
                    <span class="d-block small at-text-2 mt-1">{{ $booking['sector']['name'] }}</span>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="at-summary p-3 h-100">
                    <span class="d-block small at-text-2">Pintu & Baris</span>
                    <span class="at-mono fs-5">{{ $booking['sector']['access_gate'] }} · B{{ $booking['seats'][0]['row_number'] }}</span>
                    <span class="d-block small at-text-2 mt-1">{{ count($booking['seats']) }} kursi</span>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="at-summary p-3 h-100">
                    <span class="d-block small at-text-2">Total Tagihan</span>
                    <span class="at-num fs-5 fw-semibold">Rp {{ number_format($booking['total_price'], 0, ',', '.') }}</span>
                    <span class="d-block small at-text-2 mt-1">Termasuk biaya layanan Rp 10.000</span>
                </div>
            </div>
        </div>

        <div>
            <span class="d-block small at-text-2 mb-2">Kursi yang dikunci</span>
            <div class="d-flex flex-wrap gap-2">
                @foreach($booking['seats'] as $seat)
                    <span class="at-seatcode">S{{ $booking['sector']['code'] }} · B{{ $seat['row_number'] }} · K{{ $seat['seat_number'] }}</span>
                @endforeach
            </div>
        </div>

        @if($status === 'pending')
            <form method="POST" action="{{ route('payments.confirm', ['bookingCode' => $booking['booking_code']]) }}" class="d-grid gap-3 pt-2 border-top">
                @csrf

                <div>
                    <label for="sim_payment_method" class="form-label small fw-medium mb-1">Pilih kanal pembayaran simulasi</label>
                    <select id="sim_payment_method" name="payment_method" class="form-select at-form-control">
                        @foreach(['Virtual Account', 'QRIS', 'Transfer Bank Virtual', 'Dompet Digital', 'Kartu Debit atau Kredit'] as $method)
                            <option value="{{ $method }}" @selected(($booking['payment_method'] ?? '') === $method)>{{ $method }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="at-summary p-3 d-grid gap-2 small">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="at-text-2">Nomor Virtual Account simulasi</span>
                        <span class="at-mono fw-semibold">{{ $vaNumber }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="at-text-2">Referensi QRIS simulasi</span>
                        <span class="at-mono">QRIS-{{ $booking['booking_code'] }}</span>
                    </div>
                    <p class="mb-0 at-text-2">
                        Mode simulasi perkuliahan: tidak ada transaksi uang asli. Klik tombol konfirmasi di bawah untuk menyelesaikan pembayaran dan menerbitkan e-tiket lunas.
                    </p>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" id="btn-confirm-payment" class="btn btn-accent flex-grow-1 py-2">
                        <i class="bi bi-check2-circle me-1"></i>Konfirmasi Pembayaran Simulasi
                    </button>
                </div>
            </form>

            <form method="POST" action="{{ route('payments.cancel', ['bookingCode' => $booking['booking_code']]) }}" class="d-flex justify-content-between align-items-center pt-1">
                @csrf
                <span class="small at-text-2">Ingin ganti kursi? Batalkan agar kursi langsung terbuka kembali.</span>
                <button type="submit" class="btn btn-quiet btn-sm">Batalkan Pesanan</button>
            </form>
        @elseif($status === 'paid')
            <div class="at-summary p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <p class="mb-0 fw-medium">Pembayaran sudah lunas</p>
                    <p class="small at-text-2 mb-0">Dibayar pada {{ $booking['paid_at_label'] ?? $booking['created_at_label'] }}</p>
                </div>
                <a href="{{ route('bookings.show', ['bookingCode' => $booking['booking_code']]) }}" class="btn btn-accent">
                    Buka E-Tiket
                </a>
            </div>
        @else
            <div class="at-summary p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <p class="mb-0 fw-medium">Pemesanan tidak aktif ({{ $statusMeta['label'] }})</p>
                    <p class="small at-text-2 mb-0">Kuncian kursi telah dilepaskan. Silakan buat pemesanan baru dari peta stadion.</p>
                </div>
                <a href="{{ route('ticketing.stadium', ['pertandingan' => $booking['match']['slug']]) }}" class="btn btn-accent">
                    Pilih Kursi Lagi
                </a>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
@if(($booking['status'] ?? 'pending') === 'pending')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('payment-countdown');
    const confirmBtn = document.getElementById('btn-confirm-payment');
    if (!el || !el.dataset.expiresAt) return;

    const deadline = new Date(el.dataset.expiresAt).getTime();
    if (Number.isNaN(deadline)) return;

    const tick = () => {
        const diffSec = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
        const min = String(Math.floor(diffSec / 60)).padStart(2, '0');
        const sec = String(diffSec % 60).padStart(2, '0');
        el.textContent = `${min}:${sec}`;

        if (diffSec <= 0) {
            el.classList.remove('at-accent');
            el.classList.add('text-danger');
            if (confirmBtn) {
                confirmBtn.disabled = true;
                confirmBtn.textContent = 'Waktu pembayaran habis';
            }
            clearInterval(timer);
        }
    };

    tick();
    const timer = setInterval(tick, 1000);
});
</script>
@endif
@endpush
