@extends('layouts.app')

@section('title', 'Gate Check-in Petugas — ArenaTiket')

@section('content')
<div class="container py-5" style="max-width: 680px">
    <div class="at-card p-4 p-sm-5">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <span class="at-tag at-tag--on mb-2">Petugas Gate</span>
                <h1 class="h4 mb-1">Validasi Tiket Pintu Masuk</h1>
                <p class="small at-text-2 mb-0">Petugas bertugas: {{ auth()->user()->name }} ({{ auth()->user()->email }}).</p>
            </div>
            <a href="{{ route('ticketing.index') }}" class="btn btn-quiet btn-sm">Lihat beranda</a>
        </div>

        <div class="at-summary p-3 small at-text-2">
            Kontrol akses peran <span class="at-mono text-body">gate_officer</span> sudah aktif. Formulir pindai kode <span class="at-mono text-body">TKT-XXXXXX</span> dan pencatatan log masuk stadion akan ditambahkan pada tahap modul pintu masuk.
        </div>
    </div>
</div>
@endsection
