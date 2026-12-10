{{-- Zona peta: peta sektor (momen visual pertama), filter harga, dan jumlah tiket --}}
<div class="p-3 p-sm-4">
    <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2">
        <h2 class="h5 mb-0">Peta sektor</h2>
        <div class="d-flex flex-wrap gap-3 small at-text-2">
            <span><span class="at-dot at-dot--picked"></span>Dipilih</span>
            @if($previewOnly)
                @if($state['occupiedSeats'])
                    <span><span class="at-dot at-dot--dim"></span>Ada kursi terjual</span>
                @endif
            @else
                <span><span class="at-dot at-dot--available"></span>Tersedia</span>
                <span><span class="at-dot at-dot--dim"></span>Di luar rentang</span>
            @endif
        </div>
    </div>

    <div class="py-3">
        <div class="at-map">
            <svg id="stadium-topdown-svg" viewBox="0 0 360 430" role="group" aria-label="Peta 12 sektor kursi stadion"></svg>
        </div>
        <p class="mt-2 mb-0 small at-text-2 text-center">Pilih nomor sektor <span class="at-mono">01</span> sampai <span class="at-mono">12</span></p>
    </div>

    @unless($previewOnly)
        <div class="d-flex justify-content-between small mb-1">
            <span id="filter-min-label" class="at-num">Rp {{ number_format($minPrice, 0, ',', '.') }}</span>
            <span class="at-text-3">Rentang harga</span>
            <span id="filter-max-label" class="at-num">Rp {{ number_format($maxPrice, 0, ',', '.') }}</span>
        </div>

        <div class="range-slider-track">
            <div class="range-slider-bar">
                {{-- Posisi isi diatur JS (syncAllControls) sesuai nilai slider --}}
                <div id="range-fill-bar" class="range-slider-fill"></div>
            </div>
            <input type="range" id="price-min-input" class="range-slider-input" min="{{ $minPrice }}" max="{{ $maxPrice }}" step="25000" value="{{ $minPrice }}" aria-label="Harga minimum sektor">
            <input type="range" id="price-max-input" class="range-slider-input" min="{{ $minPrice }}" max="{{ $maxPrice }}" step="25000" value="{{ $maxPrice }}" aria-label="Harga maksimum sektor">
        </div>

        <div class="row g-2 mt-2 align-items-center">
            <div class="col-6">
                <div class="at-stepper">
                    <button type="button" id="btn-qty-minus" class="btn btn-quiet" aria-label="Kurangi jumlah tiket"><i class="bi bi-dash"></i></button>
                    <span id="ticket-qty-label" class="small at-num" aria-live="polite">1 tiket</span>
                    <button type="button" id="btn-qty-plus" class="btn btn-quiet" aria-label="Tambah jumlah tiket"><i class="bi bi-plus"></i></button>
                </div>
            </div>
            <div class="col-6">
                {{-- Memilih sektor 05 (garis tengah) bila masuk rentang harga; jika tidak, sektor pertama dalam rentang --}}
                <button type="button" id="btn-find-best-sector" class="btn btn-quiet w-100 at-touch-h" title="Sektor 05 (garis tengah) bila masuk rentang harga; jika tidak, sektor pertama dalam rentang">
                    Pilih garis tengah
                </button>
            </div>
        </div>
    @endunless
</div>
