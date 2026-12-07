@extends('layouts.app')

@section('title', 'Halaman tidak ditemukan — ArenaTiket')

@section('content')
<div class="container py-5" style="max-width: 520px">
    <div class="at-card p-4 p-sm-5 text-center">
        <span class="at-mono at-accent fs-1 d-block mb-2">404</span>
        <h1 class="h4 mb-2">Halaman atau tiket tidak ditemukan</h1>
        <p class="small at-text-2 mb-4">
            Tautan yang kamu buka tidak tersedia atau kode pemesanan tidak terdaftar.
        </p>
        <a href="{{ route('ticketing.index') }}" class="btn btn-accent">Kembali ke peta stadion</a>
    </div>
</div>
@endsection
