@extends('layouts.app')

@section('title', 'Daftar akun suporter — ArenaTiket')

@section('content')
<div class="container py-5" style="max-width: 480px">
    <div class="at-card p-4 p-sm-5">
        <div class="mb-4">
            <span class="at-tag at-tag--on mb-2">Pendaftaran suporter</span>
            <h1 class="h4 mb-1">Buat akun ArenaTiket</h1>
            <p class="small at-text-2 mb-0">Daftar sekali untuk memesan kursi dan menyimpan seluruh e-tiketmu.</p>
        </div>

        <form method="POST" action="{{ route('register.store') }}" class="d-grid gap-3">
            @csrf

            <div>
                <label for="name" class="form-label small mb-1">Nama lengkap</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    class="form-control at-form-control @error('name') is-invalid @enderror"
                    required
                    autofocus
                    autocomplete="name"
                    placeholder="Contoh: Theo Pratama"
                >
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="email" class="form-label small mb-1">Surel</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    class="form-control at-form-control @error('email') is-invalid @enderror"
                    required
                    autocomplete="email"
                    placeholder="nama@contoh.id"
                >
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="phone" class="form-label small mb-1">Nomor telepon</label>
                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    value="{{ old('phone') }}"
                    class="form-control at-form-control @error('phone') is-invalid @enderror"
                    required
                    autocomplete="tel"
                    placeholder="081234567890"
                >
                @error('phone')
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
                    autocomplete="new-password"
                    placeholder="Minimal 8 karakter"
                >
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="form-label small mb-1">Konfirmasi kata sandi</label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    class="form-control at-form-control"
                    required
                    autocomplete="new-password"
                    placeholder="Ulangi kata sandi"
                >
            </div>

            <button type="submit" class="btn btn-accent py-2 mt-1">Daftar sebagai suporter</button>
        </form>

        <p class="small at-text-2 text-center mt-4 mb-0">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="text-decoration-none">Masuk di sini</a>
        </p>
    </div>
</div>
@endsection
