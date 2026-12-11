@extends('layouts.app')

@section('title', 'ticketqu - Tiket stadion dengan pratinjau kursi tiga dimensi')
@section('description', 'Lihat pandangan nyata dari kursimu di peta dua dimensi dan simulasi tiga dimensi sebelum memesan tiket pertandingan.')

@section('content')
@php
    $activeMatch = $state['activeMatch'];
    $sectors = $state['sectors'];
    $prices = array_column($sectors, 'price');
    $minPrice = min($prices);
    $maxPrice = max($prices);
    $defaultSector = collect($sectors)->firstWhere('code', '05') ?? $sectors[0];

    $samples = [
        [
            'key' => 'siang',
            'label' => 'Siang · 14:00',
            'title' => 'Pandangan siang cerah',
            'desc' => 'Jarak pandang penuh dari Tribun Timur Tengah pada kondisi cahaya siang.',
            'seat' => 'S05 · B6 · K3',
            'src' => asset('images/previews/pov-siang.webp'),
        ],
        [
            'key' => 'sore',
            'label' => 'Sore · 17:30',
            'title' => 'Simulasi senja sore',
            'desc' => 'Cek arah pantulan sinar sore ke lapangan sebelum menentukan baris kursi.',
            'seat' => 'S05 · B6 · K3',
            'src' => asset('images/previews/pov-sore.webp'),
        ],
        [
            'key' => 'malam',
            'label' => 'Malam · Hujan',
            'title' => 'Laga malam dan hujan',
            'desc' => 'Uji sorotan lampu stadion dan perlindungan atap tribun saat cuaca hujan.',
            'seat' => 'S05 · B6 · K3',
            'src' => asset('images/previews/pov-malam-hujan.webp'),
        ],
        [
            'key' => 'stadion',
            'label' => 'Tinjau stadion',
            'title' => 'Tinjauan udara stadion',
            'desc' => 'Lihat orientasi menyeluruh 12 sektor dan posisi atap melingkar dari atas.',
            'seat' => 'Mode udara',
            'src' => asset('images/previews/tinjau-stadion.webp'),
        ],
    ];
@endphp

{{-- Hero terpusat bergaya editorial --}}
<section class="pt-5 pb-3 text-center">
    <div class="container" style="max-width: 780px;">
        <p class="at-serif-italic fs-5 at-text-2 mb-2">
            Tinjau kursimu, sebelum hari pertandingan
        </p>

        <h1 class="mb-3" style="font-size: clamp(2.25rem, 4.8vw, 3.5rem); font-weight: 600; line-height: 1.08; letter-spacing: -0.025em;">
            Lihat pandangan dari kursimu.<br>Pesan tanpa menebak.
        </h1>

        <p class="at-text-2 mx-auto mb-4" style="max-width: 52ch;">
            ticketqu memadukan peta sektor dua dimensi dengan pratinjau sudut pandang kursi setinggi mata penonton, lengkap dengan contoh siang, sore, dan malam hujan.
        </p>

        <div class="d-flex flex-wrap justify-content-center align-items-center gap-3">
            <a href="{{ route('login') }}" class="btn btn-pill-outline d-inline-flex align-items-center gap-2">
                <span>Masuk untuk memesan</span>
                <i class="bi bi-arrow-right"></i>
            </a>
            <a href="{{ route('register') }}" class="small text-decoration-none">
                Daftar akun suporter
            </a>
        </div>
    </div>
</section>

