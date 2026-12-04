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
- Persetujuan pemilik: `public/pemilik/dashboard.php` → controller/model pengajuan; kontrak dan tagihan pertama dibuat dalam transaksi database.
- Ubah profil: dashboard pemilik/penyewa → `Controller/Usercontroller.php` → `Model/User.php`.

Controller memakai `Model/AuthTrait.php` untuk session dan pemeriksaan role. Session user memakai key `id_user`, `nama`, `email`, `no_hp`, dan `role`.

## Menjalankan lokal

Dengan document root Laragon mengarah ke folder proyek, buka `/public/`. File SQL database tersedia di `db_kontrakanku (1).sql`.
