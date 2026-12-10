@extends('layouts.admin')

@section('title', 'Dasbor Admin - ArenaTiket')

@section('admin_heading', 'Dasbor Pengelola Stadion')
@section('admin_subtitle', 'Penjualan, okupansi, dan check-in.')

@section('admin_content')
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="at-card p-3 p-sm-4 h-100">
                <span class="d-block small at-text-2">Total pendapatan lunas</span>
                <span class="fs-4 fw-semibold at-num d-block mt-1">Rp {{ number_format($metrics['total_revenue'], 0, ',', '.') }}</span>
                <span class="small at-text-2">{{ $metrics['paid_bookings_count'] }} transaksi lunas</span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="at-card p-3 p-sm-4 h-100">
                <span class="d-block small at-text-2">Kursi terjual</span>
                <span class="fs-4 fw-semibold at-num d-block mt-1">{{ $metrics['sold_seats_count'] }}</span>
                <span class="small at-text-2">{{ $metrics['pending_bookings_count'] }} pesanan menunggu bayar</span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="at-card p-3 p-sm-4 h-100">
                <span class="d-block small at-text-2">Okupansi total jadwal</span>
                <span class="fs-4 fw-semibold at-num d-block mt-1">{{ number_format($metrics['overall_occupancy_percent'], 1) }}%</span>
                <span class="small at-text-2">Kapasitas {{ number_format($metrics['stadium_capacity'], 0, ',', '.') }} kursi / laga</span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="at-card p-3 p-sm-4 h-100">
                <span class="d-block small at-text-2">Check-in pintu masuk</span>
                <span class="fs-4 fw-semibold at-num d-block mt-1">{{ $metrics['checked_in_count'] }}</span>
                <span class="small at-text-2">Dari {{ $metrics['matches_count'] }} jadwal pertandingan</span>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="at-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h2 class="h6 mb-0">Jadwal Pertandingan</h2>
                        <span class="small at-text-2">Ringkasan penjualan dan status laga</span>
                    </div>
                    <a href="{{ route('admin.matches.create') }}" class="btn btn-accent btn-sm">
                        <i class="bi bi-plus-lg me-1"></i>Tambah Jadwal
                    </a>
                </div>

                @if($matches->isEmpty())
                    <p class="small at-text-2 mb-0">Belum ada jadwal pertandingan terdaftar.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead>
                                <tr class="at-text-2">
                                    <th>Pertandingan</th>
                                    <th>Status</th>
                                    <th class="text-end">Kursi Aktif</th>
                                    <th class="text-end">Pendapatan</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($matches as $match)
                                    @php
                                        $matchBadge = match ($match->status) {
                                            'upcoming' => ['label' => 'Akan Datang', 'class' => 'text-bg-primary'],
                                            'ongoing' => ['label' => 'Berlangsung', 'class' => 'text-bg-success'],
                                            'finished' => ['label' => 'Selesai', 'class' => 'text-bg-secondary'],
                                            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'text-bg-danger'],
                                            default => ['label' => ucfirst($match->status), 'class' => 'text-bg-secondary'],
                                        };
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="fw-medium">
                                                {{ $match->home_team }} vs {{ $match->away_team }}
                                                @if($match->is_featured)
                                                    <span class="badge text-bg-warning ms-1">Utama</span>
                                                @endif
                                            </div>
                                            <div class="at-text-2">{{ $match->kickoff_label }}</div>
                                        </td>
                                        <td><span class="badge {{ $matchBadge['class'] }}">{{ $matchBadge['label'] }}</span></td>
                                        <td class="text-end at-num">{{ $match->active_booked_seats_count }}</td>
                                        <td class="text-end at-num">Rp {{ number_format((int) ($match->paid_revenue ?? 0), 0, ',', '.') }}</td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.matches.edit', $match) }}" class="btn btn-quiet btn-sm">Edit</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-lg-5">
            <div class="at-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h2 class="h6 mb-0">Okupansi Sektor</h2>
                        <span class="small at-text-2">
                            @if($featuredMatch)
                                {{ $featuredMatch->home_short }} vs {{ $featuredMatch->away_short }}
                            @else
                                Belum ada laga
                            @endif
                        </span>
                    </div>
                    <a href="{{ route('admin.bookings.index') }}" class="btn btn-quiet btn-sm">Semua Pesanan</a>
                </div>

                @if($sectorOccupancy === [])
                    <p class="small at-text-2 mb-0">Belum ada data sektor untuk ditampilkan.</p>
                @else
                    <div class="d-grid gap-2">
                        @foreach($sectorOccupancy as $sector)
                            <div>
                                <div class="d-flex justify-content-between small mb-1">
                                    <span><span class="at-mono">S{{ $sector['code'] }}</span> · {{ $sector['tribune'] }}</span>
                                    <span class="at-num at-text-2">{{ $sector['occupied'] }}/{{ $sector['capacity'] }} ({{ $sector['percent'] }}%)</span>
                                </div>
                                <div class="progress" style="height: 6px" role="progressbar" aria-valuenow="{{ $sector['percent'] }}" aria-valuemin="0" aria-valuemax="100">
                                    <div class="progress-bar bg-warning" style="width: {{ min(100, $sector['percent']) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="at-card p-4 mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h6 mb-0">Transaksi Terbaru</h2>
            <a href="{{ route('admin.bookings.index') }}" class="btn btn-quiet btn-sm">Buka Filter Lengkap</a>
        </div>

        @if($recentBookings->isEmpty())
            <p class="small at-text-2 mb-0">Belum ada transaksi pemesanan tiket.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 small">
                    <thead>
                        <tr class="at-text-2">
                            <th>Kode</th>
                            <th>Pemesan</th>
                            <th>Pertandingan</th>
                            <th>Kursi</th>
                            <th class="text-end">Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentBookings as $booking)
                            @php
                                $bBadge = match ($booking->status) {
                                    'paid' => ['label' => 'Lunas', 'class' => 'text-bg-success'],
                                    'pending' => ['label' => 'Menunggu', 'class' => 'text-bg-warning'],
                                    'expired' => ['label' => 'Kedaluwarsa', 'class' => 'text-bg-danger'],
                                    default => ['label' => 'Dibatalkan', 'class' => 'text-bg-secondary'],
                                };
                            @endphp
                            <tr>
                                <td class="at-mono fw-medium">{{ $booking->booking_code }}</td>
                                <td>{{ $booking->user?->name ?? '-' }}</td>
                                <td>{{ $booking->match ? $booking->match->home_short.' vs '.$booking->match->away_short : '-' }}</td>
                                <td class="at-num">{{ $booking->seats->count() }} kursi</td>
                                <td class="text-end at-num">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</td>
                                <td><span class="badge {{ $bBadge['class'] }}">{{ $bBadge['label'] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
