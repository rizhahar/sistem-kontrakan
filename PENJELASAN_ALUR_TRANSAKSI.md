# Penjelasan kode alur transaksi

Dokumen ini merangkum fungsi kode pembayaran manual untuk bahan belajar dan presentasi.
Alurnya memakai pola: **tampilan → handler dashboard → controller → model/database**.

## Alur singkat

1. Penyewa memilih tagihan dan QRIS, memindai QR pemilik, lalu mengunggah bukti pembayaran. Tunai dibayar langsung kepada pemilik dan dicatat pemilik.
2. Dashboard memeriksa token CSRF dan meneruskan data ke controller.
3. Controller memastikan penyewa memiliki tagihan tersebut, menghitung sisa tagihan di server, memvalidasi tanggal/metode, dan menyimpan bukti.
4. Model membuat baris `transaksi` dan `alokasi_pembayaran` secara atomik dengan status `menunggu_verifikasi`.
5. Pemilik membuka bukti lalu memilih terima atau tolak. Jika diterima, transaksi menjadi `terverifikasi` dan tagihan menjadi `lunas` setelah jumlah terverifikasi mencapai totalnya. Jika ditolak, status transaksi menjadi `ditolak` dan tagihan tetap belum lunas.
- Jika penyewa membayar cash langsung, pemilik memilih **Catat cash** setelah uang diterima. Sistem langsung menyimpan transaksi tunai sebagai `terverifikasi` dan melunasi tagihan.

## Tunggakan tanpa denda

- Saat dashboard pemilik atau penyewa memuat daftar tagihan, sistem mencari tagihan berstatus `belum_bayar` dengan `tanggal_jatuh_tempo` sebelum hari ini.
- Status tagihan tersebut diubah menjadi `menunggak` dan satu catatan `otomatis_menunggak` disimpan ke `riwayat_tunggakan`. Pembaruan hanya menargetkan status `belum_bayar`, jadi membuka dashboard berulang kali tidak menggandakan riwayat.
- Nominal tagihan dan tanggal jatuh tempo tidak diubah. Tidak ada kolom, perhitungan, atau penambahan denda dalam alur ini.
- Pemeriksaan berjalan ketika dashboard diakses; proyek tugas ini tidak memerlukan cron atau Task Scheduler. Status bisa diperbarui saat dashboard dibuka setelah tanggal jatuh tempo lewat.
- Tagihan `menunggak` dapat dibayar lewat alur pembayaran yang sama dan berubah menjadi `lunas` sesudah pembayaran terverifikasi.
- Bagian **Riwayat tunggakan** pada tab Tagihan & pembayaran menampilkan catatan terkait kepada pemilik dan penyewa yang terhubung dengan tagihan.

## Notifikasi otomatis

- Notifikasi dikirim sebagai catatan database ketika penyewa membuat atau membatalkan pengajuan, pemilik menerima atau menolak pengajuan, pembayaran QRIS dikirim, pembayaran diverifikasi atau ditolak, pembayaran tunai dicatat, atau tagihan ditandai menunggak.
- Notifikasi dibuat di transaksi database yang sama dengan perubahan pengajuan/pembayaran/tagihan. Jika penyimpanan notifikasi gagal, perubahan tersebut ikut dibatalkan agar pengguna tidak menerima hasil yang setengah tersimpan.
- Setiap notifikasi baru hanya memiliki satu penerima. Referensi `keterangan` dibuat per kejadian untuk mencegah pengiriman ulang; status menggunakan nilai skema aktif `belum_dibaca` dan `dibaca`.
- Tab notifikasi pemilik dan penyewa menampilkan jumlah yang belum dibaca dan menyediakan tombol **Tandai sudah dibaca**. Server memeriksa kepemilikan notifikasi. Baris data lama yang berisi dua penerima dipisah saat salah satu akun membacanya.
- Pengakhiran sewa sekarang dapat diajukan penyewa dan diputuskan pemilik. Notifikasi otomatis untuk aksi ini tidak ditambahkan karena berada di luar cakupan yang diminta.

## Pembuatan tagihan bulanan saat persetujuan sewa