{{-- Panggung produk interaktif ringan (peta sektor vektor + kontrol kursi + satelit e-tiket) --}}
<section class="at-landing-aura py-4 py-lg-5">
    <div class="container" style="max-width: 900px;">
        <div id="landing-hero-demo" class="at-hero-stage" data-sectors='@json($sectors)'>
            <div class="at-landing-frame overflow-hidden">
                <div class="px-3 px-sm-4 py-2 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="at-tag at-tag--on">{{ $activeMatch['competition'] }}</span>
                        <span class="small fw-medium">{{ $activeMatch['home_team'] }} vs {{ $activeMatch['away_team'] }}</span>
                    </div>
                    <span id="hero-demo-keycap" class="at-seatcode">S{{ $defaultSector['code'] }} · B6 · K3</span>
                </div>

                <div class="row g-0 align-items-center">
                    {{-- Kiri: peta stadion 12 sektor vektor ringan yang bisa diklik --}}
                    <div class="col-md-6 p-3 p-sm-4 border-bottom border-md-bottom-0 border-md-end bg-white d-flex flex-column align-items-center">
                        <div class="at-hero-map">
                            <svg id="hero-stadium-svg" viewBox="0 0 360 430" role="group" aria-label="Peta interaktif 12 sektor stadion"></svg>
                        </div>
                        <p class="small at-text-3 text-center mt-2 mb-3">Klik sektor mana saja pada peta</p>
                        <a href="{{ route('ticketing.stadium') }}" class="btn btn-accent btn-sm px-3 d-inline-flex align-items-center gap-2">
                            <span>Lihat pandangan 3D kursi ini</span>
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>

                    {{-- Kanan: ringkasan sektor terpilih & pemilih kursi mini --}}
                    <div class="col-md-6 p-4 pb-lg-5 d-grid gap-3 align-self-start">
                        <div>
                            <div class="d-flex align-items-baseline gap-2">
                                <span id="hero-sector-code" class="at-mono at-accent fs-3 lh-1">{{ $defaultSector['code'] }}</span>
                                <h2 id="hero-sector-name" class="h5 mb-0">{{ $defaultSector['name'] }}</h2>
                            </div>
                            <p id="hero-sector-meta" class="small at-text-2 mt-1 mb-0">
                                {{ $defaultSector['tier_label'] }} · Pintu {{ $defaultSector['access_gate'] }}
                            </p>
                        </div>

                        <div class="row g-2">
                            <div class="col-6">
                                <div class="at-field bg-white">
                                    <span class="at-field-label">Harga per kursi</span>
                                    <span id="hero-sector-price" class="at-field-value at-num">Rp {{ number_format($defaultSector['price'], 0, ',', '.') }}</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="at-field bg-white">
                                    <span class="at-field-label">Pintu masuk</span>
                                    <span id="hero-sector-gate" class="at-field-value">{{ $defaultSector['access_gate'] }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="pb-lg-5">
                            <div class="d-flex justify-content-between align-items-center small mb-2">
                                <span class="at-text-2">Contoh denah baris <span class="at-mono text-body">6</span></span>
                                <span class="at-text-3">Pilih kursi</span>
                            </div>
                            <div id="hero-seat-strip" class="d-grid gap-1" style="grid-template-columns: repeat(8, 1fr);">
                                @foreach(range(1, 8) as $seatNum)
                                    @php $isTaken = in_array($seatNum, [2, 6], true); @endphp
                                    <button
                                        type="button"
                                        class="at-seat hero-seat-btn {{ $seatNum === 3 ? 'at-seat--picked' : '' }} {{ $isTaken ? 'at-seat--taken' : '' }}"
                                        data-seat="{{ $seatNum }}"
                                        @disabled($isTaken)
                                        aria-label="Kursi {{ $seatNum }}{{ $isTaken ? ', terjual' : '' }}"
                                    >{{ $seatNum }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kartu satelit e-tiket kertas yang ikut bergerak sesuai pilihan sektor & kursi --}}
            <aside class="at-hero-ticket overflow-hidden mt-3 mt-lg-0" aria-label="Pratinjau tiket elektronik">
                <div class="at-ticket-head px-3 py-2 d-flex justify-content-between align-items-center small">
                    <span class="at-ticket-meta">E-Tiket</span>
                    <span class="at-paid">Tersedia</span>
                </div>
                <div class="p-3 d-grid gap-2 small">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="at-muted">Kode kursi</span>
                        <span id="hero-ticket-seat" class="at-seatcode" style="background: #1b1d22; border-color: #1b1d22; color: #f1eee6;">S{{ $defaultSector['code'] }} · B6 · K3</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="at-muted">Tribun</span>
                        <span id="hero-ticket-sector" class="fw-medium text-end">{{ $defaultSector['name'] }}</span>
                    </div>
                    <div class="d-flex justify-content-between pt-2 at-tear">
                        <span class="at-muted">Total estimasi</span>
                        <span id="hero-ticket-total" class="at-num fw-medium">Rp {{ number_format($defaultSector['price'] + 10000, 0, ',', '.') }}</span>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</section>

