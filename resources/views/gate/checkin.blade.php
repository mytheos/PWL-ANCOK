@extends('layouts.app')

@section('title', 'Gate Check-in Petugas - ticketqu')

@section('content')
@php
    $result = session('checkin_result');
@endphp

<div class="container at-gate py-4 py-md-5">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <span class="at-tag at-tag--on mb-2">Petugas Gate</span>
            <h1 class="h4 mb-1">Validasi Tiket Pintu Masuk</h1>
            <p class="small at-text-2 mb-0">Petugas bertugas: {{ auth()->user()->name }} ({{ auth()->user()->email }})</p>
        </div>
        <a href="{{ route('ticketing.stadium') }}" class="btn btn-quiet btn-sm">Lihat peta stadion</a>
    </div>

    @if($selectedMatch)
        <form method="GET" action="{{ route('gate.index') }}" class="at-card p-3 mb-4">
            <label for="gate-match" class="form-label fw-medium">Pertandingan</label>
            <div class="row g-2">
                <div class="col-12 col-sm">
                    <select id="gate-match" name="match_id" class="form-select at-form-control">
                        @foreach($matches as $match)
                            <option value="{{ $match->id }}" @selected($selectedMatch->is($match))>
                                {{ $match->home_team }} vs {{ $match->away_team }} · {{ $match->kickoff_label }}{{ $match->status === 'cancelled' ? ' · Dibatalkan' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-auto">
                    <button type="submit" class="btn btn-quiet w-100">Tampilkan</button>
                </div>
            </div>
        </form>

        <section class="mb-4" aria-labelledby="gate-match-title">
            <h2 id="gate-match-title" class="h6 mb-2">{{ $selectedMatch->home_team }} vs {{ $selectedMatch->away_team }}</h2>
            <dl class="d-flex gap-2 mb-2">
                <div class="col at-card p-3">
                    <dt class="small fw-normal at-text-2">Total tiket lunas</dt>
                    <dd class="fs-4 fw-semibold at-num mb-0">{{ $stats['total'] }}</dd>
                </div>
                <div class="col at-card p-3">
                    <dt class="small fw-normal at-text-2">Sudah divalidasi</dt>
                    <dd class="fs-4 fw-semibold at-num text-success mb-0">{{ $stats['checked_in'] }}</dd>
                </div>
            </dl>
            <p class="small at-text-2 mb-0">Jumlah dihitung per kursi pada tiket lunas.</p>
        </section>
    @endif

    <div class="at-card p-4 p-sm-5 mb-4">
        @if($selectedMatch?->status === 'cancelled')
            <p class="mb-0">Pertandingan telah dibatalkan. Check-in ditutup.</p>
        @elseif($selectedMatch)
            <h2 class="h6 mb-3">Pilih tiket</h2>
            @if($tickets->isEmpty())
                <p class="small at-text-2">Belum ada tiket lunas untuk pertandingan ini.</p>
            @else
                <form method="POST" action="{{ route('gate.verify') }}" class="d-grid gap-2">
                    @csrf
                    <input type="hidden" name="match_id" value="{{ $selectedMatch->id }}">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-sm">
                            <div id="gate-ticket-fallback">
                                <label for="gate-ticket-select" class="form-label">Kode tiket</label>
                                <select id="gate-ticket-select" name="booking_code" class="form-select at-form-control" required>
                                    <option value="">Pilih kode tiket</option>
                                    @foreach($tickets as $ticket)
                                        <option value="{{ $ticket->booking_code }}">
                                            {{ $ticket->booking_code }} · {{ $ticket->seats_count }} tiket{{ $ticket->checked_in_at ? ' · Sudah divalidasi' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div id="gate-ticket-picker" hidden>
                                <label for="gate-ticket-search" class="form-label">Kode tiket</label>
                                <div class="position-relative">
                                    <i class="bi bi-search at-ticket-picker__search" aria-hidden="true"></i>
                                    <input type="text" id="gate-ticket-search" class="form-control at-form-control at-ticket-picker__input"
                                        placeholder="Cari atau pilih kode tiket" autocomplete="off" spellcheck="false"
                                        autocapitalize="characters" role="combobox" aria-autocomplete="list" aria-expanded="false"
                                        aria-controls="gate-ticket-options" required disabled>
                                    <i class="bi bi-chevron-down at-ticket-picker__chevron" aria-hidden="true"></i>
                                    <div id="gate-ticket-popup" class="at-ticket-picker__popup" hidden>
                                        <ul id="gate-ticket-options" class="m-0 p-0 list-unstyled" role="listbox" aria-label="Kode tiket yang tersedia"></ul>
                                        <p id="gate-ticket-empty" class="small at-text-2 m-0 p-2" aria-hidden="true"></p>
                                    </div>
                                </div>
                                <span id="gate-ticket-search-status" class="visually-hidden" role="status"></span>
                            </div>
                        </div>
                        <div class="col-12 col-sm-auto">
                            <button type="submit" class="btn btn-accent w-100">Validasi</button>
                        </div>
                    </div>
                </form>
            @endif

            <form id="scan-form" method="POST" action="{{ route('gate.verify') }}" hidden>
                @csrf
                <input type="hidden" name="match_id" value="{{ $selectedMatch->id }}">
                <input type="hidden" name="booking_code">
            </form>

            <div id="scan-options" class="d-none flex-wrap gap-2 mt-3">
                <button type="button" id="scan-open" class="btn btn-quiet btn-sm" aria-expanded="false" aria-controls="scan-panel">
                    <i class="bi bi-camera me-2" aria-hidden="true"></i>Pindai dengan kamera
                </button>
                <button type="button" id="scan-gallery" class="btn btn-quiet btn-sm">
                    <i class="bi bi-image me-2" aria-hidden="true"></i>Ambil dari galeri
                </button>
                <input type="file" id="scan-image" accept="image/*" hidden>
            </div>
            <p id="scan-status" class="small at-text-2 mb-0 mt-2" role="status"></p>
            <div id="scan-panel" class="at-scan mt-3" hidden>
                <div class="at-scan__frame">
                    <video id="scan-video" playsinline muted aria-label="Tampilan kamera untuk memindai QR tiket"></video>
                    <span class="at-scan__guide" aria-hidden="true"></span>
                </div>
                <button type="button" id="scan-close" class="btn btn-quiet btn-sm mt-2">Tutup kamera</button>
            </div>
            @error('booking_code')
                <p class="small text-danger mb-0 mt-2">{{ $message }}</p>
            @enderror
        @else
            <p class="small at-text-2 mb-0">Belum ada jadwal pertandingan.</p>
        @endif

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

            <div id="gate-result" class="mt-4 p-4 rounded-3 border {{ $boxClass }}" tabindex="-1" aria-labelledby="gate-result-title" aria-describedby="gate-result-message" role="region">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi {{ $icon }} fs-3 flex-shrink-0" aria-hidden="true"></i>
                    <div class="flex-grow-1">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <h2 id="gate-result-title" class="h5 mb-0">{{ $result['title'] }}</h2>
                            <span class="at-mono fw-semibold">{{ $result['scanned_code'] }}</span>
                        </div>
                        <p id="gate-result-message" class="mb-0 mt-1">{{ $result['message'] }}</p>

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
            <span class="small at-text-2">20 pemeriksaan terakhir</span>
        </div>

        @if($recentLogs->isEmpty())
            <p class="small at-text-2 mb-0">Belum ada riwayat pemeriksaan tiket di pintu masuk.</p>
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
    <script src="{{ asset('js/gate-ticket-picker.js') }}" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js" defer></script>
    <script src="{{ asset('js/gate-scanner.js') }}" defer></script>
@endpush