- Ketika pemilik menyetujui pengajuan sewa baru, `Model/Pengajuan_sewa.php` membuat kontrak dan jadwal tagihan berdasarkan bulan kalender selama masa kontrak.
- Tagihan pertama diprorata jika kontrak dimulai di tengah bulan. Periode akhir juga diprorata jika tanggal berakhir kontrak jatuh sebelum akhir bulan.
- Nominal prorata dihitung dari `harga_sewa × jumlah hari periode / jumlah hari pada bulan tersebut`, dibulatkan ke dua angka desimal. Tagihan penuh tetap mengikuti harga sewa bulanan; ini bukan pembayaran cicilan.
- Tanggal jatuh tempo mengikuti tanggal mulai sewa setiap bulan, termasuk tagihan awal yang jatuh tempo pada tanggal masuk. Jika tanggal tersebut tidak tersedia pada suatu bulan, gunakan hari terakhir bulan itu. Semua tagihan, termasuk yang jatuh temponya masih di masa depan, dibuat langsung saat persetujuan.
- Kontrak dan seluruh tagihan berada dalam satu transaksi database. Jika ada tagihan yang gagal dibuat, transaksi di-rollback sehingga tidak ada kontrak/tagihan yang tersimpan sebagian.

### Catatan pengujian backend

- Skenario jadwal: tanggal mulai `2026-12-15`, durasi 6 bulan, harga sewa Rp1.234.567,89.
- Hasil: kontrak berakhir `2027-06-15` dengan 7 periode. Tagihan awal `2026-12-15`–`2026-12-31` sebesar Rp677.021,10; Januari–Mei masing-masing sebesar Rp1.234.567,89; tagihan akhir `2027-06-01`–`2027-06-14` sebesar Rp576.131,68.
- Jatuh tempo: tanggal 15 setiap bulan, dari `2026-12-15` sampai `2027-06-15`.
- Pengujian PHP memanggil perhitungan jadwal yang dipakai model tanpa mengubah database. Pengguna telah menguji secara manual alur aplikasi yang tersedia melalui dashboard.

## Fungsi file dan bagian kode

### `views/partials-penyewa/payments.php` dan `views/dashboard-penyewa.php`

- Partial `payments.php` berisi form pada tab pembayaran; template utama menyiapkan layout dan memilih partial tersebut.
- Form mengirim `id_tagihan`, metode QRIS, tanggal, token CSRF, dan file bukti.
- `enctype="multipart/form-data"` diperlukan agar browser mengirim file.
- Nominal tidak dipercaya dari form. Tampilan menunjukkan sisa tagihan, sedangkan server menghitung ulang nilainya.
- Jika sudah ada pembayaran dengan status `menunggu_verifikasi`, form tidak ditampilkan agar penyewa tidak membuat pengajuan ganda.
- Daftar diurutkan dari jatuh tempo paling awal. Tombol **Bayar tagihan** memilih satu tagihan dan membuka satu formulir terpisah, agar QR dan field pembayaran tidak memperlebar setiap baris tabel.
- Periode awal atau akhir yang tidak penuh diberi label **Tagihan prorata** agar penyewa dapat membedakannya dari tagihan bulanan penuh.

### `public/penyewa/dashboard.php`

- Membuat `Transaksicontroller` memakai koneksi database dashboard.
- Blok `POST` memeriksa token CSRF sebelum menjalankan aksi apa pun.
- Aksi `pay_bill` meneruskan ID tagihan, data form, dan `$_FILES['bukti']` ke `bayar()`.
- Pesan hasil disimpan sebentar di session, lalu browser diarahkan kembali ke tab pembayaran. Pola ini mencegah form terkirim ulang saat halaman di-refresh.
- Query tagihan menghitung jumlah alokasi berstatus `terverifikasi` dan menandai apakah ada transaksi yang menunggu verifikasi.

### `Controller/Transaksicontroller.php`

- `bayar()` hanya menerima role penyewa, memeriksa kepemilikan tagihan, dan hanya mengizinkan QRIS untuk pengajuan online. Jika penyewa memilih tunai, sistem menjelaskan bahwa pemilik harus mencatatnya setelah menerima uang.
- Nilai pembayaran dihitung sebagai `total_tagihan - jumlah pembayaran terverifikasi`, bukan memakai nominal kiriman pengguna.
- `cekBisaDibayar()` menolak tagihan lunas, pembayaran pending, nominal tidak valid, dan pembayaran yang tidak sesuai dengan sisa tagihan. Kebijakan versi awal adalah membayar penuh sisa tagihan (`WAJIB_LUNAS`).
- `simpanBukti()` membatasi ukuran 5 MB dan tipe JPG/PNG/PDF berdasarkan MIME file. Nama file dibuat acak dan disimpan di `storage/payment-proofs`, bukan memakai nama dari pengguna.
- Jika penyimpanan database gagal, `hapusBukti()` membersihkan file yang sudah terunggah agar tidak tertinggal tanpa transaksi.
- `verifikasi()` hanya menerima keputusan `terima`/`tolak` dari pemilik, lalu meneruskannya ke model.
- `catatTunai()` mencatat cash yang sudah diterima langsung oleh pemilik. Pemilik mengonfirmasi aksi dari tab `finance`; tidak perlu mengunggah bukti.