{{-- Bagian editorial asimetris + 3 kolom fitur bersih tanpa bingkai berat --}}
<section class="py-5">
    <div class="container" style="max-width: 980px;">
        <div class="row gy-4 align-items-end pb-5">
            <div class="col-lg-6">
                <h2 class="mb-0" style="font-size: clamp(1.9rem, 3.4vw, 2.75rem); font-weight: 600; line-height: 1.12; letter-spacing: -0.02em;">
                    Dirancang agar kamu memilih kursi <span class="at-serif-italic fw-normal">dengan pasti</span>
                </h2>
            </div>
            <div class="col-lg-5 offset-lg-1">
                <p class="at-text-2 mb-0">
                    Peta sektor dua dimensi dan kamera tiga dimensi memakai rumus kontur stadion yang sama, sehingga tinggi baris, posisi atap, dan jarak ke lapangan langsung terbaca sebelum membayar.
                </p>
            </div>
        </div>

        <div class="row g-4 pt-2">
            <div class="col-md-4">
                <span class="at-mono small at-accent d-block mb-2">01 · Peta dua dimensi</span>
                <h3 class="h6 mb-2">Bandingkan 12 sektor sekaligus</h3>
                <p class="small at-text-2 mb-0">
                    Saring pilihan sektor berdasarkan rentang harga Rp {{ number_format($minPrice, 0, ',', '.') }} sampai Rp {{ number_format($maxPrice, 0, ',', '.') }} serta ketersediaan baris.
                </p>
            </div>
            <div class="col-md-4">
                <span class="at-mono small at-accent d-block mb-2">02 · Simulasi sudut pandang</span>
                <h3 class="h6 mb-2">Cek kondisi siang hingga hujan</h3>
                <p class="small at-text-2 mb-0">
                    Lihat contoh pantulan matahari sore, sorotan lampu malam, atau tinjauan udara stadion sebelum menentukan nomor kursi.
                </p>
            </div>
            <div class="col-md-4">
                <span class="at-mono small at-accent d-block mb-2">03 · Pesan dan e-tiket</span>
                <h3 class="h6 mb-2">Kunci kursi tanpa bentrok</h3>
                <p class="small at-text-2 mb-0">
                    Pesan 1 sampai 4 kursi bersebelahan dan simpan tiket elektronik siap cetak langsung di dalam akun suportermu.
                </p>
            </div>
        </div>
    </div>
</section>

{{-- Galeri contoh pandangan dari kursi --}}
<section id="contoh-tampilan" class="at-landing-softwash py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <div>
                <h2 class="h4 mb-1">Contoh tangkapan dari dalam stadion</h2>
                <p class="small at-text-2 mb-0">Empat skenario pandangan kursi yang dapat dicoba langsung setelah membuka peta stadion.</p>
            </div>
            <a href="{{ route('ticketing.stadium') }}" class="btn btn-quiet btn-sm">Buka peta stadion</a>
        </div>

        <div class="row g-3">
            @foreach($samples as $sample)
                <div class="col-sm-6 col-lg-3">
                    <article class="at-card bg-white overflow-hidden h-100 d-flex flex-column">
                        <img
                            src="{{ $sample['src'] }}"
                            alt="{{ $sample['title'] }}"
                            width="744"
                            height="540"
                            loading="lazy"
                            class="w-100 h-auto d-block border-bottom"
                        >
                        <div class="p-3 d-flex flex-column gap-1">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span class="small at-accent">{{ $sample['label'] }}</span>
                                <span class="at-mono small at-text-3">{{ $sample['seat'] }}</span>
                            </div>
                            <h3 class="h6 mb-0">{{ $sample['title'] }}</h3>
                            <p class="small at-text-2 mb-0">{{ $sample['desc'] }}</p>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section id="jadwal-laga" class="at-fixture-schedule" aria-labelledby="jadwal-laga-title">
    <div class="container at-fixture-container">
        <header class="at-fixture-header">
            <h2 id="jadwal-laga-title">Jadwal pertandingan</h2>
            <a href="{{ route('login') }}" class="at-fixture-login">Masuk untuk memesan</a>
        </header>

        @forelse(collect($state['matches'])->sortBy('kickoff_at')->groupBy(fn ($match) => substr($match['kickoff_at'] ?? '', 0, 7)) as $month => $fixtures)
            <div class="at-fixture-group">
                <h3 class="at-fixture-month">
                    {{ $month ? \Illuminate\Support\Carbon::parse($month.'-01')->locale('id')->isoFormat('MMMM YYYY') : 'Tanggal menyusul' }}
                </h3>
                <ol class="at-fixture-list" role="list">
                    @foreach($fixtures as $matchItem)
                        @php
                            $matchTitle = $matchItem['home_team'].' vs '.$matchItem['away_team'];
                            $kickoff = $matchItem['kickoff_at'] ? \Illuminate\Support\Carbon::parse($matchItem['kickoff_at'])->locale('id') : null;
                        @endphp
                        <li>
                            <a class="at-fixture-row" href="{{ route('ticketing.stadium', ['pertandingan' => $matchItem['slug']]) }}"
                                aria-label="Tinjau kursi untuk {{ $matchTitle }}, {{ $matchItem['kickoff_label'] }}">
                                @if($kickoff)
                                    <time class="at-fixture-date" datetime="{{ $kickoff->toIso8601String() }}">
                                        <strong>{{ $kickoff->format('d') }}</strong>
                                        <span>{{ $kickoff->isoFormat('dddd') }}<br>{{ $kickoff->format('H:i') }} WIB</span>
                                    </time>
                                @else
                                    <span class="at-fixture-date">{{ $matchItem['kickoff_label'] }}</span>
                                @endif
                                <span class="at-fixture-match">
                                    <span class="at-fixture-team-pair">
                                        @foreach(['home', 'away'] as $side)
                                            <span class="at-fixture-team">
                                                @if($side === 'away')
                                                    <span class="at-fixture-versus" aria-hidden="true">vs</span>
                                                @endif
                                                @include('ticketing.partials.team-crest', [
                                                    'teamName' => $matchItem[$side.'_team'],
                                                    'teamShort' => $matchItem[$side.'_short'],
                                                    'teamColor' => $matchItem[$side.'_color'],
                                                ])
                                                <strong>{{ $matchItem[$side.'_team'] }}</strong>
                                            </span>
                                        @endforeach
                                    </span>
                                    <span class="at-fixture-competition">{{ $matchItem['competition'] }}</span>
                                </span>
                                <span class="at-fixture-venue">
                                    {{ $matchItem['stadium_name'] }}
                                    @if($matchItem['city'])<small>{{ $matchItem['city'] }}</small>@endif
                                </span>
                                <span class="at-fixture-action">Tinjau kursi <span aria-hidden="true">→</span></span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            </div>
        @empty
            <p>Belum ada pertandingan terjadwal.</p>
        @endforelse
    </div>
