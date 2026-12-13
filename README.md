# KontrakanKu

Struktur proyek dibuat sederhana tanpa folder induk frontend/backend:

- `public/` menerima request web dan menyimpan aset.
- `views/` berisi template tampilan.
- `Controller/` mengatur alur aplikasi.
- `Model/` berisi akses data.
- `Config/` mengatur koneksi dan konfigurasi database.

## Alur utama

- Login/registrasi: `public/index.php` → `Controller/AuthPageController.php` → `Controller/Authcontroller.php` → `Model/User.php`.
- Ajukan sewa: `public/penyewa/dashboard.php` → `Controller/Pengajuansewacontroller.php` → model pengajuan dan kontrakan.
- Persetujuan pemilik: `public/pemilik/dashboard.php` → controller/model pengajuan; kontrak dan tagihan bulanan dibuat dalam satu transaksi database, dengan prorata untuk periode awal atau akhir yang tidak penuh.
- Tunggakan: saat dashboard memuat tagihan, status yang sudah melewati jatuh tempo menjadi `menunggak` dan dicatat ke riwayat; nominal tidak berubah dan tidak ada denda.
- Notifikasi: `Model/Notifikasi.php` mencatat pengajuan sewa, keputusan pemilik, pembayaran, dan tunggakan; tiap penerima dapat menandai notifikasi sebagai dibaca.
- Ubah profil: dashboard pemilik/penyewa → `Controller/Usercontroller.php` → `Model/User.php`.

Controller memakai `Model/AuthTrait.php` untuk session dan pemeriksaan role. Session user memakai key `id_user`, `nama`, `email`, `no_hp`, dan `role`.

## Menjalankan lokal

Dengan document root Laragon mengarah ke folder proyek, buka `/public/`. File SQL database tersedia di `db_kontrakanku (1).sql`.


## Struktur view dashboard

View dashboard dipisahkan berdasarkan tanggung jawab agar perubahan tampilan lebih mudah dicari:

```text
views/
├── components/
│   └── dashboard/
│       ├── navigation/
│       │   ├── sidebar-pemilik.php
│       │   └── sidebar-penyewa.php
│       ├── topbar/
│       │   ├── pemilik.php
│       │   └── penyewa.php
│       └── feedback/
│           ├── pemilik.php
│           └── penyewa.php
├── forms/
│   └── unit-form.php
├── partials-pemilik/       # Isi tab dashboard pemilik
├── partials-penyewa/       # Isi tab dashboard penyewa
├── dashboard-pemilik.php   # Kerangka dan pemilih tab pemilik
└── dashboard-penyewa.php  # Kerangka dan pemilih tab penyewa
```

### Catatan perubahan struktur

- `dashboard-pemilik.php` dan `dashboard-penyewa.php` tetap menjadi entry point view. File ini sekarang memanggil komponen sidebar, topbar, dan feedback melalui `require __DIR__`, lalu memilih partial konten seperti sebelumnya.
- Sidebar dipisah per role karena label menu, ikon, badge pengajuan, dan teks bantuan pemilik/penyewa berbeda.
- Topbar dipisah per role; atribut `data-sidebar-toggle`, `aria-controls`, dan tautan profil tetap dipertahankan agar JavaScript dan navigasi tetap bekerja.
- Kondisi pesan error dan notifikasi dipindahkan ke komponen `feedback/`. Pesan unit tetap hanya muncul pada tab unit pemilik, dan pesan pembayaran tetap mengikuti tab pembayaran terkait.
- Form unit dipindahkan dari `views/navigasi/unit-form.php` ke `views/forms/unit-form.php`. Route publik tetap `public/pemilik/unit-form.php`; hanya lokasi file view yang berubah dan pemanggilnya sudah diperbarui.
- Partial isi tab tetap berada di `partials-pemilik/` dan `partials-penyewa/`. Pemisahan ini hanya merapikan tanggung jawab template, bukan mengubah proses bisnis atau nama field/form.
