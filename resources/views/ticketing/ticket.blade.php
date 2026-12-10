@extends('layouts.app')

@section('title', 'Tiket elektronik '.$booking['booking_code'])

@section('content')
@php
    $bookingStatus = $booking['status'] ?? 'paid';
    $statusBadge = match ($bookingStatus) {
        'paid' => ['label' => 'Lunas', 'class' => 'at-paid'],
        'pending' => ['label' => 'Menunggu bayar', 'class' => 'badge text-bg-warning'],
        'expired' => ['label' => 'Kedaluwarsa', 'class' => 'badge text-bg-danger'],
        'cancelled' => ['label' => 'Dibatalkan', 'class' => 'badge text-bg-secondary'],
        default => ['label' => ucfirst($bookingStatus), 'class' => 'badge text-bg-secondary'],
    };
@endphp
<div class="container py-5" style="max-width: 560px">
    <div class="no-print d-flex justify-content-between align-items-center mb-3">
        <a href="{{ route('ticketing.index', ['pertandingan' => $booking['match']['slug']]) }}" class="link-secondary text-decoration-none small">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke peta stadion
        </a>
        <div class="d-flex gap-2">
            @if($bookingStatus === 'pending')
                <a href="{{ route('payments.show', ['bookingCode' => $booking['booking_code']]) }}" class="btn btn-accent btn-sm">Bayar sekarang</a>
            @endif
            <button type="button" onclick="window.print()" class="btn btn-quiet btn-sm">Cetak tiket</button>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success small no-print mb-3" role="alert">{{ session('status') }}</div>
    @endif

    <article class="at-ticket">
        <header class="at-ticket-head px-4 py-4">
            <div class="d-flex justify-content-between align-items-center small">
                <span class="at-ticket-meta">Tiket elektronik</span>
                <span class="{{ $statusBadge['class'] }}">{{ $statusBadge['label'] }}</span>
            </div>
            <h1 class="h4 mt-2 mb-1">{{ $booking['match']['home_team'] }} vs {{ $booking['match']['away_team'] }}</h1>
            <p class="small mb-0 at-ticket-meta">{{ $booking['match']['kickoff_label'] }} · {{ $booking['match']['stadium_name'] }}</p>
        </header>

        <div class="p-4 d-grid gap-4">
            <div class="row g-2 text-center text-sm-start">
                <div class="col-4"><div class="at-cell"><span class="d-block small at-muted">Sektor</span><span class="at-mono fs-5">{{ $booking['sector']['code'] }}</span></div></div>
                <div class="col-4"><div class="at-cell"><span class="d-block small at-muted">Pintu</span><span class="at-mono fs-5">{{ $booking['sector']['access_gate'] }}</span></div></div>
                <div class="col-4"><div class="at-cell"><span class="d-block small at-muted">Baris</span><span class="at-mono fs-5">{{ $booking['seats'][0]['row_number'] }}</span></div></div>
            </div>

            <div>
                <span class="d-block small at-muted">{{ $booking['sector']['name'] }}</span>
                <div class="d-flex flex-wrap gap-2 mt-2">
                    @foreach($booking['seats'] as $seat)
                        <span class="at-seatcode">S{{ $booking['sector']['code'] }} · B{{ $seat['row_number'] }} · K{{ $seat['seat_number'] }}</span>
                    @endforeach
                </div>
            </div>

            <div class="at-tear pt-3 d-grid gap-2 small">
                <div class="d-flex justify-content-between"><span class="at-muted">Kode pemesanan</span><span class="at-mono">{{ $booking['booking_code'] }}</span></div>
                <div class="d-flex justify-content-between"><span class="at-muted">Pemesan</span><span>{{ $booking['buyer_name'] }}</span></div>
                <div class="d-flex justify-content-between"><span class="at-muted">Metode pembayaran</span><span>{{ $booking['payment_method'] }}</span></div>
                <div class="d-flex justify-content-between">
                    <span class="at-muted">Status check-in gate</span>
                    @if(!empty($booking['checked_in_at_label']))
                        <span class="text-success fw-medium">Sudah check-in ({{ $booking['checked_in_at_label'] }})</span>
                    @else
                        <span>Belum check-in</span>
                    @endif
                </div>
                <div class="d-flex justify-content-between pt-2 border-top fs-6">
                    <span>Total dibayar</span>
                    <span class="at-num">Rp {{ number_format($booking['total_price'], 0, ',', '.') }}</span>
                </div>
            </div>

            {{-- Pola batang dihasilkan dari hash kode pemesanan, sehingga selalu sama untuk kode yang sama --}}
            <div class="text-center">
                <div class="at-barcode" aria-hidden="true">
                    @foreach(str_split(sha1($booking['booking_code'])) as $idx => $hex)
                        @php
                            $val = hexdec($hex);
                            $w = ($val % 3) + 1;
                            $h = 28 + (($val + $idx) % 18);
                        @endphp
                        <span style="width: {{ $w * 2 }}px; height: {{ $h }}px"></span>
                    @endforeach
                </div>
                <p class="mt-2 mb-0 small at-mono at-muted">{{ $booking['booking_code'] }}</p>
            </div>
        </div>
    </article>
</div>
@endsection
