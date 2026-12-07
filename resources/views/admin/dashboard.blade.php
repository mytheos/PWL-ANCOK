@extends('layouts.app')

@section('title', 'Dasbor Admin — ArenaTiket')

@section('content')
<div class="container py-5" style="max-width: 880px">
    <div class="at-card p-4 p-sm-5">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <span class="at-tag at-tag--on mb-2">Panel Admin</span>
                <h1 class="h4 mb-1">Dasbor Pengelola Stadion</h1>
                <p class="small at-text-2 mb-0">Masuk sebagai {{ auth()->user()->name }} ({{ auth()->user()->email }}).</p>
            </div>
            <a href="{{ route('ticketing.index') }}" class="btn btn-quiet btn-sm">Lihat halaman suporter</a>
        </div>

        <div class="at-summary p-3 small at-text-2">
            Kontrol akses peran <span class="at-mono text-body">admin</span> sudah aktif. Modul metrik penjualan, pengelolaan jadwal pertandingan, dan daftar pemesanan akan ditambahkan pada tahap berikutnya.
        </div>
    </div>
</div>
@endsection
