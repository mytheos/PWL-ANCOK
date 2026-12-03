# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users
Penggemar sepak bola yang membeli tiket stadion dan ingin tahu seperti apa pandangan dari kursinya sebelum membayar. Contoh dalam README: Raka, yang membeli dua tiket derby akhir pekan di Gelora Bung Karno dan membandingkan baris rendah di belakang gawang dengan kursi tinggi di tengah lapangan, termasuk silau matahari sore dan hujan malam.

Audiens kedua adalah operator stadion. Sisi operator (pengelolaan laga, harga sektor, check-in) belum punya UI; basis datanya sudah menyiapkan tabel `checkin_logs`. Jangan menggambarkan fitur operator sebagai sudah ada.

## Product Purpose
ArenaTiket menjual tiket kursi stadion lewat peta sektor dan pratinjau 3D dari kursi yang dipilih. Pembeli memilih laga, sektor, baris, dan kursi, melihat pandangan dari kursi itu pada siang, sore, atau malam dan pada cuaca cerah, mendung, atau hujan, lalu membayar dan menerima e-tiket. Keberhasilan: pembeli yakin dengan kursinya sebelum membayar.

## Positioning
Situs tiket lain menampilkan oval datar bernama "Sektor 05", harga, dan pilihan nomor baris. ArenaTiket menaruh kamera tepat di posisi kursi, sehingga tinggi, atap, pagar, dan cahaya terlihat sebelum membeli. Peta 2D dan stadion 3D memakai kontur yang sama.

## Operating Context
Dipakai di browser, di desktop maupun ponsel. Alur: pilih laga, pilih sektor di peta, pilih baris dan kursi, tinjau 3D, checkout, terima e-tiket yang bisa dicetak. Antarmuka berbahasa Indonesia. Proyek ini tugas kuliah PWL yang dinilai lewat demo dan presentasi.

## Capabilities and Constraints
- Tiga laga contoh, 12 sektor, 1 sampai 4 kursi bersebelahan per pemesanan.
- Mesin 3D dibuat sendiri dengan WebGL, tanpa pustaka 3D dan tanpa aset 3D unduhan.
- Pembayaran hanya simulasi: tiga metode, tanpa gateway, tiket langsung berstatus lunas.
- Basis data mencegah pemesanan ganda; tanpa basis data, pemesanan jatuh ke sesi browser.
- Belum ada akun pengguna, UI admin, ataupun UI check-in.
- Pada branch `frontend`, tampilan memakai Bootstrap 5.3 dari CDN tanpa build, ditambah satu berkas CSS dan JS biasa.

## Brand Commitments
Nama produk tetap "ArenaTiket". Logo boleh digambar ulang dan tidak wajib mengikuti `.github/assets/arenatiket-mark.svg`. Tidak ada warna atau huruf merek yang mengikat.

## Evidence on Hand
README dengan tujuh tangkapan layar di `.github/assets/` (peta, tiga pandangan 3D, tinjauan stadion, e-tiket) dan `PRD-ArenaTiket.pdf`. Tidak ada testimoni, data pengguna, jumlah penjualan, atau harga resmi; jangan mengarangnya. Harga sektor (Rp 175.000 sampai Rp 850.000) adalah data contoh.

## Product Principles
- Kursi yang dipilih harus terlihat, bukan hanya disebut nomornya.
- Peta dan 3D selalu satu kenyataan yang sama: memilih di salah satunya memperbarui yang lain.
- Janji hanya sebatas yang bisa ditunjukkan: pembayaran simulasi dan fitur operator belum ada, dan tidak boleh tampak sudah ada.
- Pembeli tidak boleh mendapat kursi yang sudah terjual.
- Tetap ringan dan bisa dijalankan tanpa langkah build.
