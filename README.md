# KontrakanKu

Struktur proyek:

- `public/` menerima request web dan menyimpan aset.
- `views/` berisi template tampilan.
- `Controller/` mengatur alur aplikasi.
- `Model/` berisi akses data dan logika domain.
- `Config/` mengatur koneksi database dan konfigurasi SMTP.
- `Helper/` berisi pembantu pengiriman email (`Mailer.php`).

## Fitur pencarian & pengurutan (materi DAA)

Fitur pencarian dan pengurutan tersedia di tab unit untuk Pemilik dan Penyewa, serta di tabel-tabel dashboard Pemilik (kecuali Ringkasan, Notifikasi, Profil). Sorting memakai **Introsort** yang ditulis eksplisit di `Model/AlgoritmaSort.php` (Quick Sort + fallback Heapsort + Insertion Sort), dibantu `Model/AlgoritmaFilter.php`. Potongan kode terkait diberi label `[DAA]`. Alur, kompleksitas, dan bukti kebenaran ada di `DAA_SEARCH.md`; benchmark di `tools/benchmark_search.php`.

## Reset password via email

- `public/halaman_lupa_password.php` → form permintaan link, memanggil `Authcontroller::requestResetPassword()`.
- `public/reset_password.php?token=...` → halaman buat password baru, memvalidasi token acak berlaku 15 menit lewat `cekTokenReset()` dan `prosesResetPassword()`.
- `Helper/Mailer.php` → mengirim email memakai **PHPMailer** (Composer) melalui **SMTP email hosting/cPanel**, bukan Gmail. Konfigurasi `MAIL_*` ada di `Config/env.php` (lihat `Config/env.php.example` untuk template).
- `views/reset-password.php` adalah sisa form lama yang tidak lagi terhubung ke route aktif.

## Alur utama

- Login/registrasi: `public/index.php` → `Controller/AuthPageController.php` → `Controller/Authcontroller.php` → `Model/User.php`.
- Lupa password: `public/halaman_lupa_password.php` → email link → `public/reset_password.php` → `Controller/Authcontroller.php` → `Model/User.php`.
- Ajukan/batalkan sewa: form penyewa → `public/penyewa/pengajuan-action.php` → `Controller/Pengajuansewacontroller.php` → model pengajuan dan kontrakan.
- Persetujuan/penolakan sewa: form pemilik → `public/pemilik/pengajuan-action.php` → controller/model pengajuan; persetujuan membuat kontrak dan tagihan bulanan dalam satu transaksi database, dengan prorata untuk periode awal atau akhir yang tidak penuh.
- Pembayaran: form penyewa dan pemilik → handler `pembayaran-action.php` sesuai role → `Controller/Transaksicontroller.php` → model transaksi/tagihan.
- Tunggakan: saat dashboard memuat daftar tagihan, status yang sudah melewati jatuh tempo menjadi `menunggak` dan dicatat ke riwayat; nominal tidak berubah dan tidak ada denda.
- Pengakhiran sewa: form penyewa dikirim ke `public/penyewa/pengakhiran-action.php`, keputusan pemilik lewat `public/pemilik/kontrak-action.php`.
- Perpanjangan kontrak: pemilik mengirim form ke `public/pemilik/kontrak-action.php`; kontrak aktif dapat ditambah 1–60 bulan dan jadwal tagihan tambahan dibuat otomatis.
- Hapus unit: `public/pemilik/hapus-unit.php`; unit yang memiliki pengajuan atau riwayat kontrak tidak dapat dihapus.
- Notifikasi: `Model/Notifikasi.php` mencatat pengajuan sewa, keputusan pemilik, pembayaran, dan tunggakan; tandai dibaca lewat `notifikasi-action.php` sesuai role.
- Ubah/hapus profil: `profil-action.php` sesuai role → `Controller/Usercontroller.php` → `Model/User.php`.
- Ubah status unit: `public/pemilik/unit-action.php`.

Controller memakai `Model/AuthTrait.php` untuk session dan pemeriksaan role. Session user memakai key `id_user`, `nama`, `email`, `no_hp`, dan `role`. Setiap POST wajib membawa token CSRF.

## Struktur proyek

```text
.
├── Config/
│   ├── env.php                     # Kredensial DB & SMTP, diabaikan Git
│   ├── env.php.example             # Template tanpa kredensial, aman di-commit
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
├── Helper/
│   └── Mailer.php                  # PHPMailer SMTP
├── Model/
│   ├── AlgoritmaFilter.php
│   ├── AlgoritmaSort.php           # Introsort (DAA)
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
│   │   ├── img/
│   │   └── js/
│   ├── pemilik/
│   ├── penyewa/
│   ├── bukti-pembayaran.php
│   ├── halaman_lupa_password.php
│   ├── index.php
│   ├── logout.php
│   └── reset_password.php          # Halaman token reset aktif
├── storage/
│   └── payment-proofs/             # Bukti pembayaran, diabaikan Git
├── tools/
│   └── benchmark_search.php
├── vendor/                         # Dependensi Composer, diabaikan Git
├── views/
│   ├── components/dashboard/
│   ├── forms/
│   ├── partials-pemilik/
│   ├── partials-penyewa/
│   ├── dashboard-pemilik.php
│   ├── dashboard-penyewa.php
│   ├── halaman_lupa_password.php
│   ├── home.php
│   ├── login.php
│   ├── registrasi.php
│   └── reset_password.php
├── .gitignore
├── composer.json
├── composer.lock
├── DAA_SEARCH.md
├── db_kontrakan.sql
├── PENJELASAN_ALUR_TRANSAKSI.md
├── README.md
└── STATUS_ALUR.md
```

### Catatan struktur & keamanan

- File di `public/` menerima request web dan memanggil controller; aset CSS, JavaScript, dan gambar juga disimpan di sana.
- `dashboard-pemilik.php` dan `dashboard-penyewa.php` adalah kerangka dashboard yang memanggil sidebar, topbar, feedback, dan partial isi tab.
- Instal dependensi dengan `composer install` bila `vendor/` belum ada.
