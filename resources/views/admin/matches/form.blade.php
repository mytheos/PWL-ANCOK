@extends('layouts.admin')

@section('title', ($isEdit ? 'Ubah Jadwal Pertandingan' : 'Tambah Jadwal Pertandingan').' - Admin ArenaTiket')

@section('admin_heading', $isEdit ? 'Ubah Jadwal & Harga Sektor' : 'Tambah Pertandingan')
@section('admin_subtitle', $isEdit ? "Mengubah {$match->home_team} vs {$match->away_team}" : 'Isi jadwal dan harga per sektor.')

@section('admin_content')
    @if($errors->any())
        <div class="alert alert-danger small mb-3" role="alert">
            <div class="fw-medium mb-1">Periksa kembali isian formulir:</div>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $isEdit ? route('admin.matches.update', $match) : route('admin.matches.store') }}" class="d-grid gap-4">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        <div class="at-card p-4">
            <h2 class="h6 mb-3">Informasi Pertandingan</h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="home_team" class="form-label small mb-1">Tim Tuan Rumah</label>
                    <input type="text" id="home_team" name="home_team" value="{{ old('home_team', $match->home_team) }}" class="form-control at-form-control" placeholder="Contoh: Persija Jakarta" required>
                </div>
                <div class="col-6 col-md-3">
                    <label for="home_short" class="form-label small mb-1">Singkatan Tuan Rumah</label>
                    <input type="text" id="home_short" name="home_short" value="{{ old('home_short', $match->home_short) }}" class="form-control at-form-control text-uppercase" maxlength="8" placeholder="PSJ" required>
                </div>
                <div class="col-6 col-md-3">
                    <label for="home_color" class="form-label small mb-1">Warna Tim Tuan Rumah</label>
                    <input type="color" id="home_color" name="home_color" value="{{ old('home_color', $match->home_color) }}" class="form-control form-control-color w-100" required>
                </div>

                <div class="col-md-6">
                    <label for="away_team" class="form-label small mb-1">Tim Tamu</label>
                    <input type="text" id="away_team" name="away_team" value="{{ old('away_team', $match->away_team) }}" class="form-control at-form-control" placeholder="Contoh: Persebaya Surabaya" required>
                </div>
                <div class="col-6 col-md-3">
                    <label for="away_short" class="form-label small mb-1">Singkatan Tim Tamu</label>
                    <input type="text" id="away_short" name="away_short" value="{{ old('away_short', $match->away_short) }}" class="form-control at-form-control text-uppercase" maxlength="8" placeholder="PRB" required>
                </div>
                <div class="col-6 col-md-3">
                    <label for="away_color" class="form-label small mb-1">Warna Tim Tamu</label>
                    <input type="color" id="away_color" name="away_color" value="{{ old('away_color', $match->away_color) }}" class="form-control form-control-color w-100" required>
                </div>

                <div class="col-md-4">
                    <label for="competition" class="form-label small mb-1">Kompetisi</label>
                    <input type="text" id="competition" name="competition" value="{{ old('competition', $match->competition) }}" class="form-control at-form-control" placeholder="Liga 1 Indonesia" required>
                </div>
                <div class="col-md-4">
                    <label for="stadium_name" class="form-label small mb-1">Stadion</label>
                    <input type="text" id="stadium_name" name="stadium_name" value="{{ old('stadium_name', $match->stadium_name) }}" class="form-control at-form-control" required>
                </div>
                <div class="col-md-4">
                    <label for="city" class="form-label small mb-1">Kota</label>
                    <input type="text" id="city" name="city" value="{{ old('city', $match->city) }}" class="form-control at-form-control" required>
                </div>

                <div class="col-md-4">
                    <label for="kickoff_at" class="form-label small mb-1">Tanggal &amp; Jam Kickoff</label>
                    <input
                        type="datetime-local"
                        id="kickoff_at"
                        name="kickoff_at"
                        value="{{ old('kickoff_at', $match->kickoff_at?->format('Y-m-d\TH:i')) }}"
                        class="form-control at-form-control"
                        required
                    >
                </div>
                <div class="col-md-4">
                    <label for="kickoff_label" class="form-label small mb-1">Label Tampilan Jadwal (opsional)</label>
                    <input type="text" id="kickoff_label" name="kickoff_label" value="{{ old('kickoff_label', $match->kickoff_label) }}" class="form-control at-form-control" placeholder="Otomatis jika dikosongkan">
                </div>
                <div class="col-md-4">
                    <label for="status" class="form-label small mb-1">Status Pertandingan</label>
                    <select id="status" name="status" class="form-select at-form-control" required>
                        @foreach(['upcoming' => 'Akan Datang', 'ongoing' => 'Berlangsung', 'finished' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $match->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12">
                    <div class="form-check">
                        <input type="checkbox" id="is_featured" name="is_featured" value="1" class="form-check-input" @checked((bool) old('is_featured', $match->is_featured))>
                        <label for="is_featured" class="form-check-label small">Jadikan pertandingan utama di halaman depan suporter</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="at-card p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h6 mb-0">Harga Tiket per Sektor (12 Sektor)</h2>
                    <span class="small at-text-2">Perubahan harga hanya berlaku untuk pembelian baru; kursi yang sudah terjual tetap mempertahankan harga saat transaksi.</span>
                </div>
            </div>

            <div class="row g-3">
                @foreach($sectors as $sector)
                    <div class="col-sm-6 col-lg-4">
                        <div class="at-summary p-3 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="sector_price_{{ $sector->id }}" class="form-label small fw-medium mb-0">
                                    <span class="at-mono">S{{ $sector->code }}</span> · {{ $sector->name }}
                                </label>
                                <span class="small at-text-3">{{ $sector->tier_label }}</span>
                            </div>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">Rp</span>
                                <input
                                    type="number"
                                    id="sector_price_{{ $sector->id }}"
                                    name="sector_prices[{{ $sector->id }}]"
                                    value="{{ old('sector_prices.'.$sector->id, $pricesBySectorId[$sector->id] ?? $sector->default_price) }}"
                                    class="form-control at-form-control at-num"
                                    min="10000"
                                    step="5000"
                                    required
                                >
                            </div>
                            <div class="small at-text-3 mt-1">{{ $sector->total_rows }} baris x {{ $sector->seats_per_row }} kursi · Pintu {{ $sector->gate_code }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center">
            <a href="{{ route('admin.matches.index') }}" class="btn btn-quiet">Batal</a>
            <button type="submit" class="btn btn-accent px-4">
                {{ $isEdit ? 'Simpan Perubahan Jadwal' : 'Simpan Jadwal Baru' }}
            </button>
        </div>
    </form>
@endsection
