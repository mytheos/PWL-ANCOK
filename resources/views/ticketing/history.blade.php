@extends('layouts.app')

@section('title', 'Riwayat tiket — ArenaTiket')
@section('bookings_count', (string) count($bookings))

@section('content')
<div class="container py-5" style="max-width: 880px">
    <div class="d-flex justify-content-between align-items-end gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Riwayat tiket</h1>
            <p class="small at-text-2 mb-0">Tiket yang sudah diterbitkan pada sesi atau basis data ini</p>
        </div>
        <a href="{{ route('ticketing.index') }}" class="btn btn-quiet btn-sm flex-shrink-0">Pesan kursi lagi</a>
    </div>

    @if($bookings === [])
        <div class="at-card p-5 text-center">
            <p class="mb-1">Belum ada tiket</p>
            <p class="small at-text-2">Pilih sektor di peta, lihat pandangan 3D, lalu pesan</p>
            <a href="{{ route('ticketing.index') }}" class="btn btn-accent mt-2">Buka peta stadion</a>
        </div>
    @else
        <div class="d-grid gap-2">
            @foreach($bookings as $item)
                <a href="{{ route('bookings.show', ['bookingCode' => $item['booking_code']]) }}" class="at-row-link">
                    <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2">
                        <div>
                            <span class="at-mono small at-accent">{{ $item['booking_code'] }}</span>
                            <h2 class="h6 mt-1 mb-0">{{ $item['match']['home_team'] }} vs {{ $item['match']['away_team'] }}</h2>
                        </div>
                        <span class="at-num">Rp {{ number_format($item['total_price'], 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mt-2 small at-text-2">
                        <span>{{ $item['sector']['name'] }}</span>
                        <span>Pintu {{ $item['sector']['access_gate'] }}</span>
                        @foreach($item['seats'] as $seat)
                            <span class="at-seatcode">S{{ $item['sector']['code'] }} · B{{ $seat['row_number'] }} · K{{ $seat['seat_number'] }}</span>
                        @endforeach
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
