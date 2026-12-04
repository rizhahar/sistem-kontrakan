# Status alur aplikasi

## Sudah terhubung

- Registrasi penyewa, login, session role, dan logout.
- Pemilik membuat/mengubah unit serta mengatur status tersedia/perbaikan.
- Penyewa mengirim dan membatalkan pengajuan yang masih pending.
- Pemilik menerima/menolak pengajuan. Persetujuan membuat kontrak dan tagihan pertama dalam transaksi database.
- Pemilik dan penyewa dapat mengubah nama, email, dan nomor telepon dari tab profil melalui `Controller/Usercontroller.php`.

## Baru tampil, belum punya aksi

- Kontrak, tagihan, dan transaksi tampil di dashboard, tetapi datanya masih dibaca langsung oleh file `public/`. Daftar notifikasi sudah lewat `Controller/Notifikasicontroller.php` dan `Model/Notifikasi.php`.
- Notifikasi belum dibuat otomatis saat pengajuan diproses dan belum ada aksi tandai dibaca.
- Tombol bayar masih `disabled`; belum ada upload bukti atau verifikasi pembayaran.
- Pengakhiran/perpanjangan kontrak belum punya form atau route.

- Pengajuan pindah unit belum didukung; form dan controller hanya menerima `sewa baru`.
- Hapus unit belum punya aksi pada halaman pemilik.

## Modul dari clone yang belum ada di backend aktif

Controller yang belum dipindahkan: `Sewacontroller`, `Tagihancontroller`, `Transaksicontroller`, `Alokasipembayarancontroller`, `Pengakhiransewacontroller`, dan `Riwayattunggakancontroller`.

Model yang belum dipindahkan: `Sewa`, `Tagihan`, `Transaksi`, `Alokasi_pembayaran`, `Pengakhiran_sewa`, dan `Riwayat_tunggakan`. Model `User` dan controllernya sudah dipakai untuk membaca serta mengubah profil.

Dampak alur: kontrak, tagihan, dan transaksi baru ditampilkan lewat SQL di `public/`; pembayaran/verifikasi, pengakhiran/perpanjangan, dan riwayat tunggakan belum punya aksi aktif. Pengubahan profil hanya mencakup nama, email, dan nomor telepon; ubah password dan hapus akun belum diaktifkan. Jangan salin modul clone mentah-mentah: sesuaikan dulu skema database dan session aktif.

## Catatan saat memakai sumber `model_REV`

- Semua file PHP di clone lolos pemeriksaan sintaks, tetapi itu tidak menjamin query dan alurnya cocok.
- DSN `Config/Koneksi.php` di clone salah; backend aktif memakai DSN yang sudah diperbaiki.
- `Tagihan` clone memakai kolom `jumlah_terbayar` yang tidak ada di dump ini, serta status `belum bayar` yang berbeda dari `belum_bayar`.
- `Notifikasi` clone memfilter `keterangan` dengan awalan `pemilik:`/`penyewa:`, sedangkan data dump memakai nilai seperti `transaksi_2`; status `sudah_dibaca` juga berbeda dari `dibaca`. Model aktif hanya membaca notifikasi sesuai pemilik/penyewa dan belum mengubah status baca.
- Controller transaksi clone memakai session lama yang datar dan me-require `Trait/Notifikasi.php`, file yang tidak ada di clone.

Karena itu, modul berikutnya perlu disesuaikan dengan skema dan session backend aktif sebelum dipasang ke halaman.