</section>

<div class="container py-5">
        {{-- Penutup bergradien senja yang hangat --}}
        <div class="at-landing-closing p-4 p-sm-5 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h2 class="h4 mb-1">Siap menentukan kursi terbaikmu?</h2>
                <p class="small at-closing-sub mb-0">
                    Daftar sebagai suporter untuk memesan kursi, atau masuk menggunakan akun petugas pintu masuk dan admin.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                <a href="{{ route('login') }}" class="btn btn-light px-4">Masuk akun</a>
                <a href="{{ route('register') }}" class="btn btn-accent px-4">Daftar suporter</a>
            </div>
        </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('landing-hero-demo');
    const svgEl = document.getElementById('hero-stadium-svg');
    if (!root || !svgEl) return;

    const sectors = JSON.parse(root.dataset.sectors || '[]');
    if (sectors.length === 0) return;

    let selectedCode = '05';
    let selectedSeat = 3;

    const SVG_NS = 'http://www.w3.org/2000/svg';
    const keycapEl = document.getElementById('hero-demo-keycap');
    const codeEl = document.getElementById('hero-sector-code');
    const nameEl = document.getElementById('hero-sector-name');
    const metaEl = document.getElementById('hero-sector-meta');
    const priceEl = document.getElementById('hero-sector-price');
    const gateEl = document.getElementById('hero-sector-gate');
    const ticketSeatEl = document.getElementById('hero-ticket-seat');
    const ticketSectorEl = document.getElementById('hero-ticket-sector');
    const ticketTotalEl = document.getElementById('hero-ticket-total');
    const seatBtns = document.querySelectorAll('.hero-seat-btn');

    const formatRp = (n) => `Rp ${Number(n).toLocaleString('id-ID')}`;

    const superPt = (deg, rx, rz, cx = 180, cy = 215, p = 3.4) => {
        const rad = (deg * Math.PI) / 180;
        const ux = Math.sin(rad);
        const uz = -Math.cos(rad);
        const d = Math.pow(Math.pow(Math.abs(ux), p) + Math.pow(Math.abs(uz), p), 1 / p) || 1;
        return [cx + (ux / d) * rx, cy + (uz / d) * rz];
    };

    const contourPath = (rx, rz) => {
        const pts = [];
        for (let i = 0; i <= 48; i++) pts.push(superPt((i / 48) * 360, rx, rz));
        return `${pts.map((pt, i) => `${i === 0 ? 'M' : 'L'} ${pt[0].toFixed(1)} ${pt[1].toFixed(1)}`).join(' ')} Z`;
    };

    const wedgePath = (a0, a1, rxIn, rzIn, rxOut, rzOut) => {
        const out = [];
        const inn = [];
        for (let i = 0; i <= 8; i++) out.push(superPt(a0 + ((a1 - a0) * i) / 8, rxOut, rzOut));
        for (let i = 8; i >= 0; i--) inn.push(superPt(a0 + ((a1 - a0) * i) / 8, rxIn, rzIn));
        const f = (pt) => `${pt[0].toFixed(1)} ${pt[1].toFixed(1)}`;
        return `${out.map((p, i) => `${i === 0 ? 'M' : 'L'} ${f(p)}`).join(' ')} ${inn.map((p) => `L ${f(p)}`).join(' ')} Z`;
    };

    const svgNode = (tag, attrs) => {
        const el = document.createElementNS(SVG_NS, tag);
        for (const [k, v] of Object.entries(attrs)) el.setAttribute(k, String(v));
        return el;
    };

    const syncUI = () => {
        const sector = sectors.find((s) => s.code === selectedCode) || sectors[0];
        const keycap = `S${sector.code} · B6 · K${selectedSeat}`;
        if (keycapEl) keycapEl.textContent = keycap;
        if (codeEl) codeEl.textContent = sector.code;
        if (nameEl) nameEl.textContent = sector.name;
        if (metaEl) metaEl.textContent = `${sector.tier_label} · Pintu ${sector.access_gate}`;
        if (priceEl) priceEl.textContent = formatRp(sector.price);
        if (gateEl) gateEl.textContent = sector.access_gate;
        if (ticketSeatEl) ticketSeatEl.textContent = keycap;
        if (ticketSectorEl) ticketSectorEl.textContent = sector.name;
        if (ticketTotalEl) ticketTotalEl.textContent = formatRp(Number(sector.price) + 10000);

        seatBtns.forEach((btn) => {
            btn.classList.toggle('at-seat--picked', Number(btn.dataset.seat) === selectedSeat);
        });

        renderMap();
    };

    const renderMap = () => {
        svgEl.innerHTML = '';
        svgEl.appendChild(svgNode('path', { d: contourPath(162, 198), fill: '#f1efe9', stroke: '#d6d2c8', 'stroke-width': 1.5 }));
        svgEl.appendChild(svgNode('path', { d: contourPath(148, 182), fill: '#e8e5dc', stroke: '#d6d2c8', 'stroke-width': 1 }));

        for (const s of sectors) {
            const on = s.code === selectedCode;
            const path = svgNode('path', {
                d: wedgePath(s.angle_start + 1.2, s.angle_end - 1.2, 82, 114, 138, 170),
                fill: on ? '#e3b44f' : '#cfd6e2',
                stroke: on ? '#b38118' : '#f8f7f4',
                'stroke-width': on ? 2 : 1.5,
                class: 'sector-wedge',
                role: 'button',
                tabindex: '0',
                'aria-label': `Pilih Sektor ${s.code} ${s.name}`,
                'aria-pressed': on ? 'true' : 'false',
            });
            path.addEventListener('click', () => { selectedCode = s.code; syncUI(); });
            path.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); selectedCode = s.code; syncUI(); }
            });
            svgEl.appendChild(path);

            const mid = (s.angle_start + s.angle_end) / 2;
            const pt = superPt(mid, 111, 143);
            const txt = svgNode('text', {
                x: pt[0].toFixed(1),
                y: (pt[1] + 4).toFixed(1),
                'text-anchor': 'middle',
                'font-size': on ? '12' : '10.5',
                'font-weight': '500',
                'font-family': 'JetBrains Mono, monospace',
                fill: on ? '#161106' : '#1e2430',
                class: 'at-svg-label',
            });
            txt.textContent = s.code;
            svgEl.appendChild(txt);
        }

        svgEl.appendChild(svgNode('path', { d: contourPath(76, 108), fill: '#dfe3ea' }));
        svgEl.appendChild(svgNode('rect', { x: 118, y: 123, width: 124, height: 176, rx: 3, fill: '#2c8a59' }));
        svgEl.appendChild(svgNode('rect', { x: 122, y: 127, width: 116, height: 168, fill: 'none', stroke: 'rgba(255,255,255,0.85)', 'stroke-width': 1.2 }));
        svgEl.appendChild(svgNode('line', { x1: 122, y1: 211, x2: 238, y2: 211, stroke: 'rgba(255,255,255,0.85)', 'stroke-width': 1.2 }));
        svgEl.appendChild(svgNode('circle', { cx: 180, cy: 211, r: 17, fill: 'none', stroke: 'rgba(255,255,255,0.85)', 'stroke-width': 1.2 }));
    };

    seatBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (btn.disabled) return;
            selectedSeat = Number(btn.dataset.seat);
            syncUI();
        });
    });

    syncUI();
});
</script>
@endpush
