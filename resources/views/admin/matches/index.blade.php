@extends('layouts.admin')

@section('title', 'Kelola Jadwal Pertandingan - Admin ArenaTiket')

@section('admin_heading', 'Kelola Jadwal & Harga Sektor')
@section('admin_subtitle', 'Atur jadwal dan tarif per sektor.')

@section('admin_content')
    @if(session('status'))
        <div class="alert alert-success small mb-3" role="alert">{{ session('status') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger small mb-3" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="at-card p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 class="h6 mb-0">Daftar Pertandingan ({{ $matches->count() }})</h2>
                <span class="small at-text-2">Perubahan harga langsung terlihat di halaman suporter; tiket yang sudah terjual tetap menyimpan harga lama.</span>
            </div>
            <a href="{{ route('admin.matches.create') }}" class="btn btn-accent btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Tambah Pertandingan
            </a>
        </div>

        @if($matches->isEmpty())
            <p class="small at-text-2 mb-0">Belum ada jadwal pertandingan.</p>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0 small">
                    <thead>
                        <tr class="at-text-2">
                            <th>Pertandingan</th>
                            <th>Kompetisi &amp; Stadion</th>
                            <th>Jadwal Kickoff</th>
                            <th>Rentang Harga</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Pemesanan</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($matches as $match)
                            @php
                                $prices = $match->sectorPrices->pluck('price');
                                $minPrice = $prices->min();
                                $maxPrice = $prices->max();
                                $statusBadge = match ($match->status) {
                                    'upcoming' => ['label' => 'Akan Datang', 'class' => 'text-bg-primary'],
                                    'ongoing' => ['label' => 'Berlangsung', 'class' => 'text-bg-success'],
                                    'finished' => ['label' => 'Selesai', 'class' => 'text-bg-secondary'],
                                    'cancelled' => ['label' => 'Dibatalkan', 'class' => 'text-bg-danger'],
                                    default => ['label' => ucfirst($match->status), 'class' => 'text-bg-secondary'],
                                };
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge border text-white" style="background-color: {{ $match->home_color }}">{{ $match->home_short }}</span>
                                        <span class="fw-medium">{{ $match->home_team }} vs {{ $match->away_team }}</span>
                                        <span class="badge border text-white" style="background-color: {{ $match->away_color }}">{{ $match->away_short }}</span>
                                        @if($match->is_featured)
                                            <span class="badge text-bg-warning">Utama</span>
                                        @endif
                                    </div>
                                    <div class="at-mono at-text-3 mt-1">{{ $match->slug }}</div>
                                </td>
                                <td>
                                    <div>{{ $match->competition }}</div>
                                    <div class="at-text-2">{{ $match->stadium_name }}, {{ $match->city }}</div>
                                </td>
                                <td>
                                    <div>{{ $match->kickoff_label }}</div>
                                    <div class="at-mono at-text-3">{{ $match->kickoff_at?->format('Y-m-d H:i') }}</div>
                                </td>
                                <td class="at-num text-nowrap">
                                    @if($minPrice !== null && $maxPrice !== null)
                                        Rp {{ number_format($minPrice, 0, ',', '.') }} - Rp {{ number_format($maxPrice, 0, ',', '.') }}
                                    @else
                                        <span class="at-text-2">Tarif dasar</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $statusBadge['class'] }}">{{ $statusBadge['label'] }}</span>
                                </td>
                                <td class="text-end at-num">
                                    <div>{{ $match->paid_bookings_count }} lunas / {{ $match->bookings_count }} total</div>
                                    <div class="at-text-2">{{ $match->active_booked_seats_count }} kursi terkunci</div>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('ticketing.stadium', ['pertandingan' => $match->slug]) }}" class="btn btn-quiet btn-sm" aria-label="Pratinjau stadion {{ $match->home_team }} vs {{ $match->away_team }}">Pratinjau</a>
                                        <a href="{{ route('admin.matches.edit', $match) }}" class="btn btn-quiet btn-sm">Edit &amp; Harga</a>
                                        <form method="POST" action="{{ route('admin.matches.destroy', $match) }}" class="m-0" onsubmit="return confirm('Hapus jadwal pertandingan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm" @disabled($match->bookings_count > 0) title="{{ $match->bookings_count > 0 ? 'Sudah memiliki pemesanan, tidak bisa dihapus' : 'Hapus jadwal' }}">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
