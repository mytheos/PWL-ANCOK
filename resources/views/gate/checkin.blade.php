@extends('layouts.app')

@section('title', 'Gate Check-in Petugas - ArenaTiket')

@section('content')
@php
    $result = session('checkin_result');
@endphp

<div class="container py-4 py-md-5" style="max-width: 960px">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <span class="at-tag at-tag--on mb-2">Petugas Gate</span>
            <h1 class="h4 mb-1">Validasi Tiket Pintu Masuk</h1>
            <p class="small at-text-2 mb-0">Petugas bertugas: {{ auth()->user()->name }} ({{ auth()->user()->email }})</p>
        </div>
        <a href="{{ route('ticketing.stadium') }}" class="btn btn-quiet btn-sm">Lihat peta stadion</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="at-card p-3 h-100">
                <span class="d-block small at-text-2">Scan hari ini</span>
                <span class="fs-4 fw-semibold at-num">{{ $stats['total'] }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="at-card p-3 h-100">
                <span class="d-block small at-text-2">Lolos masuk</span>
                <span class="fs-4 fw-semibold at-num text-success">{{ $stats['valid'] }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="at-card p-3 h-100">
                <span class="d-block small at-text-2">Sudah dipakai</span>
                <span class="fs-4 fw-semibold at-num text-warning-emphasis">{{ $stats['already_used'] }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="at-card p-3 h-100">
                <span class="d-block small at-text-2">Tidak valid</span>
                <span class="fs-4 fw-semibold at-num text-danger">{{ $stats['invalid'] }}</span>
            </div>
        </div>
    </div>

    <div class="at-card p-4 p-sm-5 mb-4">
        <form method="POST" action="{{ route('gate.verify') }}" class="d-grid gap-3">
            @csrf
            <div>
                <label for="booking_code" class="form-label fw-medium mb-1">Input atau pindai kode tiket</label>
                <div class="input-group input-group-lg">
                    <input
                        type="text"
                        id="booking_code"
                        name="booking_code"
                        value="{{ old('booking_code') }}"
                        class="form-control at-form-control at-mono text-uppercase @error('booking_code') is-invalid @enderror"
                        placeholder="TKT-XXXXXX"
                        autocomplete="off"
                        autofocus
                        required
                    >
                    <button type="submit" class="btn btn-accent px-4">
                        <i class="bi bi-qr-code-scan me-2"></i>Validasi
                    </button>
                </div>
                @error('booking_code')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
                <div class="mt-2">
                    <button type="button" id="scan-open" class="btn btn-quiet btn-sm" aria-expanded="false" aria-controls="scan-panel">
                        <i class="bi bi-camera me-2" aria-hidden="true"></i>Pindai dengan kamera
                    </button>
                </div>
                <div id="scan-panel" class="at-scan mt-3" hidden>
                    <div class="at-scan__frame">
                        <video id="scan-video" playsinline muted aria-label="Tampilan kamera untuk memindai QR tiket"></video>
                        <span class="at-scan__guide" aria-hidden="true"></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center gap-3 mt-2">
                        <p id="scan-status" class="small at-text-2 mb-0" role="status" aria-live="polite"></p>
                        <button type="button" id="scan-close" class="btn btn-quiet btn-sm">Tutup kamera</button>
                    </div>
                </div>
                <div class="form-text small">Masukkan kode pemesanan berformat <span class="at-mono">TKT-XXXXXX</span> (contoh uji bawaan: <span class="at-mono">TKT-DEMO01</span>).</div>
            </div>
        </form>

        @if(is_array($result))
            @php
                $boxClass = match ($result['status'] ?? 'invalid') {
                    'valid' => 'border-success bg-success-subtle text-success-emphasis',
                    'already_used' => 'border-warning bg-warning-subtle text-warning-emphasis',
                    default => 'border-danger bg-danger-subtle text-danger-emphasis',
                };
                $icon = match ($result['status'] ?? 'invalid') {
                    'valid' => 'bi-check-circle-fill',
                    'already_used' => 'bi-exclamation-triangle-fill',
                    default => 'bi-x-octagon-fill',
                };
            @endphp

            <div class="mt-4 p-4 rounded-3 border {{ $boxClass }}" role="status">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi {{ $icon }} fs-3 flex-shrink-0"></i>
                    <div class="flex-grow-1">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <h2 class="h5 mb-0">{{ $result['title'] }}</h2>
                            <span class="at-mono fw-semibold">{{ $result['scanned_code'] }}</span>
                        </div>
                        <p class="mb-0 mt-1">{{ $result['message'] }}</p>

                        @if(!empty($result['booking']))
                            <div class="mt-3 pt-3 border-top border-current-subtle small d-grid gap-1">
                                <div><strong>Pertandingan:</strong> {{ $result['booking']['match_title'] }} ({{ $result['booking']['kickoff_label'] }})</div>
                                <div><strong>Pemesan:</strong> {{ $result['booking']['buyer_name'] }}</div>
                                <div><strong>Sektor &amp; Pintu:</strong> {{ $result['booking']['sector_name'] }} · Pintu {{ $result['booking']['gate_code'] }}</div>
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    @foreach($result['booking']['seats'] as $seatLabel)
                                        <span class="at-seatcode">{{ $seatLabel }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </div>

    <div class="at-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h6 mb-0">Log Pemeriksaan Terbaru</h2>
            <span class="small at-text-2">20 pemindaian terakhir</span>
        </div>

        @if($recentLogs->isEmpty())
            <p class="small at-text-2 mb-0">Belum ada riwayat pemindaian tiket di pintu masuk.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 small">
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
                        @foreach($recentLogs as $log)
                            @php
                                $logBadge = match ($log->status) {
                                    'valid' => ['label' => 'Lolos', 'class' => 'text-bg-success'],
                                    'already_used' => ['label' => 'Sudah Dipakai', 'class' => 'text-bg-warning'],
                                    default => ['label' => 'Tidak Valid', 'class' => 'text-bg-danger'],
                                };
                            @endphp
                            <tr>
                                <td class="at-mono text-nowrap">{{ $log->scanned_at?->format('d M H:i:s') }}</td>
                                <td class="at-mono fw-medium">{{ $log->scanned_code }}</td>
                                <td><span class="badge {{ $logBadge['class'] }}">{{ $logBadge['label'] }}</span></td>
                                <td>
                                    @if($log->booking?->match)
                                        <div>{{ $log->booking->match->home_short }} vs {{ $log->booking->match->away_short }}</div>
                                        <div class="at-text-2">
                                            {{ $log->booking->seats->count() }} kursi
                                            @if($log->booking->seats->first()?->sector)
                                                · Sektor {{ $log->booking->seats->first()->sector->code }}
                                            @endif
                                        </div>
                                    @else
                                        <span class="at-text-2">-</span>
                                    @endif
                                </td>
                                <td>{{ $log->officer?->name ?? '-' }}</td>
                                <td class="at-text-2">{{ $log->notes }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
    <script src="{{ asset('js/gate-scanner.js') }}" defer></script>
@endpush
