---
name: ArenaTiket
description: Tiket stadion dengan pratinjau 3D dari kursi, dalam ruang kontrol malam pertandingan yang tenang dengan satu aksen emas.
colors:
  pitch-night: "#0d1017"
  pitch-night-surface: "#141923"
  pitch-night-raised: "#1b212d"
  hairline: "rgba(232, 235, 240, 0.09)"
  chalk: "#e8ebf0"
  chalk-secondary: "#a3acbb"
  chalk-muted: "#7f889a"
  floodlight-gold: "#e3b44f"
  floodlight-gold-hover: "#ecc473"
  gold-ink: "#161106"
  sector-available: "#2a3342"
  turf-green: "#2c8a59"
  paid-green: "#3fa774"
  alert-coral: "#e07a6e"
  ticket-paper: "#f1eee6"
  ticket-ink: "#1b1d22"
  ticket-muted: "#626670"
  ticket-meta: "#4a5262"
  ticket-paid: "#1f7a4f"
  white: "#ffffff"
  sector-hover: "#3a455a"
  sector-idle: "#242c3a"
  sector-label: "#d5dbe6"
  sector-picked-turf: "#339a65"
  turf-stripe: "#4c9e38"
  minimap-sky: "#76b0e8"
  scrim: "rgba(5, 7, 11, 0.7)"
  shadow-soft: "rgba(0, 0, 0, 0.35)"
  on-photo: "rgba(255, 255, 255, 0.9)"
  on-photo-muted: "rgba(255, 255, 255, 0.65)"
typography:
  display:
    fontFamily: "Instrument Sans, system-ui, sans-serif"
    fontSize: "1.75rem"
    fontWeight: 500
    lineHeight: 1.2
    letterSpacing: "-0.01em"
  headline:
    fontFamily: "Instrument Sans, system-ui, sans-serif"
    fontSize: "1.25rem"
    fontWeight: 500
    lineHeight: 1.2
    letterSpacing: "-0.01em"
  title:
    fontFamily: "Instrument Sans, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 500
    lineHeight: 1.3
  body:
    fontFamily: "Instrument Sans, system-ui, sans-serif"
    fontSize: "0.9375rem"
    fontWeight: 400
    lineHeight: 1.5
  lead:
    fontFamily: "Instrument Sans, system-ui, sans-serif"
    fontSize: "1.0625rem"
    fontWeight: 500
    lineHeight: 1.3
  compact:
    fontFamily: "Instrument Sans, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 400
    lineHeight: 1.4
  label:
    fontFamily: "Instrument Sans, system-ui, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 400
    lineHeight: 1.4
  seat-code:
    fontFamily: "JetBrains Mono, ui-monospace, monospace"
    fontSize: "0.8125rem"
    fontWeight: 400
    lineHeight: 1.4
    fontFeature: "tnum"
rounded:
  barcode-bar: "1px"
  chip: "2px"
  seat: "6px"
  control: "8px"
  field: "12px"
  card: "16px"
spacing:
  xs: "4px"
  sm: "8px"
  md: "12px"
  lg: "16px"
  xl: "24px"
  section: "48px"
components:
  button-accent:
    backgroundColor: "{colors.floodlight-gold}"
    textColor: "{colors.gold-ink}"
    rounded: "{rounded.control}"
    padding: "8px 24px"
  button-accent-hover:
    backgroundColor: "{colors.floodlight-gold-hover}"
  button-quiet:
    backgroundColor: "transparent"
    textColor: "{colors.chalk}"
    rounded: "{rounded.control}"
    padding: "8px 24px"
  button-quiet-hover:
    backgroundColor: "{colors.pitch-night-raised}"
  card:
    backgroundColor: "{colors.pitch-night-surface}"
    textColor: "{colors.chalk}"
    rounded: "{rounded.card}"
    padding: "24px"
  field:
    backgroundColor: "{colors.pitch-night-raised}"
    textColor: "{colors.chalk}"
    rounded: "{rounded.field}"
    padding: "8px 12px"
  seat-code:
    backgroundColor: "{colors.pitch-night-raised}"
    textColor: "{colors.chalk}"
    typography: "{typography.seat-code}"
    rounded: "{rounded.seat}"
    padding: "2px 8px"
  seat-button:
    backgroundColor: "{colors.pitch-night-raised}"
    textColor: "{colors.chalk}"
    rounded: "{rounded.seat}"
    height: "28px"
  seat-button-picked:
    backgroundColor: "{colors.floodlight-gold}"
    textColor: "{colors.gold-ink}"
  ticket:
    backgroundColor: "{colors.ticket-paper}"
    textColor: "{colors.ticket-ink}"
    rounded: "{rounded.card}"
---

# Design System: ArenaTiket

## Overview

**Creative North Star: "The Matchday Control Room"**

ArenaTiket terasa seperti panel di ruang kontrol stadion pada malam pertandingan: gelap, tenang, presisi, dan hangat. Semua permukaan bersemu biru malam dan sunyi, supaya dua hal yang memang menjual produk ini bisa bersuara: peta sektor dan pandangan 3D dari kursi. Hanya dua bagian itu yang boleh berwarna kaya. Selebihnya adalah tinta kapur di atas malam.

