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

## Struktur proyek

```text
.
├── Config/
│   └── Koneksi.php                 # Koneksi database
├── Controller/                     # Pengatur alur request dan proses aplikasi
│   ├── Alokasipembayarancontroller.php
│   ├── AuthPageController.php
│   ├── Authcontroller.php
│   ├── HomeController.php
│   ├── Kontrakancontroller.php
│   ├── Notifikasicontroller.php
│   ├── Pengajuansewacontroller.php
│   ├── Pengakhiransewacontroller.php
│   ├── Riwayattunggakancontroller.php
│   ├── Sewacontroller.php
│   ├── Tagihancontroller.php
│   ├── Transaksicontroller.php
│   └── Usercontroller.php
├── Model/                          # Akses database dan logika data
│   ├── Alokasi_pembayaran.php
│   ├── AuthTrait.php
│   ├── Base_model.php
│   ├── Kontrakan.php
│   ├── Notifikasi.php
│   ├── Pengajuan_sewa.php
│   ├── Pengakhiran_sewa.php
│   ├── Riwayat_tunggakan.php
│   ├── Sewa.php
│   ├── Tagihan.php
│   ├── Transaksi.php
│   └── User.php
├── public/                         # Entry point web dan aset publik
│   ├── assets/
│   │   ├── css/                    # Gaya halaman dan dashboard
│   │   ├── img/                    # Gambar unit dan QRIS
│   │   └── js/                     # JavaScript halaman dan dashboard
│   ├── pemilik/
│   │   ├── dashboard.php
│   │   └── unit-form.php
│   ├── penyewa/
│   │   └── dashboard.php
│   ├── bukti-pembayaran.php
│   ├── index.php
│   ├── logout.php
│   └── reset-password.php
├── views/                          # Template tampilan aplikasi
│   ├── components/dashboard/
│   │   ├── feedback/
│   │   │   ├── pemilik.php
│   │   │   └── penyewa.php
│   │   ├── navigation/
│   │   │   ├── sidebar-pemilik.php
│   │   │   └── sidebar-penyewa.php
│   │   └── topbar/
│   │       ├── pemilik.php
│   │       └── penyewa.php
│   ├── forms/
│   │   └── unit-form.php
│   ├── partials-pemilik/           # Isi tab dashboard pemilik
│   ├── partials-penyewa/           # Isi tab dashboard penyewa
│   ├── dashboard-pemilik.php
│   ├── dashboard-penyewa.php
│   ├── home.php
│   ├── login.php
│   ├── registrasi.php
│   └── reset-password.php
├── .gitignore
├── PENJELASAN_ALUR_TRANSAKSI.md
├── README.md
└── STATUS_ALUR.md
```

### Catatan struktur

- File di `public/` menerima request web dan memanggil controller yang sesuai; aset CSS, JavaScript, dan gambar juga disimpan di sana.
- Controller meneruskan proses aplikasi ke model, sedangkan model menangani akses data. Template tampilan berada di `views/`.
- `dashboard-pemilik.php` dan `dashboard-penyewa.php` adalah kerangka dashboard. Keduanya memanggil komponen sidebar, topbar, feedback, dan partial isi tab.
- Sidebar dan topbar dipisah per role karena menu, badge, dan informasi pemilik/penyewa berbeda. Form unit berada di `views/forms/`, sedangkan konten tab ada di folder `partials-pemilik/` dan `partials-penyewa/`.
