@extends('layouts.app')

@section('title', 'Akses ditolak — ArenaTiket')

@section('content')
<div class="container py-5" style="max-width: 520px">
    <div class="at-card p-4 p-sm-5 text-center">
        <span class="at-mono at-accent fs-1 d-block mb-2">403</span>
        <h1 class="h4 mb-2">Akses tidak diizinkan</h1>
        <p class="small at-text-2 mb-4">
            {{ $exception->getMessage() ?: 'Peran akun kamu tidak memiliki izin untuk membuka halaman ini.' }}
        </p>

        <div class="d-flex flex-wrap justify-content-center gap-2">
            @auth
                <a href="{{ \App\Support\RoleHomeRedirect::pathFor(auth()->user()) }}" class="btn btn-accent">Kembali ke beranda peran</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-accent">Masuk akun</a>
            @endauth
            @unless(auth()->user()?->isAdmin())
                <a href="{{ route('ticketing.index') }}" class="btn btn-quiet">Lihat peta stadion</a>
            @endunless
        </div>
    </div>
</div>
@endsection
