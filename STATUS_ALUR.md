# Status alur aplikasi

## Sudah terhubung

- Registrasi penyewa, login, session role, dan logout.
- Beranda memuat unit berstatus `tersedia` dari `Model/Kontrakan.php`, termasuk harga, alamat, deskripsi, dan fasilitas. Foto kartu memakai aset lokal sesuai kode blok pada nama unit.
- Beranda menampilkan denah Blok A, B, dan C dari aset lokal; denah dapat diperbesar melalui lightbox galeri.
- Kartu unit beranda memakai carousel: maksimal tiga kartu terlihat di desktop, dua di tablet, dan satu di ponsel. Panah navigasi muncul jika jumlah unit melebihi jumlah yang terlihat; urutannya tetap berdasarkan nama unit dari database, bukan acak.
- Halaman beranda memberi animasi masuk halus saat kartu terlihat dan bayangan header saat digulir. Animasi masuk menghormati preferensi `prefers-reduced-motion` dan tidak bergantung pada library eksternal.
- Tombol `Ajukan sewa` di beranda mengarahkan penyewa yang sudah login langsung ke form dengan unit terpilih. Pengguna yang belum login diarahkan ke login; pendaftaran baru tersedia dari halaman login. ID unit disimpan sementara selama autentikasi agar setelah berhasil masuk penyewa kembali ke form unit tersebut.
- Pemilik membuat/mengubah unit serta mengatur status tersedia/perbaikan.
- Penyewa mengirim dan membatalkan pengajuan yang masih pending.
- Pemilik menerima/menolak pengajuan. Saat disetujui, kontrak dan jadwal tagihan bulanan dibuat melalui `Model/Tagihan.php` dalam satu transaksi database; periode yang tidak penuh dihitung prorata.
- Pemilik dan penyewa dapat mengubah nama, email, dan nomor telepon dari tab profil melalui `Controller/Usercontroller.php`.
- Daftar tagihan pada dashboard pemilik dan penyewa dimuat melalui `Controller/Tagihancontroller.php`.
- Penyewa dapat mengajukan pengakhiran sewa; pemilik dapat menolak atau menyetujui. Persetujuan mensyaratkan tagihan sebelum tanggal keluar lunas, mengakhiri kontrak, membatalkan tagihan mendatang yang belum memiliki pembayaran/riwayat, dan mengembalikan unit menjadi tersedia.
- Pemilik dapat memperpanjang kontrak aktif hingga 60 bulan; kontrak dan tagihan prorata tambahan disimpan dalam satu transaksi database.
- Pemilik dapat menghapus unit hanya jika belum memiliki pengajuan atau riwayat kontrak, agar riwayat lama tidak terhapus.

### Jadwal tagihan sewa

- Persetujuan pengajuan membuat tagihan per bulan kalender selama masa kontrak. Tagihan pertama diprorata bila sewa dimulai di tengah bulan; periode terakhir juga diprorata bila kontrak berakhir sebelum akhir bulan. Nominal prorata dihitung berdasarkan hari yang dipakai dibagi jumlah hari pada bulan tersebut.
- Jatuh tempo tagihan mengikuti tanggal mulai sewa setiap bulan. Jika tanggal tersebut tidak tersedia pada bulan tertentu, jatuh tempo memakai hari terakhir bulan itu.
- Semua tagihan dibuat langsung saat pemilik menyetujui pengajuan, termasuk tagihan yang jatuh temponya masih di masa depan.
- Pembuatan kontrak dan seluruh tagihan menggunakan satu transaksi database. Jika satu tagihan gagal dibuat, seluruh proses dibatalkan agar tidak ada kontrak atau jadwal tagihan yang tersimpan sebagian.

### Hasil uji tagihan bulanan

