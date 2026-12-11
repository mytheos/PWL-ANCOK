# Alur Sistem ArenaTiket

Catatan cara kerja aplikasi dari sisi pengguna sampai ke database.
Sumber: `routes/web.php`, controller, dan `StadiumTicketingService` di branch `main` (commit `58c84d2`).

## Ringkasan satu kalimat

Suporter memilih kursi di peta, melihat pandangan 3D, memesan, membayar dalam 15 menit, lalu memakai e-tiket yang dipindai petugas di pintu. Admin mengelola laga dan melihat penjualan.

## Tiga peran

| Peran | Dibuat dari | Setelah login diarahkan ke | Hak akses |
|---|---|---|---|
| `supporter` | Daftar sendiri di `/register` | `/` (beranda) | Pesan, bayar, lihat tiket sendiri |
| `gate_officer` | Seed (`gate@arenatiket.id`) | `/gate/checkin` | Periksa tiket di pintu |
| `admin` | Seed (`admin@arenatiket.id`) | `/admin` | Kelola laga, harga, lihat pemesanan |

Pembatasnya adalah middleware `role:` (`EnsureUserHasRole`). Salah peran → halaman 403. Belum login → diarahkan ke `/login`.

## Alur suporter

1. **Tamu membuka `/`**: melihat halaman landing (`ticketing.landing`). Peta dan 3D bisa dilihat di `/stadion` tanpa login.
2. **Daftar atau masuk**: `/register` selalu membuat role `supporter`. Setelah login kembali ke beranda.
3. **Pilih laga, sektor, baris, kursi**: semua di browser (`arenatiket.js`). Data awal datang dari server lewat `data-state` pada `#stadium-app`.
4. **Lihat 3D dari kursi**: `stadium-3d.js` (WebGL) menghitung posisi mata dari sektor, baris, dan kursi yang dipilih.
5. **Checkout**: tombol "Pesan kursi ini" mengirim `POST /pemesanan` berisi laga, sektor, baris, kursi awal, jumlah tiket (1–4), dan data pembeli.
6. **Backend membuat pemesanan `pending`**:
   - memeriksa sektor dan baris ada, serta kursi cukup untuk jumlah tiket yang berjejer
   - memeriksa kursi belum terjual
   - mengunci laga dalam transaksi, lalu mencatat `bookings` dan `booked_seats`
   - total = harga × jumlah tiket + biaya layanan Rp10.000
   - `expires_at` = sekarang + 15 menit
7. **Halaman pembayaran** `/pembayaran/{kode}`: konfirmasi bayar atau batal.
   - Konfirmasi → status `paid`, `paid_at` terisi, lanjut ke e-tiket.
   - Batal → status `cancelled`, kursi dilepas.
   - Lewat 15 menit → status `expired`, kursi dilepas otomatis oleh `expireStaleBookings()`.
8. **E-tiket** `/tiket/{kode}`: kode pemesanan, kursi (format `S05 · B14 · K18`), dan barcode. Daftar tiket ada di `/tiket`.

## Alur petugas gerbang

Halaman `/gate/checkin`. Petugas memasukkan kode tiket, lalu `GateCheckinController::verify` memutuskan:

| Kondisi | Hasil | `checkin_logs.status` | Efek ke `bookings` |
|---|---|---|---|
| Kode tidak ada | Tidak valid | `invalid` | tidak ada |
| Ada, tapi bukan `paid` (pending, expired, cancelled) | Tidak valid | `invalid` | tidak ada |
| `paid` dan `checked_in_at` sudah terisi | Sudah dipakai | `already_used` | tidak ada |
| `paid` dan belum dipakai | Lolos | `valid` | `checked_in_at` diisi |

Setiap percobaan, berhasil atau gagal, dicatat sebagai satu baris di `checkin_logs` bersama petugas dan waktunya. Proses berjalan dalam transaksi dengan `lockForUpdate` supaya dua petugas tidak bisa meloloskan tiket yang sama bersamaan.

## Alur admin

| Halaman | Isi |
|---|---|
| `/admin` | Metrik penjualan dan keterisian |
| `/admin/pertandingan` | Tambah, ubah, hapus jadwal laga dan harga per sektor |
| `/admin/pemesanan` | Daftar pemesanan dengan filter |
| `/stadion` | Admin melihat peta dalam mode pratinjau, tanpa bisa memesan |

## Siklus status pemesanan

```
pending ──bayar──▶ paid ──dipindai di gerbang──▶ checked_in_at terisi
   │
   ├──batal──────▶ cancelled
   └──15 menit───▶ expired
```

Kursi hanya "terkunci" saat `pending` dan `paid`. Pada `cancelled` dan `expired`, kursi kembali bisa dibeli.

## Peta database

- `users` memesan lewat `bookings` untuk satu `matches`.
- Tiap kursi satu baris di `booked_seats`, terhubung ke `stadium_sectors`.
- Harga per laga per sektor ada di `match_sector_prices`. Harga saat beli disalin ke `booked_seats.price`.
- Kursi tidak bisa ganda karena ada kunci unik gabungan (laga, sektor, baris, kursi, aktif).
- `checkin_logs` mencatat tiap pindaian petugas.

Diagram lengkap: `docs/db-erd.html`.

## Peta berkas penting

| Bagian | Berkas |
|---|---|
| Rute dan pembatas role | `routes/web.php`, `app/Http/Middleware/EnsureUserHasRole.php` |
| Pesan, bayar | `BookingController`, `PaymentController` |
| Aturan bisnis kursi dan harga | `app/Services/StadiumTicketingService.php` |
| Login dan daftar | `AuthController`, `app/Support/RoleHomeRedirect.php` |
| Petugas gerbang | `GateCheckinController`, `resources/views/gate/checkin.blade.php` |
| Admin | `AdminDashboardController`, `AdminMatchController`, `AdminBookingController` |
| Peta dan 3D | `public/js/arenatiket.js`, `public/js/stadium-3d.js` |
| Tampilan | `resources/views/**`, `public/css/arenatiket.css` |

## Batasan yang masih ada

- Kursi hanya bisa dipilih **berjejer** dalam satu baris. Backend menurunkan kursi dengan `range(awal, awal + jumlah - 1)`.
- Maksimal 4 tiket per pemesanan.
- Pembayaran adalah simulasi konfirmasi, bukan gateway pembayaran sungguhan.
