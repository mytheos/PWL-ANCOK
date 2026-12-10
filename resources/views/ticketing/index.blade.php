@extends('layouts.app')

@section('title', $state['activeMatch']['home_team'].' vs '.$state['activeMatch']['away_team'].' — ArenaTiket')
@section('description', $previewOnly ? 'Pratinjau peta stadion dan pandangan 3D dari kursi.' : 'Pilih sektor di peta stadion, lihat pandangan 3D dari kursimu pada siang, sore, atau malam, lalu pesan tiket '.$state['activeMatch']['home_team'].' vs '.$state['activeMatch']['away_team'].'.')
@section('bookings_count', (string) count($state['recentBookings']))

@section('content')
@php
    // Ringkasan yang dipakai beberapa partial: laga aktif, daftar sektor, dan rentang harga katalog
    $activeMatch = $state['activeMatch'];
    $sectors = $state['sectors'];
    $prices = array_column($sectors, 'price');
    $minPrice = min($prices);
    $maxPrice = max($prices);
@endphp

{{-- Seluruh state halaman dikirim ke JS lewat data-state; JS membacanya di arenatiket.js --}}
<div id="stadium-app" data-state='@json($state)' @unless($previewOnly) data-booking-url="{{ route('bookings.store') }}" @endunless>
    @include('ticketing.partials.hero')

    <section id="seksi-peta" @class(['container pb-5', 'at-admin-container' => $previewOnly])>
        <div class="row g-4 align-items-start">
            {{-- Kiri: panggung 3D; menempel saat halaman digulir di layar lebar. Di ponsel tampil paling atas --}}
            <div class="col-lg-7 at-stage">
                @include('ticketing.partials.viewer-3d')
            </div>

            {{-- Kanan: satu kartu kontrol dari peta sampai tombol pesan --}}
            <div class="col-lg-5">
                <div class="at-card">
                    @include('ticketing.partials.map')
                    @include('ticketing.partials.seat-panel')
                </div>
            </div>
        </div>
    </section>

    {{-- Pengumuman untuk pembaca layar saat pilihan kursi berubah (diisi JS) --}}
    <p id="at-live" class="visually-hidden" aria-live="polite"></p>
</div>

@unless($previewOnly)
    @include('ticketing.partials.checkout')
@endunless
@endsection

@push('scripts')
    {{-- Modul biasa tanpa build; arenatiket.js mengimpor stadion-3d.js secara relatif --}}
    <script type="module" src="{{ asset('js/arenatiket.js') }}"></script>
@endpush
