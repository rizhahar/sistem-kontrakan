# Status alur aplikasi

## Sudah terhubung

- Registrasi penyewa, login, session role, dan logout.
- Pemilik membuat/mengubah unit serta mengatur status tersedia/perbaikan.
- Penyewa mengirim dan membatalkan pengajuan yang masih pending.
- Pemilik menerima/menolak pengajuan. Saat disetujui, kontrak dan satu tagihan penuh per bulan sesuai durasi dibuat melalui `Model/Tagihan.php` dalam transaksi database.
- Pemilik dan penyewa dapat mengubah nama, email, dan nomor telepon dari tab profil melalui `Controller/Usercontroller.php`.
- Daftar tagihan pada dashboard pemilik dan penyewa dimuat melalui `Controller/Tagihancontroller.php`.

### Jadwal tagihan sewa

- Persetujuan pengajuan sewa membuat satu tagihan untuk setiap bulan durasi kontrak. Nominal setiap tagihan mengikuti `harga_sewa` unit dan jatuh tempo pada awal periode bulanan.
- Semua tagihan dibuat langsung saat pemilik menyetujui pengajuan, termasuk tagihan yang jatuh temponya masih di masa depan.
- Pembuatan kontrak dan seluruh tagihan menggunakan satu transaksi database. Jika satu tagihan gagal dibuat, seluruh proses dibatalkan agar tidak ada kontrak atau jadwal tagihan yang tersimpan sebagian.

## Pembayaran yang sudah terhubung


- Penyewa mengajukan pembayaran QRIS dari tab `payments` dengan memindai QR pemilik dan mengunggah bukti JPG, PNG, atau PDF (maks. 5 MB). Pilihan tunai menampilkan instruksi pembayaran langsung dan tidak mengirim pengajuan dari akun penyewa. Gambar QR ada di `public/assets/img/qris-pemilik.jpeg`.
- Server memvalidasi kepemilikan tagihan, menghitung nominal sisa, dan membatasi satu pengajuan yang menunggu verifikasi untuk setiap tagihan. Pengajuan dan alokasi disimpan dalam satu transaksi database.
- Pemilik dapat melihat bukti dan menerima atau menolak pembayaran dari tab `finance`. Hanya pembayaran berstatus `terverifikasi` yang dihitung sebagai pembayaran sah; tagihan berubah menjadi `lunas` setelah total alokasi terverifikasi mencapai tagihan.
- Bukti disimpan di `storage/payment-proofs` dan hanya dapat dibaca melalui `public/bukti-pembayaran.php` oleh penyewa atau pemilik yang terkait.
- Pembayaran tunai tidak diajukan dari akun penyewa. Setelah uang diterima langsung, pemilik mencatatnya dari tab `finance`; transaksi menjadi terverifikasi dan tagihan menjadi lunas.

## Belum punya aksi

- Notifikasi belum dibuat otomatis saat pengajuan atau pembayaran diproses dan belum ada aksi tandai dibaca.
- Pengakhiran/perpanjangan kontrak dan riwayat tunggakan belum punya form atau route aktif.
- Aksi pembuatan tagihan manual `Tagihancontroller::buat()` belum memiliki form di dashboard; tagihan bulanan tetap dibuat otomatis saat persetujuan pengajuan.
- Hapus unit belum punya aksi pada halaman pemilik.
- Pengubahan profil hanya mencakup nama, email, dan nomor telepon; ubah password dan hapus akun belum diaktifkan.

Jangan salin modul clone mentah-mentah: sesuaikan skema database dan session aktif sebelum menghubungkannya ke halaman.

## Catatan saat memakai sumber `model_REV`

- Semua file PHP di clone lolos pemeriksaan sintaks, tetapi itu tidak menjamin query dan alurnya cocok.
- DSN `Config/Koneksi.php` di clone salah; backend aktif memakai DSN yang sudah diperbaiki.
- `Tagihan` clone memakai kolom `jumlah_terbayar` yang tidak ada di dump ini, serta status `belum bayar` yang berbeda dari `belum_bayar`.
- `Notifikasi` clone memfilter `keterangan` dengan awalan `pemilik:`/`penyewa:`, sedangkan data dump memakai nilai seperti `transaksi_2`; status `sudah_dibaca` juga berbeda dari `dibaca`. Model aktif hanya membaca notifikasi sesuai pemilik/penyewa dan belum mengubah status baca.
- Controller transaksi clone memakai session lama yang datar dan me-require `Trait/Notifikasi.php`, file yang tidak ada di clone.

Karena itu, modul berikutnya perlu disesuaikan dengan skema dan session backend aktif sebelum dipasang ke halaman.