### `Model/Transaksi.php`

- `buatPembayaranPenyewa()` memulai transaksi database, mengunci baris tagihan (`FOR UPDATE`), memeriksa status, penyewa/pemilik, nominal sisa, dan pembayaran pending. Setelah lolos, model menyimpan transaksi dan alokasi lalu `commit()`.
- Jika salah satu query gagal, model menjalankan `rollBack()` supaya transaksi dan alokasi tidak tersimpan separuh.
- `verifikasiTransaksi()` memeriksa kepemilikan pemilik dan status pending. Keputusan diterima mengubah status menjadi `terverifikasi`; keputusan ditolak menjadi `ditolak`.
- Tagihan hanya diperbarui menjadi `lunas` setelah penjumlahan alokasi berstatus `terverifikasi` mencapai total tagihan.
- `catatPembayaranTunaiPemilik()` langsung menyimpan transaksi tunai sebagai terverifikasi karena pembayaran sudah diterima pemilik secara langsung.

### `Model/Alokasi_pembayaran.php` dan `Model/Tagihan.php`

- Alokasi menghubungkan satu transaksi dengan tagihan dan menyimpan nominal yang dibayar.
- `Tagihan::buatTagihan()` memvalidasi ID kontrak, tanggal periode/jatuh tempo, nominal positif, dan status awal `belum_bayar`, lalu menyimpan data dengan query berparameter.
- `createTagihan()` tetap tersedia sebagai nama lama dan meneruskan proses ke `buatTagihan()`.
- `getTotalTerbayarTagihan()` hanya menjumlahkan alokasi transaksi terverifikasi. Bukti yang masih diperiksa atau ditolak tidak dianggap sebagai uang masuk.

- `adaTransaksiPendingUntukTagihan()` dipakai untuk mencegah pengajuan ganda selama pemilik belum memutuskan.
- `getDetailTagihan()` mengambil data tagihan sekaligus ID penyewa dan pemilik untuk validasi akses.

### `Controller/Tagihancontroller.php`

- `index()` dan `milikSaya()` dipanggil dashboard pemilik/penyewa untuk memuat daftar tagihan sesuai akun yang login.
- Model tagihan menyertakan nama unit, nama penyewa (untuk pemilik), jumlah pembayaran terverifikasi, dan penanda pembayaran pending yang dibutuhkan partial finance.
- `detail()` hanya mengizinkan pemilik unit terkait atau penyewa yang tercatat pada kontrak untuk melihat tagihan.
- `buat()` tetap menjadi jalur pembuatan tagihan manual untuk kontrak aktif; belum ada form dashboard yang memanggilnya.
- Controller menerima koneksi PDO dashboard dan memakai `AuthTrait::currentUserId()` agar query memakai koneksi serta struktur session aktif.
- Tagihan rutin bulanan tetap dibuat otomatis saat persetujuan di `Model/Pengajuan_sewa.php`; dashboard hanya membaca dan menampilkan tagihan tersebut.

- `views/partials-pemilik/finance.php`, `views/dashboard-pemilik.php`, dan `public/pemilik/dashboard.php`

- Riwayat pembayaran menampilkan bukti dan status transaksi.
- Tombol Terima/Tolak hanya muncul untuk status `menunggu_verifikasi`; form mengirim token CSRF, ID transaksi, dan keputusan.
- Tombol **Catat cash** tersedia pada tagihan yang belum lunas dan tidak memiliki transaksi pending. Form mengirim token CSRF, ID tagihan, dan sisa nominal.
- Handler meneruskan keputusan ke `Transaksicontroller::verifikasi()` atau `Transaksicontroller::catatTunai()`, lalu kembali ke tab `finance` dengan pesan hasil.
- Nominal tunai diperiksa ulang di controller/model. Jika pengajuan QRIS masih pending, pemilik harus menyelesaikan verifikasinya lebih dulu.

### Endpoint dan penyimpanan gambar

- `public/bukti-pembayaran.php` mengambil transaksi berdasarkan ID lalu membatasi akses kepada pemilik atau penyewa yang tercatat pada transaksi itu.

- Path file dibatasi ke pola nama yang dibuat sistem, lokasi diperiksa dengan `realpath()`, dan tipe file diperiksa kembali sebelum dikirim.
- `.htaccess` menolak akses langsung ke folder penyimpanan, sehingga file harus melalui pemeriksaan endpoint.

## Catatan perubahan terbaru per bagian kode

