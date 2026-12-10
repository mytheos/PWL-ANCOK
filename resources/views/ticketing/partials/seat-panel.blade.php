{{-- Zona kursi: rincian sektor, pilihan baris dan kursi, denah satu baris, dan satu tombol pesan --}}
<div id="sector-detail-panel" class="p-3 p-sm-4 border-top">
    <div class="d-flex align-items-baseline gap-3">
        <span id="panel-sector-code" class="at-mono at-accent fs-2 lh-1">05</span>
        <h2 id="panel-sector-name" class="h5 mb-0">Tribun Timur Tengah</h2>
    </div>
    <p id="panel-sector-tier" class="small at-text-2 mt-2 mb-3">Kategori 1 · Garis tengah</p>

    <div class="row g-2">
        <div class="col-4">
            <div class="at-field">
                <span class="at-field-label">Pintu</span>
                <span id="panel-access-gate" class="at-field-value">328</span>
            </div>
        </div>
        <div class="col-4">
            <div class="at-field">
                <label for="panel-row-select" class="form-label">Baris</label>
                <select id="panel-row-select" class="form-select"></select>
            </div>
        </div>
        <div class="col-4">
            <div class="at-field">
                <label for="panel-seat-select" class="form-label">Kursi</label>
                <select id="panel-seat-select" class="form-select"></select>
            </div>
        </div>
    </div>

    <div class="mt-3">
        <div class="d-flex justify-content-between align-items-center small mb-2">
            <span class="at-text-2">Denah baris <span id="strip-row-label" class="at-mono text-body">14</span></span>
            <span class="d-flex flex-wrap gap-3 at-text-3">
                @if($previewOnly)
                    <span><span class="at-dot at-dot--dim"></span>Terjual</span>
                @else
                    <span><span class="at-dot at-dot--available"></span>Tersedia</span>
                @endif
                <span><span class="at-dot at-dot--picked"></span>Dipilih</span>
            </span>
        </div>
        <div id="panel-seat-strip" class="at-seat-strip"></div>
    </div>
    @if($previewOnly)
        <p class="small at-text-2 mt-3 mb-0">Harga per kursi <span id="panel-price-label" class="at-num"></span></p>
        @if($state['occupiedSeats'])
            <details class="small mt-3" open>
                <summary>{{ count($state['occupiedSeats']) }} kursi terjual</summary>
                <ul class="list-unstyled mt-2 mb-0">
                    @foreach(collect($state['occupiedSeats'])->sortKeys(SORT_NATURAL)->keys() as $seatKey)
                        @php([$sector, $row, $seat] = explode('-', $seatKey))
                        <li>
                            <button type="button" class="btn btn-link btn-sm px-0 text-start" data-sold-seat="{{ $seatKey }}">
                                Sektor {{ $sector }} · Baris {{ $row }} · Kursi {{ $seat }}
                            </button>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
    @endif
</div>

@unless($previewOnly)
{{-- Bilah beli: menempel di bawah layar pada ponsel supaya harga dan tombol selalu terlihat --}}
<div class="at-buybar p-3 p-sm-4 d-flex align-items-center justify-content-between gap-3">
    <div>
        <span class="d-block small at-text-3">Subtotal</span>
        <span id="panel-price-label" class="fs-5 at-accent at-num">Rp 450.000</span>
    </div>
    <button type="button" id="btn-pay-from-panel" class="btn btn-accent px-4 at-touch-h">Pesan kursi ini</button>
</div>
@endunless
