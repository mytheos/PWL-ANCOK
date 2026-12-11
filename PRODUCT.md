# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users
Penggemar sepak bola (`supporter`) yang membeli tiket stadion dan ingin tahu seperti apa pandangan dari kursinya sebelum membayar. Contoh dalam README: Raka, yang membeli dua tiket derby akhir pekan di Gelora Bung Karno dan membandingkan baris rendah di belakang gawang dengan kursi tinggi di tengah lapangan, termasuk silau matahari sore dan hujan malam.

Audiens kedua adalah petugas pintu masuk (`gate_officer`) yang memverifikasi tiket per pertandingan lewat kamera, galeri QR, atau pencarian kode tiket lunas di `/gate/checkin`, serta administrator stadion (`admin`) yang mengelola jadwal laga, harga per sektor, daftar pemesanan, metrik keterisian, dan riwayat check-in di `/admin`.

## Product Purpose
ticketqu menjual tiket kursi stadion lewat peta sektor 2D dan pratinjau 3D dari kursi yang dipilih. Pembeli memilih laga, sektor, baris, dan kursi, melihat pandangan dari kursi itu pada siang, sore, atau malam dan pada cuaca cerah, mendung, atau hujan, lalu menahan kursi selama 15 menit untuk menyelesaikan pembayaran dan menerima e-tiket ber-QR. Keberhasilan: pembeli yakin dengan kursinya sebelum membayar, dan operator dapat memverifikasi tiket serta memantau okupansi secara akurat.

## Positioning
Situs tiket lain menampilkan oval datar bernama "Sektor 05", harga, dan pilihan nomor baris. ticketqu menaruh kamera tepat di posisi kursi, sehingga tinggi, atap, pagar, dan cahaya terlihat sebelum membeli. Peta 2D dan stadion 3D memakai kontur yang sama.

## Operating Context
Dipakai di browser, di desktop maupun ponsel. Alur suporter: buka beranda landing, masuk/daftar, pilih laga di `/stadion`, pilih sektor di peta, pilih baris dan kursi, tinjau 3D, checkout (hold 15 menit), konfirmasi pembayaran, terima e-tiket QR yang bisa dicetak dan dipindai petugas di gerbang. Antarmuka berbahasa Indonesia. Proyek ini tugas kuliah PWL yang dinilai lewat demo dan presentasi.

## Capabilities and Constraints
- Tiga laga contoh, 12 sektor, 1 sampai 4 kursi bersebelahan per pemesanan.
- Mesin 3D dibuat sendiri dengan WebGL murni (`public/js/stadium-3d.js`), tanpa pustaka 3D dan tanpa aset 3D unduhan.
- Pembayaran hanya simulasi: hold kursi 15 menit dengan konfirmasi/pembatalan langsung tanpa payment gateway eksternal.
- Basis data mencegah pemesanan ganda lewat transaksi + `lockForUpdate` + kunci unik kursi aktif; hold kedaluwarsa dilepas otomatis.
- Tiga peran aktif dengan middleware RBAC: `supporter`, `gate_officer` (QR kamera atau galeri, pencarian kode, dan hitungan check-in per pertandingan), dan `admin` (dasbor metrik, CRUD laga & harga sektor, filter pemesanan, riwayat check-in, pratinjau kursi terjual di `/stadion`).
- Tampilan memakai Bootstrap 5.3 dari CDN tanpa langkah build, ditambah berkas CSS dan JS di `public/`.

## Brand Commitments
Nama produk tetap "ticketqu". Logo boleh digambar ulang dan tidak wajib mengikuti `.github/assets/arenatiket-mark.svg`. Tidak ada warna atau huruf merek yang mengikat.

## Evidence on Hand
README dengan tujuh tangkapan layar di `.github/assets/` (peta, tiga pandangan 3D, tinjauan stadion, e-tiket), dokumentasi alur sistem (`docs/alur-sistem.md`), ERD (`docs/db-erd.html`), dan `PRD-ArenaTiket.pdf`. Tidak ada testimoni, data pengguna, jumlah penjualan, atau harga resmi; jangan mengarangnya. Harga sektor (Rp 175.000 sampai Rp 850.000) adalah data contoh.

## Product Principles
- Kursi yang dipilih harus terlihat, bukan hanya disebut nomornya.
- Peta dan 3D selalu satu kenyataan yang sama: memilih di salah satunya memperbarui yang lain.
- Janji hanya sebatas yang bisa ditunjukkan: pembayaran masih berupa simulasi konfirmasi dan tidak boleh digambarkan sebagai integrasi gateway sungguhan.
- Pembeli tidak boleh mendapat kursi yang sudah terjual atau sedang ditahan pembeli lain.
- Tetap ringan dan bisa dijalankan tanpa langkah build.
