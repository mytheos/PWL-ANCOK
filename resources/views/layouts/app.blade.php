<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('description', 'ArenaTiket: pilih sektor di peta stadion, lihat pandangan 3D dari kursimu, lalu pesan tiket.')">
    <title>@yield('title', 'ArenaTiket — Tiket stadion dengan pratinjau 3D')</title>

    {{-- Bootstrap 5.3, Bootstrap Icons, dan font lewat CDN: tanpa langkah build --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600|instrument-serif:400,400i|jetbrains-mono:400,500&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/arenatiket.css') }}">
</head>
<body class="d-flex flex-column min-vh-100">
    {{-- Navigasi atas: logo, tautan yang sudah ada, satu tombol --}}
    <nav class="navbar navbar-expand-md sticky-top at-nav no-print">
        <div class="container">
            <a class="at-brand" href="{{ route('ticketing.index') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 7.5l8.25-4.5 8.25 4.5v9l-8.25 4.5-8.25-4.5v-9z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 7.5L12 12m0 0l8.25-4.5M12 12v9" />
                </svg>
                <span>ArenaTiket</span>
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#nav-menu" aria-controls="nav-menu" aria-expanded="false" aria-label="Buka menu">
                <i class="bi bi-list fs-4"></i>
            </button>

            <div class="collapse navbar-collapse" id="nav-menu">
                <ul class="navbar-nav ms-md-auto align-items-md-center gap-md-1">
                    @auth
                        <li class="nav-item"><a class="nav-link" href="{{ route('ticketing.stadium') }}#seksi-pertandingan">Jadwal laga</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('ticketing.stadium') }}#seksi-peta">Peta dan kursi</a></li>

                        @if(auth()->user()->isSupporter())
                            <li class="nav-item ms-md-2 mt-2 mt-md-0">
                                <a class="btn btn-quiet btn-sm d-inline-flex align-items-center gap-2" href="{{ route('bookings.index') }}">
                                    Tiket saya
                                    <span id="recent-bookings-badge" class="at-count">@yield('bookings_count', '0')</span>
                                </a>
                            </li>
                        @elseif(auth()->user()->isAdmin())
                            <li class="nav-item ms-md-2 mt-2 mt-md-0">
                                <a class="btn btn-quiet btn-sm" href="{{ route('admin.dashboard') }}">Dasbor Admin</a>
                            </li>
                        @elseif(auth()->user()->isGateOfficer())
                            <li class="nav-item ms-md-2 mt-2 mt-md-0">
                                <a class="btn btn-quiet btn-sm" href="{{ route('gate.index') }}">Gate Check-in</a>
                            </li>
                        @endif

                        <li class="nav-item ms-md-2 mt-2 mt-md-0 d-flex align-items-center gap-2">
                            <span class="at-tag">{{ auth()->user()->name }} · {{ \App\Support\RoleHomeRedirect::labelFor(auth()->user()) }}</span>
                            <form method="POST" action="{{ route('logout') }}" class="m-0">
                                @csrf
                                <button type="submit" class="btn btn-quiet btn-sm">Keluar</button>
                            </form>
                        </li>
                    @else
                        <li class="nav-item"><a class="nav-link" href="{{ route('ticketing.index') }}#contoh-tampilan">Contoh 3D</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('ticketing.index') }}#jadwal-laga">Jadwal laga</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('ticketing.stadium') }}">Peta interaktif</a></li>
                        <li class="nav-item ms-md-2 mt-2 mt-md-0 d-flex align-items-center gap-2">
                            <a class="btn btn-quiet btn-sm" href="{{ route('login') }}">Masuk</a>
                            <a class="btn btn-accent btn-sm" href="{{ route('register') }}">Daftar</a>
                        </li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <main class="flex-grow-1">
        @yield('content')
    </main>

    <footer class="border-top no-print py-4 at-text-2 small">
        <div class="container d-flex flex-column flex-sm-row justify-content-between gap-2">
            <span>ArenaTiket · pilih sektor, lihat pandangan dari kursi, lalu beli</span>
            <span class="d-flex gap-3">
                <a class="at-footlink" href="{{ route('ticketing.stadium') }}">Peta stadion</a>
                @auth
                    @if(auth()->user()->isSupporter())
                        <a class="at-footlink" href="{{ route('bookings.index') }}">Riwayat tiket</a>
                    @elseif(auth()->user()->isAdmin())
                        <a class="at-footlink" href="{{ route('admin.dashboard') }}">Dasbor Admin</a>
                    @elseif(auth()->user()->isGateOfficer())
                        <a class="at-footlink" href="{{ route('gate.index') }}">Gate Check-in</a>
                    @endif
                @else
                    <a class="at-footlink" href="{{ route('login') }}">Masuk akun</a>
                @endauth
            </span>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