Emas dipakai sedikit. Ia menandai satu hal pada satu waktu: kursi atau sektor yang sedang dipilih, aksi bayar, dan angka yang paling penting. Kepadatan sedang: kartu lega, jarak mengikuti grid 4px, dan informasi dikelompokkan menurut langkah (peta, rincian kursi, pandangan 3D). Teks memakai kalimat biasa, tanpa huruf kapital berjarak lebar.

**Key Characteristics:**
- Permukaan gelap bersemu biru, tiga lapis: latar, kartu, dan elemen terangkat.
- Satu aksen emas, dipakai jarang.
- Kode kursi dalam huruf mono kecil, mirip keycap, sebagai tanda khas produk.
- Kedalaman dari selisih permukaan dan garis tipis, bukan bayangan.
- Tiket elektronik tampil sebagai kertas terang di atas halaman gelap.

## Colors

Palet malam stadion: netral gelap bersemu biru, kapur sebagai teks, satu emas sebagai aksen. Hijau dan koral hanya membawa makna.

### Primary
- **Floodlight Gold** (#e3b44f): aksen tunggal. Tombol utama, sektor dan kursi terpilih, total harga, dan kode sektor besar. Teks di atasnya memakai Gold Ink (#161106) agar kontras tetap terbaca. Hover menjadi #ecc473.

### Neutral
- **Pitch-Night** (#0d1017): latar halaman dan bilah navigasi.
- **Pitch-Night Surface** (#141923): kartu dan dialog.
- **Pitch-Night Raised** (#1b212d): kolom isian, tombol kursi, dan elemen yang terangkat satu langkah dari kartu.
- **Hairline** (rgba(232, 235, 240, 0.09)): semua garis tepi dan pemisah.
- **Chalk** (#e8ebf0): teks utama.
- **Chalk Secondary** (#a3acbb): teks pendukung dan keterangan.
- **Chalk Muted** (#7f889a): label kecil dan meta.
- **Sector Available** (#2a3342): sektor di peta yang masuk rentang harga.

### Semantic
- **Turf Green** (#2c8a59): lapangan pada peta sektor saja.
- **Paid Green** (#3fa774): status lunas pada tiket.
- **Alert Coral** (#e07a6e): galat pemesanan.

### Tiket
- **Ticket Paper** (#f1eee6) dan **Ticket Ink** (#1b1d22): hanya untuk halaman e-tiket.

### Named Rules
**The One Gold Rule.** Emas menandai satu pilihan pada satu waktu. Jika dua hal di layar yang sama sama-sama emas, salah satunya salah.

**The Two Moments Rule.** Warna kaya hanya boleh ada di peta sektor dan kanvas 3D. Antarmuka di sekelilingnya tetap netral.

## Typography

**Display Font:** Instrument Sans (dengan system-ui sebagai cadangan)
**Body Font:** Instrument Sans
**Label/Mono Font:** JetBrains Mono (dengan ui-monospace sebagai cadangan)

**Character:** Instrument Sans memberi suara lugas dan hangat; JetBrains Mono dipakai untuk angka dan kode agar terbaca sebagai data. Instrument Sans adalah huruf bawaan proyek dan dikecualikan dari peringatan huruf yang terlalu umum.

### Hierarchy
- **Display** (500, 1.75rem, 1.2): nama tim di hero.
- **Headline** (500, 1.25rem, 1.2): judul kartu seperti "Peta sektor stadion".
- **Title** (500, 1rem, 1.3): judul riwayat dan dialog.
- **Body** (400, 0.9375rem, 1.5): teks umum; panjang baris tetap pendek karena tata letak berbentuk kartu.
- **Label** (400, 0.75rem, 1.4): label kolom, keterangan; kalimat biasa, tidak huruf kapital.
- **Seat Code** (400, 0.8125rem, mono, angka tabular): kode kursi seperti S05 · B14 · K18.

### Named Rules
**The Two Weights Rule.** Hanya bobot 400 dan 500. Hierarki lahir dari ukuran dan warna, bukan dari huruf tebal.

**The Tabular Rule.** Semua angka (harga, jumlah, nomor kursi) memakai angka tabular supaya sejajar.

## Layout

Wadah Bootstrap dengan lebar maksimum bawaan; bagian halaman bertumpuk vertikal dengan jarak 48px antarbagian (hero, peta dan rincian kursi, pandangan 3D). Peta (7 kolom) dan rincian kursi (5 kolom) berdampingan di layar lebar lalu bertumpuk di ponsel. Jarak mengikuti grid 4px: 8 untuk elemen sekelompok, 16 sampai 24 di dalam kartu, 48 antarbagian.

Kanvas 3D setinggi 380px di ponsel, 460px di tablet, dan 540px di desktop. Peta mini hanya tampil mulai lebar kecil ke atas. Navigasi menyusut menjadi satu tombol menu di bawah lebar medium.

## Elevation & Depth

Datar secara bawaan. Kedalaman datang dari tiga langkah permukaan (Pitch-Night, Surface, Raised) dan garis tipis Hairline, tidak dari bayangan. Satu-satunya bayangan adalah di tiket elektronik, yang diangkat dari halaman gelap sebagai benda kertas.

### Shadow Vocabulary
- **Ticket lift** (`box-shadow: 0 8px 24px rgba(0, 0, 0, 0.35)`): hanya untuk kartu e-tiket; dihapus saat dicetak.

### Named Rules
**The Flat-By-Default Rule.** Permukaan datar. Selisih warna permukaan dan garis tipis sudah cukup; jangan menambah bayangan atau cahaya.

## Shapes

Sudut lembut dan bertingkat menurut ukuran: 6px untuk kursi dan kode kursi, 8px untuk tombol, 12px untuk kolom isian dan kotak kecil, 16px untuk kartu dan dialog. Garis tepi selalu 1px Hairline. Pengecualian bentuk: gagang slider dan titik legenda berbentuk bulat; lencana tim bersudut 12px; bentuk lain tidak pil.

## Components

Komponen terasa tenang dan tegas: datar, bergaris tipis, bereaksi cepat dengan perubahan warna saja.

### Buttons
- **Shape:** sudut 8px.
- **Accent:** latar Floodlight Gold, teks Gold Ink, padding 8px 24px. Satu per bagian; "Bayar sekarang", "Pesan kursi ini", "Pilih kursi di peta".
- **Quiet:** transparan dengan garis Hairline; hover naik ke Pitch-Night Raised. Dipakai untuk aksi sekunder dan pilihan segmen. Yang sedang aktif berubah menjadi emas penuh.
- **Hover / Focus:** transisi warna 160ms dengan kurva `cubic-bezier(0.22, 1, 0.36, 1)`; tekan memberi skala 0,98. Cincin fokus Bootstrap berwarna emas pudar.

### Cards / Containers
- **Corner Style:** 16px.
- **Background:** Pitch-Night Surface dengan garis Hairline.
- **Shadow Strategy:** tanpa bayangan.
- **Internal Padding:** 16px di ponsel, 24px di layar lebar. Kepala kartu dipisah garis tipis.

### Inputs / Fields
- **Style:** latar Pitch-Night Raised, garis Hairline, sudut 12px; label kecil Chalk Muted di atas, nilai mono di bawah.
- **Focus:** kolom pilihan menampilkan garis luar emas 2px dengan jarak 4px.
- **Error:** peringatan Bootstrap berwarna koral di atas formulir checkout.

### Navigation
- Bilah atas Pitch-Night hampir buram dengan garis bawah Hairline. Logo kubus emas dan nama, tautan Chalk Secondary yang naik ke Chalk saat hover, dan satu tombol Quiet "Tiket saya" dengan hitungan mono. Di ponsel menyusut menjadi satu tombol menu.

### Kode Kursi (komponen khas)
Kotak mono kecil dengan garis bawah lebih tebal seperti keycap: `S05 · B14 · K18`. Dipakai di mana pun kursi disebut: hamparan 3D, ringkasan checkout, riwayat, dan tiket. Di tiket, ia berbalik menjadi tinta gelap di atas kertas.

### Tombol Kursi
Tinggi 28px, sudut 6px, mono 0,75rem. Tersedia berlatar Raised; terjual dicoret dan transparan; terpilih emas penuh.

### Peta Sektor
Baji sektor berbentuk superelips. Dalam rentang harga memakai #2a3342; di luar rentang memakai Pitch-Night Raised dengan opasitas rendah; terpilih Floodlight Gold dengan nomor Gold Ink. Lapangan hijau Turf Green dengan garis putih tipis.

### Tiket Elektronik
Kertas Ticket Paper dengan kepala Ticket Ink, sel berbingkai tipis, garis sobekan putus-putus, dan barcode batang dari hash kode pemesanan. Satu-satunya permukaan terang di produk.

## Do's and Don'ts

### Do:
- **Do** pakai Floodlight Gold hanya untuk satu pilihan aktif per bagian.
- **Do** tulis kode kursi dengan format `S05 · B14 · K18` dan huruf mono.
- **Do** pakai tiga langkah permukaan dan garis Hairline untuk kedalaman.
- **Do** jaga jarak di kelipatan 4px dan sudut dari skala 6, 8, 12, 16.
- **Do** tulis label dan tombol dalam kalimat biasa, tanpa titik di akhir.
- **Do** biarkan hanya peta sektor dan kanvas 3D yang berwarna kaya.

### Don't:
- **Don't** tambahkan gradasi warna, cahaya berpendar, bayangan berwarna, atau emoji pada antarmuka.
- **Don't** pakai huruf kapital berjarak lebar atau bobot di atas 500.
- **Don't** tampilkan fitur operator atau pembayaran sungguhan seolah sudah ada; pembayaran hanya simulasi.
- **Don't** pakai bentuk pil untuk tombol atau lencana; sudut tetap dari skala di atas.
- **Don't** biarkan dua elemen emas bersaing di layar yang sama.
- **Don't** animasikan lebar, tinggi, atau tata letak; transisi hanya warna dan skala kecil.
