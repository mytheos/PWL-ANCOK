@extends('layouts.app')

@section('title', 'Masuk akun — ArenaTiket')

@section('content')
<div class="container py-5" style="max-width: 460px">
    <div class="at-card p-4 p-sm-5">
        <div class="mb-4">
            <span class="at-tag at-tag--on mb-2">Akses akun</span>
            <h1 class="h4 mb-1">Masuk ke ArenaTiket</h1>
            <p class="small at-text-2 mb-0">Masuk sebagai suporter, petugas pintu masuk, atau admin.</p>
        </div>

        @if(session('status'))
            <div class="alert alert-success py-2 small mb-3" role="alert">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="d-grid gap-3">
            @csrf

            <div>
                <label for="email" class="form-label small mb-1">Surel</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    class="form-control at-form-control @error('email') is-invalid @enderror"
                    required
                    autofocus
                    autocomplete="email"
                    placeholder="nama@contoh.id"
                >
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="password" class="form-label small mb-1">Kata sandi</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control at-form-control @error('password') is-invalid @enderror"
                    required
                    autocomplete="current-password"
                    placeholder="Masukkan kata sandi"
                >
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))>
                <label class="form-check-label small at-text-2" for="remember">Ingat sesi saya di peramban ini</label>
            </div>

            <button type="submit" class="btn btn-accent py-2 mt-1">Masuk</button>
        </form>

        <p class="small at-text-2 text-center mt-4 mb-0">
            Belum punya akun suporter?
            <a href="{{ route('register') }}" class="text-decoration-none">Daftar sekarang</a>
        </p>
    </div>

    <div class="at-card p-3 mt-3 small">
        <p class="at-text-3 mb-2">Akun contoh dari seeder basis data (kata sandi: <span class="at-mono text-body">password</span>):</p>
        <div class="d-grid gap-1 at-text-2">
            <div class="d-flex justify-content-between gap-2">
                <span>Suporter</span>
                <span class="at-mono text-body">suporter@arenatiket.id</span>
            </div>
            <div class="d-flex justify-content-between gap-2">
                <span>Petugas gate</span>
                <span class="at-mono text-body">gate@arenatiket.id</span>
            </div>
            <div class="d-flex justify-content-between gap-2">
                <span>Admin</span>
                <span class="at-mono text-body">admin@arenatiket.id</span>
            </div>
        </div>
    </div>
</div>
@endsection
