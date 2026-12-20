# KontrakanKu

Struktur proyek:

- `public/` menerima request web dan menyimpan aset.
- `views/` berisi template tampilan.
- `Controller/` mengatur alur aplikasi.
- `Model/` berisi akses data.
- `Config/` mengatur koneksi dan konfigurasi database.

## Fitur pencarian unit (materi DAA)

Fitur pencarian dan pengurutan unit kontrakan tersedia untuk pemilik dan penyewa.
Form ada di halaman dashboard tab unit; alur lengkap, kompleksitas, dan bukti kebenaran ada di `DAA_SEARCH.md`.
Benchmark tersedia di `tools/benchmark_search.php`. Fitur tetap berjalan tanpa index SQL tambahan.

## Alur utama

- Login/registrasi: `public/index.php` → `Controller/AuthPageController.php` → `Controller/Authcontroller.php` → `Model/User.php`.
- Ajukan/batalkan sewa: form penyewa → `public/penyewa/pengajuan-action.php` → `Controller/Pengajuansewacontroller.php` → model pengajuan dan kontrakan.
- Persetujuan/penolakan sewa: form pemilik → `public/pemilik/pengajuan-action.php` → controller/model pengajuan; persetujuan membuat kontrak dan tagihan bulanan dalam satu transaksi database, dengan prorata untuk periode awal atau akhir yang tidak penuh.
- Pembayaran: form penyewa dan pemilik → handler `pembayaran-action.php` sesuai role → `Controller/Transaksicontroller.php` → model transaksi/tagihan.
- Tunggakan: saat dashboard memuat daftar tagihan, status yang sudah melewati jatuh tempo menjadi `menunggak` dan dicatat ke riwayat; catatan tampil di bagian Tagihan & pembayaran pemilik dan penyewa. Nominal tidak berubah dan tidak ada denda.
- Pengakhiran sewa: form penyewa dikirim ke `public/penyewa/pengakhiran-action.php`, lalu controller memproses pengajuan; keputusan pemilik dikirim ke `public/pemilik/kontrak-action.php`. Persetujuan mensyaratkan tagihan sampai tanggal keluar lunas dan melepas unit setelah kontrak selesai.
- Perpanjangan kontrak: pemilik mengirim form ke `public/pemilik/kontrak-action.php`; kontrak aktif dapat ditambah 1–60 bulan dan jadwal tagihan tambahan dibuat otomatis, termasuk prorata.
- Hapus unit: form pemilik dikirim ke `public/pemilik/hapus-unit.php`; unit yang memiliki pengajuan atau riwayat kontrak tidak dapat dihapus.
- Notifikasi: `Model/Notifikasi.php` mencatat pengajuan sewa, keputusan pemilik, pembayaran, dan tunggakan; form tandai dibaca dikirim ke `notifikasi-action.php` sesuai role.
- Ubah/hapus profil: form pemilik/penyewa dikirim ke `profil-action.php` sesuai role → `Controller/Usercontroller.php` → `Model/User.php`.
- Ubah status unit: form pemilik dikirim ke `public/pemilik/unit-action.php`; status unit yang sedang disewa tetap mengikuti kontrak.

Controller memakai `Model/AuthTrait.php` untuk session dan pemeriksaan role. Session user memakai key `id_user`, `nama`, `email`, `no_hp`, dan `role`.

## Struktur proyek

```text
.
├── Config/
│   ├── env.php                     # Konfigurasi lokal, diabaikan Git
│   └── Koneksi.php
├── Controller/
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
├── Model/
│   ├── AlgoritmaFilter.php
│   ├── AlgoritmaSort.php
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
├── public/
│   ├── assets/
│   │   ├── css/
│   │   │   ├── auth.css
│   │   │   ├── dashboard.css
│   │   │   ├── home.css
│   │   │   ├── portal.css
│   │   │   └── theme.css
│   │   ├── img/
│   │   │   ├── Denah KontrakanKu_A.jpg
│   │   │   ├── Denah KontrakanKu_B.jpg
│   │   │   ├── Denah KontrakanKu_C.jpg
│   │   │   ├── Unit Blok A.jpeg
│   │   │   ├── Unit Blok B.jpeg
│   │   │   ├── Unit Blok C.jpeg
│   │   │   └── qris-pemilik.jpeg
│   │   └── js/
│   │       ├── auth.js
│   │       ├── dashboard.js
│   │       └── portal.js
│   ├── pemilik/
│   │   ├── dashboard.php
│   │   ├── hapus-unit.php
│   │   ├── kontrak-action.php
│   │   ├── notifikasi-action.php
│   │   ├── pembayaran-action.php
│   │   ├── pengajuan-action.php
│   │   ├── profil-action.php
│   │   ├── unit-action.php
│   │   └── unit-form.php
│   ├── penyewa/
│   │   ├── dashboard.php
│   │   ├── notifikasi-action.php
│   │   ├── pembayaran-action.php
│   │   ├── pengajuan-action.php
│   │   ├── pengakhiran-action.php
│   │   └── profil-action.php
│   ├── bukti-pembayaran.php
│   ├── index.php
│   ├── logout.php
│   └── reset-password.php
├── storage/                        # Penyimpanan bukti pembayaran runtime
├── tools/
│   └── benchmark_search.php
├── views/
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
│   ├── partials-pemilik/
│   │   ├── applications.php
│   │   ├── contracts.php
│   │   ├── filter-form.php
│   │   ├── finance.php
│   │   ├── notifications.php
│   │   ├── overview.php
│   │   ├── profile.php
│   │   ├── tenants.php
│   │   └── units.php
│   ├── partials-penyewa/
│   │   ├── applications.php
│   │   ├── apply.php
│   │   ├── contracts.php
│   │   ├── notifications.php
│   │   ├── overview.php
│   │   ├── payments.php
│   │   ├── profile.php
│   │   └── units.php
│   ├── dashboard-pemilik.php
│   ├── dashboard-penyewa.php
│   ├── home.php
│   ├── login.php
│   ├── registrasi.php
│   └── reset-password.php
├── .gitignore
├── DAA_SEARCH.md
├── PENJELASAN_ALUR_TRANSAKSI.md
├── README.md
└── STATUS_ALUR.md
```

### Catatan struktur

- File di `public/` menerima request web dan memanggil controller yang sesuai; aset CSS, JavaScript, dan gambar juga disimpan di sana.
- Controller meneruskan proses aplikasi ke model, sedangkan model menangani akses data. Template tampilan berada di `views/`.
- `dashboard-pemilik.php` dan `dashboard-penyewa.php` adalah kerangka dashboard. Keduanya memanggil komponen sidebar, topbar, feedback, dan partial isi tab.
- Sidebar dan topbar dipisah per role karena menu, badge, dan informasi pemilik/penyewa berbeda. Form unit berada di `views/forms/`, sedangkan konten tab ada di folder `partials-pemilik/` dan `partials-penyewa/`.
