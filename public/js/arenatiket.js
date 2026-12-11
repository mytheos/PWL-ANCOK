/**
 * ArenaTiket — logika halaman pemesanan (peta sektor, pilihan kursi, pandangan 3D, checkout).
 * Dimuat sebagai modul biasa (<script type="module">) tanpa langkah build.
 */
import { Stadium3DViewer } from './stadium-3d.js';

const SVG_NS = 'http://www.w3.org/2000/svg';
const SERVICE_FEE = 10000;

/** Mengubah angka menjadi teks rupiah, mis. 450000 menjadi "Rp 450.000". */
function formatRupiah(amount) {
    return `Rp ${Number(amount).toLocaleString('id-ID')}`;
}

/**
 * Menghitung titik pada kontur stadion berbentuk superelips untuk sudut tertentu.
 * Dipakai untuk menggambar baji sektor dan menaruh label nomor sektor.
 */
function superellipsePoint(angleDeg, rx, rz, cx = 180, cy = 215, power = 3.4) {
    const rad = (angleDeg * Math.PI) / 180;
    const ux = Math.sin(rad);
    const uz = -Math.cos(rad);
    const denom = Math.pow(Math.pow(Math.abs(ux), power) + Math.pow(Math.abs(uz), power), 1 / power) || 1;
    const scale = 1 / denom;

    return [cx + ux * scale * rx, cy + uz * scale * rz];
}

/** Menyusun path SVG satu sektor (baji melengkung) dari sudut awal sampai akhir, antara kontur dalam dan luar. */
function buildWedgePath(aStart, aEnd, rxIn, rzIn, rxOut, rzOut) {
    const steps = 10;
    const outerPts = [];
    const innerPts = [];

    for (let i = 0; i <= steps; i++) {
        const angle = aStart + ((aEnd - aStart) * i) / steps;
        outerPts.push(superellipsePoint(angle, rxOut, rzOut));
    }

    for (let i = steps; i >= 0; i--) {
        const angle = aStart + ((aEnd - aStart) * i) / steps;
        innerPts.push(superellipsePoint(angle, rxIn, rzIn));
    }

    const fmt = (pt) => `${pt[0].toFixed(2)} ${pt[1].toFixed(2)}`;
    const dOuter = outerPts.map((pt, idx) => `${idx === 0 ? 'M' : 'L'} ${fmt(pt)}`).join(' ');
    const dInner = innerPts.map((pt) => `L ${fmt(pt)}`).join(' ');

    return `${dOuter} ${dInner} Z`;
}

/** Menyusun path SVG tertutup untuk satu kontur stadion penuh (dipakai untuk bingkai tribun dan area lapangan). */
function buildRoundedContourPath(rx, rz) {
    const steps = 64;
    const pts = [];
    for (let i = 0; i <= steps; i++) {
        const angle = (i / steps) * 360;
        pts.push(superellipsePoint(angle, rx, rz));
    }

    return `${pts.map((pt, idx) => `${idx === 0 ? 'M' : 'L'} ${pt[0].toFixed(2)} ${pt[1].toFixed(2)}`).join(' ')} Z`;
}

/** Membuat elemen SVG dengan namespace yang benar dan langsung mengisi atributnya. */
function createSvgElement(tag, attrs = {}) {
    const el = document.createElementNS(SVG_NS, tag);
    for (const [key, value] of Object.entries(attrs)) {
        el.setAttribute(key, String(value));
    }
    return el;
}

/** Kode kursi bergaya khas: S05 · B14 · K18 (sektor, baris, kursi). */
function formatSeatCode(sectorCode, rowNumber, seatLabel) {
    return `S${sectorCode} · B${rowNumber} · K${seatLabel}`;
}

/** Teks jumlah tiket, mis. "2 tiket". */
function ticketLabel(count) {
    return `${count} tiket`;
}

