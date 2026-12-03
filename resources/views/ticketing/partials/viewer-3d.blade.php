{{-- Panggung 3D: pandangan dari kursi terpilih, dengan kontrol waktu, cuaca, dan mode kamera --}}
<div class="at-card overflow-hidden">
    <h2 class="visually-hidden">Pandangan 3D dari kursi terpilih</h2>

    <div class="px-3 px-sm-4 py-3 d-flex flex-wrap justify-content-between gap-3 small">
        <div class="d-flex flex-wrap align-items-center gap-2" role="group" aria-label="Waktu simulasi">
            <span class="at-text-3 me-1">Waktu</span>
            <button type="button" data-sim-time="day" class="sim-time-btn btn btn-quiet btn-sm active" aria-pressed="true">Siang · 14:00</button>
            <button type="button" data-sim-time="sunset" class="sim-time-btn btn btn-quiet btn-sm" aria-pressed="false">Sore · 17:30</button>
            <button type="button" data-sim-time="night" class="sim-time-btn btn btn-quiet btn-sm" aria-pressed="false">Malam · 19:30</button>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2" role="group" aria-label="Cuaca simulasi">
            <span class="at-text-3 me-1">Cuaca</span>
            <button type="button" data-sim-weather="clear" class="sim-weather-btn btn btn-quiet btn-sm active" aria-pressed="true">Cerah</button>
            <button type="button" data-sim-weather="cloudy" class="sim-weather-btn btn btn-quiet btn-sm" aria-pressed="false">Mendung</button>
            <button type="button" data-sim-weather="rain" class="sim-weather-btn btn btn-quiet btn-sm" aria-pressed="false">Hujan</button>
        </div>
    </div>

    <div id="stadium-3d-container" class="at-3d">
        <canvas id="stadium-3d-canvas" role="img" aria-label="Pandangan 3D dari kursi terpilih"></canvas>

        <button type="button" id="btn-3d-fullscreen" class="btn at-overlay position-absolute top-0 end-0 m-3 p-0 d-inline-flex align-items-center justify-content-center at-touch" aria-label="Layar penuh tampilan stadion 3D" title="Layar penuh">
            <i class="bi bi-arrows-fullscreen"></i>
        </button>

        <div class="position-absolute bottom-0 start-0 end-0 m-3 d-flex flex-wrap align-items-end justify-content-between gap-2 at-passthrough">
            <div class="d-flex align-items-end gap-2 at-capture">
                <div class="at-overlay p-2 d-none d-sm-block">
                    <svg id="pov-minimap-svg" viewBox="0 0 120 144" class="at-minimap" aria-hidden="true"></svg>
                </div>
                <div class="at-overlay px-3 py-2 small">
                    <span class="at-text-3">Kursi</span>
                    <span id="pov-overlay-coords" class="at-seatcode ms-1">S05 · B6 · K3</span>
                    <span class="at-hint d-none d-md-inline at-text-3 ms-2">Geser layar untuk menengok</span>
                </div>
            </div>

            <div class="at-3d-controls d-flex gap-2 at-capture">
                <button type="button" id="btn-3d-zoom-in" class="btn" aria-label="Perbesar tampilan"><i class="bi bi-plus-lg"></i></button>
                <button type="button" id="btn-3d-zoom-out" class="btn" aria-label="Perkecil tampilan"><i class="bi bi-dash-lg"></i></button>
                <button type="button" id="btn-3d-reset" class="btn w-auto px-3">Reset arah</button>
            </div>
        </div>
    </div>

    <div class="px-3 px-sm-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2 small">
        <div class="btn-group" role="group" aria-label="Mode kamera">
            <button type="button" id="btn-mode-seat" class="btn btn-quiet btn-sm active" aria-pressed="true">Duduk di kursi</button>
            <button type="button" id="btn-mode-overview" class="btn btn-quiet btn-sm" aria-pressed="false">Tinjau stadion</button>
        </div>
        <span class="at-text-3">Pandangan mengikuti kursi yang dipilih di samping</span>
    </div>
</div>