- Uji perhitungan jadwal memakai tanggal mulai `2026-12-15`, durasi 6 bulan, dan harga unit Rp1.234.567,89; hasilnya 7 periode tagihan, termasuk prorata awal dan akhir.
- Tagihan prorata awal `2026-12-15`–`2026-12-31` sebesar Rp677.021,10; tagihan Januari–Mei masing-masing Rp1.234.567,89; tagihan prorata akhir `2027-06-01`–`2027-06-14` sebesar Rp576.131,68. Jatuh tempo tanggal 15 setiap bulan; kontrak berakhir `2027-06-15`.
- Uji perhitungan jadwal dijalankan dengan PHP tanpa mengubah database. Pengguna telah menguji secara manual seluruh alur yang saat ini tersedia melalui dashboard.

## Pembayaran yang sudah terhubung


- Penyewa mengajukan pembayaran QRIS dari tab `payments` dengan memindai QR pemilik dan mengunggah bukti JPG, PNG, atau PDF (maks. 5 MB). Pilihan tunai menampilkan instruksi pembayaran langsung dan tidak mengirim pengajuan dari akun penyewa. Gambar QR ada di `public/assets/img/qris-pemilik.jpeg`.
- Server memvalidasi kepemilikan tagihan, menghitung nominal sisa, dan membatasi satu pengajuan yang menunggu verifikasi untuk setiap tagihan. Pengajuan dan alokasi disimpan dalam satu transaksi database.
- Pemilik dapat melihat bukti dan menerima atau menolak pembayaran dari tab `finance`. Hanya pembayaran berstatus `terverifikasi` yang dihitung sebagai pembayaran sah; tagihan berubah menjadi `lunas` setelah total alokasi terverifikasi mencapai tagihan.
- Bukti disimpan di `storage/payment-proofs` dan hanya dapat dibaca melalui `public/bukti-pembayaran.php` oleh penyewa atau pemilik yang terkait.
- Pembayaran tunai tidak diajukan dari akun penyewa. Setelah uang diterima langsung, pemilik mencatatnya dari tab `finance`; transaksi menjadi terverifikasi dan tagihan menjadi lunas.

## Tunggakan tanpa denda

- Saat dashboard memuat daftar tagihan, tagihan berstatus `belum_bayar` yang tanggal jatuh temponya sudah lewat otomatis berubah menjadi `menunggak`. Tagihan yang jatuh tempo hari ini belum dianggap terlambat.
- Perubahan status hanya dilakukan sekali dan dicatat ke `riwayat_tunggakan` menggunakan kolom yang tersedia. Total tagihan dan jatuh tempo tidak diubah; tidak ada perhitungan atau penambahan denda.
- Pemeriksaan berjalan ketika dashboard pemilik atau penyewa dibuka; proyek tugas ini tidak memerlukan cron atau Task Scheduler.
- Riwayat tindakan tunggakan tampil pada bagian Tagihan & pembayaran untuk pemilik dan penyewa yang terkait.
- Status `menunggak` tetap bisa dibayar melalui alur pembayaran yang sama; tagihan menjadi `lunas` setelah pembayaran tunai dicatat atau pembayaran QRIS diverifikasi.

## Notifikasi otomatis

- Notifikasi dibuat saat penyewa mengirim atau membatalkan pengajuan sewa, pemilik menyetujui/menolak pengajuan, penyewa mengirim pembayaran, pemilik memverifikasi/menolak pembayaran, pemilik mencatat pembayaran tunai, atau tagihan berubah menjadi menunggak.
- Pembuatan notifikasi disimpan dalam transaksi database yang sama dengan perubahan bisnis terkait agar tidak ada perubahan status tanpa notifikasi yang menyertainya.
- Notifikasi baru disimpan per penerima, memakai status database `belum_dibaca` dan `dibaca`. Pemilik dan penyewa dapat menandai notifikasi miliknya sebagai dibaca; badge menu menampilkan jumlah yang belum dibaca.
- Data lama yang mengisi dua kolom penerima pada satu baris dipisahkan saat salah satu penerima menandainya dibaca, sehingga status baca kedua akun tidak saling mengubah.
- Notifikasi otomatis untuk pengajuan/keputusan pengakhiran sewa belum ditambahkan; notifikasi tersebut tidak termasuk cakupan yang diminta.