/** Titik masuk: menunggu DOM siap, lalu merangkai seluruh interaksi halaman pemesanan. */
document.addEventListener('DOMContentLoaded', () => {
    const appEl = document.getElementById('stadium-app');
    if (!appEl) {
        return;
    }

    const initialState = JSON.parse(appEl.dataset.state || '{}');
    const bookingUrl = appEl.dataset.bookingUrl;
    const soldSeatButtons = appEl.querySelectorAll('button[data-sold-seat]');
    const salesBySector = new Map();

    const sectors = initialState.sectors || [];
    const activeMatch = initialState.activeMatch || {};
    const occupiedSeats = initialState.occupiedSeats || {};

    const prices = sectors.map((s) => Number(s.price));
    const catalogMinPrice = Math.min(...prices);
    const catalogMaxPrice = Math.max(...prices);

    const uiState = {
        selectedSectorCode: '05',
        rowNumber: 6,
        seatNumber: 3,
        ticketCount: 1,
        minPrice: catalogMinPrice,
        maxPrice: catalogMaxPrice,
        timeOfDay: 'day',
        weather: 'clear',
    };

    const svgEl = document.getElementById('stadium-topdown-svg');
    const minimapSvgEl = document.getElementById('pov-minimap-svg');
    const container3d = document.getElementById('stadium-3d-container');
    const canvas3d = document.getElementById('stadium-3d-canvas');
    const liveRegion = document.getElementById('at-live');

    const panelSectorCode = document.getElementById('panel-sector-code');
    const panelSectorName = document.getElementById('panel-sector-name');
    const panelSectorTier = document.getElementById('panel-sector-tier');
    const panelAccessGate = document.getElementById('panel-access-gate');
    const panelRowSelect = document.getElementById('panel-row-select');
    const panelSeatSelect = document.getElementById('panel-seat-select');
    const panelPriceLabel = document.getElementById('panel-price-label');
    const stripRowLabel = document.getElementById('strip-row-label');
    const panelSeatStrip = document.getElementById('panel-seat-strip');

    const priceMinInput = document.getElementById('price-min-input');
    const priceMaxInput = document.getElementById('price-max-input');
    const filterMinLabel = document.getElementById('filter-min-label');
    const filterMaxLabel = document.getElementById('filter-max-label');
    const rangeFillBar = document.getElementById('range-fill-bar');
    const ticketQtyLabel = document.getElementById('ticket-qty-label');

    const povOverlayCoords = document.getElementById('pov-overlay-coords');

    const btnModeSeat = document.getElementById('btn-mode-seat');
    const btnModeOverview = document.getElementById('btn-mode-overview');

    const checkoutDialog = document.getElementById('checkout-dialog');
    const checkoutForm = document.getElementById('checkout-form');
    const checkoutErrorBox = document.getElementById('checkout-error-box');
    const checkoutSeatSummary = document.getElementById('checkout-seat-summary');
    const checkoutQtyText = document.getElementById('checkout-qty-text');
    const checkoutSubtotal = document.getElementById('checkout-subtotal');
    const checkoutGrandTotal = document.getElementById('checkout-grand-total');
    const btnSubmitBooking = document.getElementById('btn-submit-booking');

    const viewer3D = new Stadium3DViewer(canvas3d, {
        sectors,
        homeColor: activeMatch.home_color,
        awayColor: activeMatch.away_color,
        homeTeam: activeMatch.home_team,
        awayTeam: activeMatch.away_team,
        homeShort: activeMatch.home_short,
        awayShort: activeMatch.away_short,
        stadiumName: activeMatch.stadium_name,
    });

    /** Mengambil data satu sektor berdasarkan kode; jatuh ke sektor 05 bila kode tidak ditemukan. */
    function getSector(code) {
        return sectors.find((s) => s.code === code) || sectors[4] || sectors[0];
    }

    /** Mengecek apakah satu kursi sudah terjual, memakai peta kursi terisi dari server. */
    function isSeatOccupied(sectorCode, rowNumber, seatNumber) {
        return Boolean(occupiedSeats[`${sectorCode}-${rowNumber}-${seatNumber}`]);
    }

    /** Mengecek apakah sejumlah kursi berurutan (sesuai jumlah tiket) masih kosong dan muat dalam satu baris. */
    function canBookBlock(sector, rowNumber, startSeat, count) {
        if (startSeat < 1 || startSeat + count - 1 > sector.seats_per_row) {
            return false;
        }
        for (let offset = 0; offset < count; offset++) {
            if (bookingUrl && isSeatOccupied(sector.code, rowNumber, startSeat + offset)) {
                return false;
            }
        }
        return true;
    }

    /** Mencari nomor kursi pertama yang masih bisa dipesan dalam satu baris untuk sejumlah tiket; null bila penuh. */
    function findFirstAvailableSeatInRow(sector, rowNumber, count) {
        for (let s = 1; s <= sector.seats_per_row - count + 1; s++) {
            if (canBookBlock(sector, rowNumber, s, count)) {
                return s;
            }
        }
        return null;
    }

    /** Memastikan baris dan kursi terpilih valid; bila bentrok dengan kursi terjual, pindah ke kursi kosong terdekat. */
    function ensureValidRowAndSeat(sector) {
        uiState.rowNumber = Math.min(Math.max(1, uiState.rowNumber), sector.rows_count);
        if (!canBookBlock(sector, uiState.rowNumber, uiState.seatNumber, uiState.ticketCount)) {
            const candidate = findFirstAvailableSeatInRow(sector, uiState.rowNumber, uiState.ticketCount);
            if (candidate !== null) {
                uiState.seatNumber = candidate;
                return;
            }
            for (let r = sector.rows_count; r >= 1; r--) {
                const alt = findFirstAvailableSeatInRow(sector, r, uiState.ticketCount);
                if (alt !== null) {
                    uiState.rowNumber = r;
                    uiState.seatNumber = alt;
                    return;
                }
            }
        }
    }

    /** Menggambar ulang peta sektor dari atas (tribun, label, lapangan) sesuai sektor terpilih dan filter harga. */
    function renderTopDownStadium() {
        svgEl.innerHTML = '';

        svgEl.appendChild(
            createSvgElement('path', {
                d: buildRoundedContourPath(162, 198),
                fill: '#f1efe9',
                stroke: '#d6d2c8',
                'stroke-width': 1.5,
            }),
        );
        svgEl.appendChild(
            createSvgElement('path', {
                d: buildRoundedContourPath(148, 182),
                fill: '#e8e5dc',
                stroke: '#d6d2c8',
                'stroke-width': 1,
            }),
        );

        for (const sector of sectors) {
            const inPriceRange =
                sector.price >= uiState.minPrice && sector.price <= uiState.maxPrice;
            const isSelected = uiState.selectedSectorCode === sector.code;
            const sales = salesBySector.get(sector.code);
            const salesLabel = sales ? `, ${sales.count} kursi terjual` : '';

            const wedge = createSvgElement('path', {
                d: buildWedgePath(sector.angle_start + 1.2, sector.angle_end - 1.2, 82, 114, 138, 170),
                fill: isSelected ? '#e3b44f' : inPriceRange ? '#cfd6e2' : '#e7e4dc',
                stroke: isSelected ? '#b38118' : '#f8f7f4',
                'stroke-width': isSelected ? 2 : 1.5,
                opacity: inPriceRange || isSelected ? '1' : '0.45',
                class: 'sector-wedge',
                'data-sector-code': sector.code,
                role: 'button',
                tabindex: '0',
                'aria-pressed': isSelected ? 'true' : 'false',
                'aria-label': `Sektor ${sector.code} ${sector.name}, harga ${formatRupiah(sector.price)}${salesLabel}${inPriceRange ? '' : ', di luar rentang harga'}`,
            });

            wedge.addEventListener('click', () => selectSector(sector.code));
            wedge.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    selectSector(sector.code);
                    svgEl.querySelector('.sector-wedge[aria-pressed="true"]')?.focus();
                }
            });

            svgEl.appendChild(wedge);

            const midAngle = (sector.angle_start + sector.angle_end) / 2;
            const labelPt = superellipsePoint(midAngle, 111, 143);
            const label = createSvgElement('text', {
                x: labelPt[0].toFixed(1),
                y: (labelPt[1] + 4).toFixed(1),
                'text-anchor': 'middle',
                'font-size': isSelected ? '12' : '10.5',
                'font-weight': '500',
                'font-family': 'JetBrains Mono, monospace',
                fill: isSelected ? '#161106' : inPriceRange ? '#1e2430' : '#7b8394',
                class: 'at-svg-label',
            });
            label.textContent = sector.code;
            svgEl.appendChild(label);

            if (sales) {
                svgEl.appendChild(createSvgElement('circle', {
                    cx: labelPt[0].toFixed(1),
                    cy: (labelPt[1] + 12).toFixed(1),
                    r: 3.5,
                    fill: 'var(--at-text-3)',
                    stroke: 'var(--at-surface)',
                    'aria-hidden': 'true',
                    class: 'at-svg-label',
                }));
            }
        }

        svgEl.appendChild(
            createSvgElement('path', {
                d: buildRoundedContourPath(76, 108),
                fill: '#dfe3ea',
            }),
        );

        const pitchX = 118;
        const pitchY = 123;
        const pitchW = 124;
        const pitchH = 176;

        svgEl.appendChild(
            createSvgElement('rect', {
                x: pitchX,
                y: pitchY,
                width: pitchW,
                height: pitchH,
                rx: 3,
                fill: '#2c8a59',
            }),
        );

        const stripeCount = 10;
        const stripeH = pitchH / stripeCount;
        for (let i = 0; i < stripeCount; i++) {
            if (i % 2 === 0) {
                svgEl.appendChild(
                    createSvgElement('rect', {
                        x: pitchX,
                        y: pitchY + i * stripeH,
                        width: pitchW,
                        height: stripeH,
                        fill: '#339a65',
                        opacity: '0.55',
                    }),
                );
            }
        }

        const lineAttrs = {
            fill: 'none',
            stroke: 'rgba(255,255,255,0.9)',
            'stroke-width': 1.3,
        };
        svgEl.appendChild(
            createSvgElement('rect', {
                ...lineAttrs,
                x: pitchX + 4,
                y: pitchY + 4,
                width: pitchW - 8,
                height: pitchH - 8,
            }),
        );
        svgEl.appendChild(
            createSvgElement('line', {
                ...lineAttrs,
                x1: pitchX + 4,
                y1: pitchY + pitchH / 2,
                x2: pitchX + pitchW - 4,
                y2: pitchY + pitchH / 2,
            }),
        );
        svgEl.appendChild(
            createSvgElement('circle', {
                ...lineAttrs,
                cx: 180,
                cy: pitchY + pitchH / 2,
                r: 17,
            }),
        );
        svgEl.appendChild(
            createSvgElement('circle', {
                cx: 180,
                cy: pitchY + pitchH / 2,
                r: 2.2,
                fill: '#ffffff',
            }),
        );
        svgEl.appendChild(
            createSvgElement('rect', {
                ...lineAttrs,
                x: 180 - 30,
                y: pitchY + 4,
                width: 60,
                height: 24,
            }),
        );
        svgEl.appendChild(
            createSvgElement('rect', {
                ...lineAttrs,
                x: 180 - 15,
                y: pitchY + 4,
                width: 30,
                height: 9,
            }),
        );
        svgEl.appendChild(
            createSvgElement('rect', {
                ...lineAttrs,
                x: 180 - 30,
                y: pitchY + pitchH - 28,
                width: 60,
                height: 24,
            }),
        );
        svgEl.appendChild(
            createSvgElement('rect', {
                ...lineAttrs,
                x: 180 - 15,
                y: pitchY + pitchH - 13,
                width: 30,
                height: 9,
            }),
        );

        const badgeText = createSvgElement('text', {
            x: '180',
            y: '313',
            'text-anchor': 'middle',
            'font-size': '9',
            'font-weight': '500',
            'letter-spacing': '1.5',
            fill: '#a3acbb',
        });
        badgeText.textContent = 'Arena 3D';
        svgEl.appendChild(badgeText);

        renderMiniMapOverlay();
    }

    /** Menggambar peta mini di sudut layar 3D; klik pada sektornya ikut memilih sektor. */
    function renderMiniMapOverlay() {
        if (!minimapSvgEl) {
            return;
        }
        minimapSvgEl.innerHTML = '';

        for (const sector of sectors) {
            const isSelected = uiState.selectedSectorCode === sector.code;
            const pathStr = buildWedgePath(sector.angle_start + 1.5, sector.angle_end - 1.5, 82, 114, 138, 170);
            const g = createSvgElement('g', {
                transform: 'scale(0.3333)',
            });
            const wedge = createSvgElement('path', {
                d: pathStr,
                fill: isSelected ? '#e3b44f' : '#3a455a',
                stroke: '#0d1017',
                'stroke-width': 3,
            });
            wedge.addEventListener('click', () => selectSector(sector.code));
            g.appendChild(wedge);
            minimapSvgEl.appendChild(g);
        }

        minimapSvgEl.appendChild(
            createSvgElement('rect', {
                x: '39',
                y: '41',
                width: '42',
                height: '59',
                rx: '2',
                fill: '#4c9e38',
                stroke: 'rgba(255,255,255,0.65)',
                'stroke-width': '1',
            }),
        );
    }

    /** Mengisi pilihan nomor baris untuk satu elemen select sesuai jumlah baris sektor. */
    function populateRowOptions(selectEl, sector) {
        selectEl.innerHTML = '';
        for (let r = 1; r <= sector.rows_count; r++) {
            const opt = document.createElement('option');
            opt.value = String(r);
            opt.textContent = String(r);
            if (r === uiState.rowNumber) {
                opt.selected = true;
            }
            selectEl.appendChild(opt);
        }
    }

    /** Menandai kursi terjual dan mencegah pemilihannya saat pemesanan. */
    function populateSeatOptions(selectEl, sector) {
        selectEl.innerHTML = '';
        for (let s = 1; s <= sector.seats_per_row; s++) {
            const available = canBookBlock(sector, uiState.rowNumber, s, uiState.ticketCount);
            const soldInPreview = !bookingUrl && isSeatOccupied(sector.code, uiState.rowNumber, s);
            const opt = document.createElement('option');
            opt.value = String(s);
            if (uiState.ticketCount > 1 && available) {
                opt.textContent = `${s}–${s + uiState.ticketCount - 1}`;
            } else {
                opt.textContent = available && !soldInPreview ? String(s) : `${s} (terjual)`;
            }
            if (!available) {
                opt.disabled = true;
            }
            if (s === uiState.seatNumber) {
                opt.selected = true;
            }
            selectEl.appendChild(opt);
        }
    }

    /** Menggambar denah satu baris kursi sebagai deretan tombol (kosong, terjual, dipilih). */
    function renderMiniSeatStrip(sector) {
        stripRowLabel.textContent = String(uiState.rowNumber);
        panelSeatStrip.innerHTML = '';

        for (let s = 1; s <= sector.seats_per_row; s++) {
            const occupied = isSeatOccupied(sector.code, uiState.rowNumber, s);
            const isSelected =
                s >= uiState.seatNumber && s < uiState.seatNumber + uiState.ticketCount;

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = String(s);
            btn.disabled = Boolean(bookingUrl && occupied);

            btn.className = 'at-seat';
            btn.classList.toggle('at-seat--picked', isSelected);
            btn.classList.toggle('at-seat--taken', occupied && (!bookingUrl || !isSelected));
            btn.setAttribute('aria-label', `Kursi ${s}${occupied ? ', terjual' : ''}`);
            if (!bookingUrl) {
                btn.setAttribute('aria-pressed', String(isSelected));
            }

            btn.addEventListener('click', () => {
                if (canBookBlock(sector, uiState.rowNumber, s, uiState.ticketCount)) {
                    uiState.seatNumber = s;
                    syncAllControls();
                }
            });

            panelSeatStrip.appendChild(btn);
        }
    }

    /**
     * Menyelaraskan seluruh tampilan dengan uiState: panel kursi, label, slider, peta, dan kamera 3D.
     * Dipanggil setiap kali pilihan pengguna berubah.
     */
    function syncAllControls(immediateCamera = false) {
        const sector = getSector(uiState.selectedSectorCode);
        ensureValidRowAndSeat(sector);

        panelSectorCode.textContent = sector.code;
        panelSectorName.textContent = sector.name;
        panelSectorTier.textContent = sector.tier_label;
        panelAccessGate.textContent = sector.access_gate;
        panelPriceLabel.textContent = formatRupiah(sector.price * uiState.ticketCount);

        populateRowOptions(panelRowSelect, sector);
        populateSeatOptions(panelSeatSelect, sector);
        renderMiniSeatStrip(sector);

        const timeLabel = { day: 'Siang 14:00', sunset: 'Sore 17:30', night: 'Malam 19:30' }[uiState.timeOfDay];
        const weatherLabel = { clear: 'Cerah', cloudy: 'Mendung', rain: 'Hujan' }[uiState.weather];

        povOverlayCoords.textContent = formatSeatCode(sector.code, uiState.rowNumber, uiState.seatNumber);
        povOverlayCoords.title = `${timeLabel} · ${weatherLabel}`;

        // Teks alternatif untuk pembaca layar: kanvas 3D dan pengumuman saat pilihan berubah
        const seatSpoken = `Sektor ${sector.code}, baris ${uiState.rowNumber}, kursi ${uiState.seatNumber}`;
        canvas3d.setAttribute('aria-label', `Pandangan 3D dari ${seatSpoken}, ${timeLabel.toLowerCase()}, ${weatherLabel.toLowerCase()}`);
        if (liveRegion) {
            liveRegion.textContent = bookingUrl
                ? `${seatSpoken}, ${ticketLabel(uiState.ticketCount)}, ${formatRupiah(sector.price * uiState.ticketCount)}`
                : `${seatSpoken}${isSeatOccupied(sector.code, uiState.rowNumber, uiState.seatNumber) ? ', terjual' : ''}`;
        }

        if (bookingUrl) {
            ticketQtyLabel.textContent = ticketLabel(uiState.ticketCount);
            filterMinLabel.textContent = formatRupiah(uiState.minPrice);
            filterMaxLabel.textContent = formatRupiah(uiState.maxPrice);

            const span = Math.max(1, catalogMaxPrice - catalogMinPrice);
            const leftPct = ((uiState.minPrice - catalogMinPrice) / span) * 100;
            const rightPct = 100 - ((uiState.maxPrice - catalogMinPrice) / span) * 100;
            rangeFillBar.style.left = `${leftPct}%`;
            rangeFillBar.style.right = `${rightPct}%`;
        }

        renderTopDownStadium();

        viewer3D.setSeat({
            sector,
            rowNumber: uiState.rowNumber,
            seatNumber: uiState.seatNumber,
            immediate: immediateCamera,
        });
    }

    /** Memilih kursi terjual pertama pada pratinjau, atau kursi tengah sektor. */
    function selectSector(code) {
        const sales = salesBySector.get(code);
        if (sales) {
            setSoldSeat(sales.firstSeatKey);
            syncAllControls();
            return;
        }

        uiState.selectedSectorCode = code;
        const sector = getSector(code);
        uiState.rowNumber = Math.min(14, sector.rows_count);
        uiState.seatNumber = Math.ceil(sector.seats_per_row / 2);
        syncAllControls();
    }

    /** Menandai tombol mode kamera (duduk atau tinjau) yang sedang aktif. */
    function updateCameraModeButtons(mode) {
        btnModeSeat.classList.toggle('active', mode === 'seat');
        btnModeOverview.classList.toggle('active', mode !== 'seat');
        btnModeSeat.setAttribute('aria-pressed', String(mode === 'seat'));
        btnModeOverview.setAttribute('aria-pressed', String(mode !== 'seat'));
    }

    /** Mengisi ringkasan harga dan kursi di dialog pembayaran, lalu membukanya. */
    function openCheckoutModal() {
        const sector = getSector(uiState.selectedSectorCode);
        ensureValidRowAndSeat(sector);

        const seatDisplay =
            uiState.ticketCount > 1
                ? `${uiState.seatNumber}–${uiState.seatNumber + uiState.ticketCount - 1}`
                : String(uiState.seatNumber);

        const subtotal = sector.price * uiState.ticketCount;
        const grandTotal = subtotal + SERVICE_FEE;

        checkoutSeatSummary.textContent = formatSeatCode(sector.code, uiState.rowNumber, seatDisplay);
        checkoutQtyText.textContent = ticketLabel(uiState.ticketCount);
        checkoutSubtotal.textContent = formatRupiah(subtotal);
        checkoutGrandTotal.textContent = formatRupiah(grandTotal);
        checkoutErrorBox.classList.add('d-none');
        checkoutErrorBox.textContent = '';

        checkoutDialog.showModal();
    }

    document.getElementById('btn-pay-from-panel')?.addEventListener('click', openCheckoutModal);
    document.getElementById('btn-close-checkout')?.addEventListener('click', () => checkoutDialog.close());

    document.getElementById('btn-qty-minus')?.addEventListener('click', () => {
        if (uiState.ticketCount > 1) {
            uiState.ticketCount -= 1;
            syncAllControls();
        }
    });

    document.getElementById('btn-qty-plus')?.addEventListener('click', () => {
        if (uiState.ticketCount < 4) {
            uiState.ticketCount += 1;
            syncAllControls();
        }
    });

    priceMinInput?.addEventListener('input', () => {
        const val = Number(priceMinInput.value);
        uiState.minPrice = Math.min(val, uiState.maxPrice);
        priceMinInput.value = String(uiState.minPrice);
        syncAllControls();
    });

    priceMaxInput?.addEventListener('input', () => {
        const val = Number(priceMaxInput.value);
        uiState.maxPrice = Math.max(val, uiState.minPrice);
        priceMaxInput.value = String(uiState.maxPrice);
        syncAllControls();
    });

    document.getElementById('btn-find-best-sector')?.addEventListener('click', () => {
        const matching = sectors.filter(
            (s) => s.price >= uiState.minPrice && s.price <= uiState.maxPrice,
        );
        const pick = matching.find((s) => s.code === '05') || matching[0] || sectors[0];
        if (pick) {
            selectSector(pick.code);
        }
    });

    /** Menanggapi perubahan baris dari select mana pun (panel atau bilah 3D). */
    const handleRowChange = (newRow) => {
        uiState.rowNumber = Number(newRow);
        syncAllControls();
    };

    /** Menanggapi perubahan kursi dari select mana pun (panel atau bilah 3D). */
    const handleSeatChange = (newSeat) => {
        uiState.seatNumber = Number(newSeat);
        syncAllControls();
    };

    panelRowSelect?.addEventListener('change', (e) => handleRowChange(e.target.value));
    panelSeatSelect?.addEventListener('change', (e) => handleSeatChange(e.target.value));

    btnModeSeat?.addEventListener('click', () => {
        viewer3D.setCameraMode('seat');
        updateCameraModeButtons('seat');
    });

    btnModeOverview?.addEventListener('click', () => {
        viewer3D.setCameraMode('overview');
        updateCameraModeButtons('overview');
    });

    document.getElementById('btn-3d-zoom-in')?.addEventListener('click', () => viewer3D.adjustZoom(-5));
    document.getElementById('btn-3d-zoom-out')?.addEventListener('click', () => viewer3D.adjustZoom(5));
    document.getElementById('btn-3d-reset')?.addEventListener('click', () => {
        viewer3D.setCameraMode('seat');
        updateCameraModeButtons('seat');
        viewer3D.resetLookDirection();
    });

    document.getElementById('btn-3d-fullscreen')?.addEventListener('click', () => {
        if (!container3d) {
            return;
        }
        if (document.fullscreenElement) {
            document.exitFullscreen?.();
        } else {
            container3d.requestFullscreen?.();
        }
    });

    const simTimeBtns = document.querySelectorAll('.sim-time-btn');
    const simWeatherBtns = document.querySelectorAll('.sim-weather-btn');

    /** Menandai tombol waktu dan cuaca yang sedang aktif pada simulasi 3D. */
    const updateSimButtons = () => {
        const mark = (btn, on) => {
            btn.classList.toggle('active', on);
            btn.setAttribute('aria-pressed', String(on));
        };
        simTimeBtns.forEach((btn) => mark(btn, btn.dataset.simTime === uiState.timeOfDay));
        simWeatherBtns.forEach((btn) => mark(btn, btn.dataset.simWeather === uiState.weather));
    };

    simTimeBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            uiState.timeOfDay = btn.dataset.simTime || 'day';
            viewer3D.setEnvironment({ timeOfDay: uiState.timeOfDay });
            updateSimButtons();
            syncAllControls(true);
        });
    });

    simWeatherBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            uiState.weather = btn.dataset.simWeather || 'clear';
            viewer3D.setEnvironment({ weather: uiState.weather });
            updateSimButtons();
            syncAllControls(true);
        });
    });

    checkoutForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        checkoutErrorBox.classList.add('d-none');

        const sector = getSector(uiState.selectedSectorCode);
        const formData = new FormData(checkoutForm);
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        btnSubmitBooking.disabled = true;
        btnSubmitBooking.textContent = 'Memproses tiket';

        try {
            const response = await fetch(bookingUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    match_slug: activeMatch.slug,
                    sector_code: sector.code,
                    row_number: uiState.rowNumber,
                    seat_number: uiState.seatNumber,
                    ticket_count: uiState.ticketCount,
                    buyer_name: formData.get('buyer_name'),
                    buyer_email: formData.get('buyer_email'),
                    buyer_phone: formData.get('buyer_phone'),
                    payment_method: formData.get('payment_method'),
                }),
            });

            const data = await response.json();

            if (!response.ok) {
                if (response.status === 401) {
                    window.location.href = '/login';
                    return;
                }

                const firstError =
                    (data.errors && Object.values(data.errors).flat()[0]) ||
                    data.message ||
                    'Pemesanan gagal diproses';
                checkoutErrorBox.textContent = firstError;
                checkoutErrorBox.classList.remove('d-none');
                return;
            }

            if (data.payment_url || data.ticket_url) {
                window.location.href = data.payment_url || data.ticket_url;
            }
        } catch {
            checkoutErrorBox.textContent = 'Koneksi terputus saat menerbitkan tiket';
            checkoutErrorBox.classList.remove('d-none');
        } finally {
            btnSubmitBooking.disabled = false;
            btnSubmitBooking.textContent = 'Kunci kursi & lanjut bayar';
        }
    });

    /** Menyetel sektor, baris, dan kursi aktif dari kunci kursi terjual (format sektor-baris-kursi) agar 3D bisa menunjukkannya. */
    function setSoldSeat(seatKey) {
        const [sectorCode, rowNumber, seatNumber] = seatKey.split('-');
        uiState.selectedSectorCode = sectorCode;
        uiState.rowNumber = Number(rowNumber);
        uiState.seatNumber = Number(seatNumber);
    }

    for (const button of soldSeatButtons) {
        const seatKey = button.dataset.soldSeat;
        const [sectorCode] = seatKey.split('-');
        const sales = salesBySector.get(sectorCode);
        if (sales) {
            sales.count += 1;
        } else {
            salesBySector.set(sectorCode, { count: 1, firstSeatKey: seatKey });
        }

        button.addEventListener('click', () => {
            setSoldSeat(seatKey);
            syncAllControls();
        });
    }

    if (soldSeatButtons.length) {
        setSoldSeat(soldSeatButtons[0].dataset.soldSeat);
    }
    syncAllControls(true);
});