| File/bagian | Baris atau elemen | Fungsi untuk dijelaskan |
|---|---|---|
| `Model/Tagihan.php` | `createTagihan()` | Menjaga pemanggil lama tetap kompatibel dengan meneruskan ke method baru. |
| `Model/Tagihan.php` | `$idKontrak`, `$mulai`, `$akhir`, `$jatuhTempo`, `$total`, `$status` | Mengambil dan menormalisasi data sebelum disimpan agar nilai yang salah dapat ditolak. |
| `Model/Tagihan.php` | kondisi validasi | Menolak ID tidak valid, tanggal salah, periode terbalik, nominal nol/negatif, dan status awal selain `belum_bayar`. |
| `Model/Tagihan.php` | `INSERT INTO tagihan` serta array `execute()` | Menyimpan kolom tagihan dengan parameter PDO, bukan menempelkan input ke SQL. |
| `Model/Tagihan.php` | `tanggalValid()` | Memastikan tanggal benar-benar tanggal kalender dalam format `YYYY-MM-DD`. |
| `Model/Pengajuan_sewa.php` | `require_once Tagihan.php` dan `new Tagihan($this->db)` | Memakai model tagihan dengan koneksi yang sama agar semua tagihan bulanan ikut transaksi persetujuan kontrak. |
| `Model/Pengajuan_sewa.php` | `buatJadwalTagihan()` dan loop `buatTagihan()` | Membuat tagihan per bulan kalender; periode awal/akhir yang tidak penuh diprorata. Kegagalan satu tagihan membatalkan seluruh transaksi. |
| `Model/Pengajuan_sewa.php` | `tambahBulan()` | Menghitung tanggal akhir kontrak dengan mempertahankan hari mulai atau memakai hari terakhir bulan jika tanggal itu tidak tersedia. |
| `Controller/Tagihancontroller.php` | `index()` / `milikSaya()` | Menghubungkan daftar tagihan dashboard ke controller dan membatasi hasil sesuai pemilik atau penyewa yang sedang login. |
| `Controller/Tagihancontroller.php` | `detail()` | Memastikan pemilik atau penyewa memang terkait dengan tagihan sebelum detail dikembalikan. |
| `Controller/Tagihancontroller.php` | `buat()` | Menyediakan validasi tagihan manual; belum dipanggil dashboard karena tagihan bulanan sudah dibuat otomatis saat persetujuan sewa. |
| `Controller/Transaksicontroller.php` | `METODE_VALID` | Membatasi pengajuan pembayaran penyewa ke QRIS. |
| `Controller/Transaksicontroller.php` | pemeriksaan metode `tunai` | Mengarahkan pembayaran tunai ke pemilik, bukan membuat bukti QRIS palsu. |
| `Model/Transaksi.php` | pemeriksaan `metode_pembayaran` | Lapisan validasi kedua agar model juga menolak metode selain QRIS untuk pembayaran online. |
| `views/partials-penyewa/payments.php` | pilihan QRIS/tunai | Membolehkan penyewa memilih QRIS atau melihat instruksi untuk membayar tunai langsung. |
| `views/partials-penyewa/payments.php` | `img.qris-payment-image` | Menampilkan QR pemilik dari `public/assets/img/qris-pemilik.jpeg`. |
| `views/partials-penyewa/payments.php` | `money($sisaTagihan)` | Menunjukkan nominal yang harus dibayar berdasarkan sisa tagihan, bukan input bebas. |
| `views/partials-penyewa/payments.php` | `data-qris-only` | Mengelompokkan tanggal, upload bukti, dan tombol kirim yang hanya dipakai untuk QRIS. |
| `views/partials-penyewa/payments.php` | `selectedBill` dan `#payment-form` | Menampilkan satu formulir untuk tagihan yang dipilih, bukan menanam semua formulir di setiap baris tabel. |
| `views/partials-penyewa/payments.php` | `$isProrata` | Memberi label pada periode awal/akhir yang tidak mencakup satu bulan kalender penuh. |
| `Model/Tagihan.php` | pengurutan `getByPenyewa()` | Menampilkan jatuh tempo terdekat lebih dahulu sehingga tagihan saat mulai sewa mudah ditemukan. |
| `public/assets/js/dashboard.js` | `updatePaymentMethod()` | Menampilkan panel sesuai pilihan; saat tunai, field bukti QRIS dinonaktifkan. |
| `public/assets/css/dashboard.css` | `.qris-payment-panel`, `.cash-payment-panel`, `.qris-payment-image` | Mengatur tata letak QR, instruksi tunai, dan ukuran gambar QR. |
| `public/assets/img/qris-pemilik.jpeg` | gambar QR | Aset gambar QR yang dipasang pada panel pembayaran. Pastikan akun penerimanya benar sebelum sistem dipakai. |


