@extends('layouts.admin')

@section('title', 'Daftar Pemesanan - Admin ArenaTiket')

@section('admin_heading', 'Daftar Seluruh Pemesanan')
@section('admin_subtitle', 'Transaksi dan status tiket suporter.')

@section('admin_content')
    <div class="at-card p-3 p-sm-4 mb-4">
        <div class="d-flex flex-wrap gap-2 mb-3">
            @php
                $tabs = [
                    'all' => 'Semua',
                    'paid' => 'Lunas',
                    'pending' => 'Menunggu Bayar',
                    'expired' => 'Kedaluwarsa',
                    'cancelled' => 'Dibatalkan',
                ];
            @endphp
            @foreach($tabs as $key => $label)
                <a
                    href="{{ route('admin.bookings.index', array_filter(['status' => $key === 'all' ? null : $key, 'match_id' => $matchFilter, 'q' => $search !== '' ? $search : null])) }}"
                    class="btn btn-sm {{ $statusFilter === $key ? 'btn-accent' : 'btn-quiet' }}"
                >
                    {{ $label }} <span class="at-count ms-1">{{ $statusCounts[$key] }}</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.bookings.index') }}" class="row g-2 align-items-end">
            @if($statusFilter !== 'all')
                <input type="hidden" name="status" value="{{ $statusFilter }}">
            @endif
            <div class="col-md-5">
                <label for="filter_q" class="form-label small mb-1">Cari kode booking, nama, atau surel</label>
                <input type="text" id="filter_q" name="q" value="{{ $search }}" class="form-control form-control-sm at-form-control" placeholder="TKT-XXXXXX atau nama pembeli">
            </div>
            <div class="col-md-5">
                <label for="filter_match_id" class="form-label small mb-1">Pertandingan</label>
                <select id="filter_match_id" name="match_id" class="form-select form-select-sm at-form-control">
                    <option value="">Semua pertandingan</option>
                    @foreach($matches as $match)
                        <option value="{{ $match->id }}" @selected($matchFilter === $match->id)>
                            {{ $match->home_team }} vs {{ $match->away_team }} ({{ $match->kickoff_label }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-accent btn-sm flex-grow-1">Terapkan</button>
                <a href="{{ route('admin.bookings.index') }}" class="btn btn-quiet btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="at-card p-4">
        @if($bookings->isEmpty())
            <p class="small at-text-2 mb-0">Tidak ada transaksi pemesanan yang sesuai filter.</p>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0 small">
                    <thead>
                        <tr class="at-text-2">
                            <th>Kode &amp; Waktu</th>
                            <th>Pemesan</th>
                            <th>Pertandingan</th>
                            <th>Kursi</th>
                            <th>Pembayaran</th>
                            <th class="text-end">Total</th>
                            <th>Status</th>
                            <th>Check-in</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($bookings as $booking)
                            @php
                                $bBadge = match ($booking->status) {
                                    'paid' => ['label' => 'Lunas', 'class' => 'text-bg-success'],
                                    'pending' => ['label' => 'Menunggu Bayar', 'class' => 'text-bg-warning'],
                                    'expired' => ['label' => 'Kedaluwarsa', 'class' => 'text-bg-danger'],
                                    default => ['label' => 'Dibatalkan', 'class' => 'text-bg-secondary'],
                                };
                            @endphp
                            <tr>
                                <td>
                                    <div class="at-mono fw-semibold">{{ $booking->booking_code }}</div>
                                    <div class="at-text-3">{{ $booking->created_at?->format('d M Y H:i') }}</div>
                                </td>
                                <td>
                                    <div>{{ $booking->user?->name ?? '-' }}</div>
                                    <div class="at-text-2">{{ $booking->user?->email ?? '-' }}</div>
                                </td>
                                <td>
                                    @if($booking->match)
                                        <div class="fw-medium">{{ $booking->match->home_short }} vs {{ $booking->match->away_short }}</div>
                                        <div class="at-text-2">{{ $booking->match->kickoff_label }}</div>
                                    @else
                                        <span class="at-text-2">-</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach($booking->seats as $seat)
                                            <span class="at-seatcode">S{{ $seat->sector?->code ?? '00' }} · B{{ $seat->row_label }} · K{{ $seat->seat_number }}</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td>{{ $booking->payment_method ?? '-' }}</td>
                                <td class="text-end at-num fw-medium">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</td>
                                <td><span class="badge {{ $bBadge['class'] }}">{{ $bBadge['label'] }}</span></td>
                                <td>
                                    @if($booking->checked_in_at !== null)
                                        <span class="text-success fw-medium">{{ $booking->checked_in_at->format('d M H:i') }}</span>
                                    @else
                                        <span class="at-text-2">Belum</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $bookings->links() }}
            </div>
        @endif
    </div>
@endsection
