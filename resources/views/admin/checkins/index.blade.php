@extends('layouts.admin')

@section('title', 'Riwayat Check-in - Admin ArenaTiket')

@section('admin_heading', 'Riwayat Check-in Gerbang')
@section('admin_subtitle', 'Setiap pemindaian tiket oleh petugas, termasuk yang ditolak.')

@section('admin_content')
    <div class="at-card p-3 p-sm-4 mb-4">
        <div class="d-flex flex-wrap gap-2 mb-3">
            @php
                $tabs = [
                    'all' => 'Semua',
                    'valid' => 'Lolos',
                    'already_used' => 'Sudah dipakai',
                    'invalid' => 'Tidak valid',
                ];
            @endphp
            @foreach($tabs as $key => $label)
                <a
                    href="{{ route('admin.checkins.index', array_filter(['status' => $key === 'all' ? null : $key, 'match_id' => $matchFilter, 'q' => $search !== '' ? $search : null])) }}"
                    class="btn btn-sm {{ $statusFilter === $key ? 'btn-accent' : 'btn-quiet' }}"
                >
                    {{ $label }} <span class="at-count ms-1">{{ $statusCounts[$key] }}</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.checkins.index') }}" class="row g-2 align-items-end">
            @if($statusFilter !== 'all')
                <input type="hidden" name="status" value="{{ $statusFilter }}">
            @endif
            <div class="col-md-5">
                <label for="filter_q" class="form-label small mb-1">Cari kode tiket atau nama petugas</label>
                <input type="text" id="filter_q" name="q" value="{{ $search }}" class="form-control form-control-sm at-form-control" placeholder="TKT-XXXXXX atau nama petugas">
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
                <a href="{{ route('admin.checkins.index') }}" class="btn btn-quiet btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="at-card p-4">
        @if($logs->isEmpty())
            <p class="small at-text-2 mb-0">Tidak ada pemindaian yang sesuai filter.</p>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0 small">
                    <thead>
                        <tr class="at-text-2">
                            <th>Waktu</th>
                            <th>Kode</th>
                            <th>Status</th>
                            <th>Pertandingan &amp; Kursi</th>
                            <th>Petugas</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($logs as $log)
                            @php
                                $badge = match ($log->status) {
                                    'valid' => ['label' => 'Lolos', 'class' => 'text-bg-success'],
                                    'already_used' => ['label' => 'Sudah dipakai', 'class' => 'text-bg-warning'],
                                    default => ['label' => 'Tidak valid', 'class' => 'text-bg-danger'],
                                };
                                $sector = $log->booking?->seats->first()?->sector;
                            @endphp
                            <tr>
                                <td class="at-mono text-nowrap">{{ $log->scanned_at?->format('d M H:i:s') }}</td>
                                <td class="at-mono fw-medium">{{ $log->scanned_code }}</td>
                                <td><span class="badge {{ $badge['class'] }}">{{ $badge['label'] }}</span></td>
                                <td>
                                    @if($log->booking?->match)
                                        <div>{{ $log->booking->match->home_short }} vs {{ $log->booking->match->away_short }}</div>
                                        @php
                                            $detail = $log->booking->seats->count().' kursi';
                                            if ($sector) { $detail .= ' · Sektor '.$sector->code; }
                                            if ($log->booking->user) { $detail .= ' · '.$log->booking->user->name; }
                                        @endphp
                                        <div class="at-text-2">{{ $detail }}</div>
                                    @else
                                        <span class="at-text-2">Kode tidak dikenal</span>
                                    @endif
                                </td>
                                <td>{{ $log->officer?->name ?? '-' }}</td>
                                <td class="at-text-2">{{ $log->notes }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
@endsection
