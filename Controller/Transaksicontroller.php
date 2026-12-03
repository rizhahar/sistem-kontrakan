<?php

require_once __DIR__ . '/../Model/Transaksi.php';
require_once __DIR__ . '/../Model/Tagihan.php';
require_once __DIR__ . '/../Model/Sewa.php';
require_once __DIR__ . '/../Model/Kontrakan.php';
require_once __DIR__ . '/../Model/Alokasi_pembayaran.php';
require_once __DIR__ . '/../Trait/AuthTrait.php';
require_once __DIR__ . '/../Trait/Notifikasi.php';

class Transaksicontroller
{
    use AuthTrait;

    // Transaksi::sinkronkanStatusTagihan() saat ini SELALU mengubah tagihan jadi 'lunas',
    // termasuk untuk pembayaran sebagian. Selama itu belum diperbaiki di model,
    // pembayaran wajib sebesar sisa tagihan. Ubah ke false setelah model diperbaiki.
    private const WAJIB_LUNAS = true;

    private const METODE_VALID  = ['transfer', 'tunai'];
    private const MAKS_UKURAN   = 2 * 1024 * 1024; // 2 MB
    private const FOLDER_BUKTI  = __DIR__ . '/../uploads/bukti';

    private Transaksi $transaksi;
    private Tagihan $tagihan;
    private Sewa $sewa;
    private Kontrakan $kontrakan;
    private AlokasiPembayaran $alokasi;
    private Notifikasi $notifikasi;

    public function __construct()
    {
        $this->startSession();
        $this->transaksi = new Transaksi;
        $this->tagihan   = new Tagihan;
        $this->sewa      = new Sewa;
        $this->kontrakan = new Kontrakan;
        $this->alokasi   = new AlokasiPembayaran;
        $this->notifikasi = new Notifikasi;
    }

    //pemilik: daftar transaksi yang ditujukan ke dirinya
    public function index(): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return [];
        }

        $idUser = (int) $_SESSION['id_user'];

        $semua = $this->transaksi->getAllForPemilik();
        $milik = array_filter($semua, fn($t) => (int) $t['id_user_pemilik'] === $idUser);

        return array_values($milik);
    }

    //penyewa: riwayat transaksi miliknya
    public function riwayat(): array
    {
        if (!$this->isLogin() || !$this->hasRole('penyewa')) {
            return [];
        }

        return $this->transaksi->getByPenyewa((int) $_SESSION['id_user']);
    }

    //penyewa: mengajukan pembayaran untuk 1 tagihan (status awal 'pending')
    // $data: tanggal_bayar (opsional), nominal, metode_pembayaran
    // $fileBukti: isi $_FILES['bukti'] (wajib untuk transfer)
    public function bayar(int $idTagihan, array $data, ?array $fileBukti = null): array
    {
        if (!$this->isLogin() || !$this->hasRole('penyewa')) {
            return ['status' => false, 'pesan' => 'Akses ditolak'];
        }

        $tagihan = $this->tagihan->getDetailTagihan($idTagihan);
        if (!$tagihan || (int) $tagihan['id_user_penyewa'] !== (int) $_SESSION['id_user']) {
            return ['status' => false, 'pesan' => 'Tagihan tidak ditemukan'];
        }

        $nominal = (float) ($data['nominal'] ?? 0);
        $metode  = trim($data['metode_pembayaran'] ?? '');
        $tanggal = trim($data['tanggal_bayar'] ?? '') ?: date('Y-m-d');

        if (!in_array($metode, self::METODE_VALID, true)) {
            return ['status' => false, 'pesan' => 'Metode pembayaran tidak valid'];
        }

        if (!$this->tanggalValid($tanggal) || $tanggal > date('Y-m-d')) {
            return ['status' => false, 'pesan' => 'Tanggal bayar tidak valid'];
        }

        $error = $this->cekBisaDibayar($tagihan, $nominal);
        if ($error !== null) {
            return ['status' => false, 'pesan' => $error];
        }

        $idPemilik = $this->idPemilikDariTagihan($tagihan);
        if ($idPemilik === null) {
            return ['status' => false, 'pesan' => 'Data pemilik unit tidak ditemukan'];
        }

        // bukti: wajib untuk transfer, opsional untuk tunai
        $bukti = $this->simpanBukti($fileBukti);
        if (!$bukti['ok']) {
            return ['status' => false, 'pesan' => $bukti['pesan']];
        }
        if ($metode === 'transfer' && $bukti['path'] === null) {
            return ['status' => false, 'pesan' => 'Bukti transfer wajib diunggah'];
        }

        $id = $this->transaksi->buatPembayaranPenyewa([
            'id_user_penyewa'   => (int) $_SESSION['id_user'],
            'id_user_pemilik'   => $idPemilik,
            'tanggal_bayar'     => $tanggal,
            'nominal'           => $nominal,
            'metode_pembayaran' => $metode,
            'bukti_pembayaran'  => $bukti['path'],
        ], $idTagihan);

        if ($id === false) {
            $this->hapusBukti($bukti['path']); // jangan tinggalkan file yatim
            return ['status' => false, 'pesan' => 'Gagal menyimpan pembayaran'];
        }
        
            $this->notifikasi->kirimNotifikasi([
                'id_user_pemilik' => $idPemilik,
                'id_user_penyewa' => (int) $_SESSION['id_user'],
                'judul'           => 'Pembayaran baru',
                'pesan'           => 'Penyewa mengirim pembayaran sebesar Rp ' . number_format($nominal, 0, ',', '.') . ', mohon diverifikasi.',
                'keterangan'      => 'pemilik:pembayaran',
    ]);

        return ['status' => true, 'pesan' => 'Pembayaran dikirim, menunggu verifikasi pemilik', 'id_transaksi' => $id];
    }

    //pemilik: mencatat pembayaran tunai langsung (otomatis 'terima')
    public function catatTunai(int $idTagihan, array $data, ?array $fileBukti = null): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return ['status' => false, 'pesan' => 'Akses ditolak'];
        }

        $tagihan = $this->tagihan->getDetailTagihan($idTagihan);
        if (!$tagihan || $this->idPemilikDariTagihan($tagihan) !== (int) $_SESSION['id_user']) {
            return ['status' => false, 'pesan' => 'Tagihan tidak ditemukan'];
        }

        $nominal = (float) ($data['nominal'] ?? 0);
        $tanggal = trim($data['tanggal_bayar'] ?? '') ?: date('Y-m-d');

        if (!$this->tanggalValid($tanggal) || $tanggal > date('Y-m-d')) {
            return ['status' => false, 'pesan' => 'Tanggal bayar tidak valid'];
        }

        $error = $this->cekBisaDibayar($tagihan, $nominal);
        if ($error !== null) {
            return ['status' => false, 'pesan' => $error];
        }

        $bukti = $this->simpanBukti($fileBukti);
        if (!$bukti['ok']) {
            return ['status' => false, 'pesan' => $bukti['pesan']];
        }

        $ok = $this->transaksi->catatPembayaranTunaiPemilik([
            'id_user_penyewa'  => (int) $tagihan['id_user_penyewa'],
            'id_user_pemilik'  => (int) $_SESSION['id_user'],
            'tanggal_bayar'    => $tanggal,
            'nominal'          => $nominal,
            'bukti_pembayaran' => $bukti['path'], // null -> model mengisi 'tunai_langsung'
        ], $idTagihan);

        if (!$ok) {
            $this->hapusBukti($bukti['path']);
            return ['status' => false, 'pesan' => 'Gagal mencatat pembayaran tunai'];
        }

        return ['status' => true, 'pesan' => 'Pembayaran tunai berhasil dicatat'];
    }

    //pemilik: verifikasi transaksi pending ('terima' atau 'tolak')
    public function verifikasi(int $idTransaksi, string $keputusan): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return ['status' => false, 'pesan' => 'Akses ditolak'];
        }

        if (!in_array($keputusan, ['terima', 'tolak'], true)) {
            return ['status' => false, 'pesan' => 'Keputusan tidak valid'];
        }

        $tr = $this->transaksi->getById($idTransaksi);
        if (!$tr || (int) $tr['id_user_pemilik'] !== (int) $_SESSION['id_user']) {
            return ['status' => false, 'pesan' => 'Transaksi tidak ditemukan'];
        }

        if ($tr['status_transaksi'] !== 'pending') {
            return ['status' => false, 'pesan' => 'Transaksi sudah diproses'];
        }

        // sebelum diterima, pastikan total yang diterima tidak melebihi tagihan
        if ($keputusan === 'terima') {
            foreach ($this->alokasi->getByTransaksi($idTransaksi) as $a) {
                $terbayar = $this->alokasi->getTotalTerbayarTagihan((int) $a['id_tagihan']);
                if ($terbayar + (float) $a['nominal_alokasi'] > (float) $a['total_tagihan'] + 0.01) {
                    return ['status' => false, 'pesan' => 'Nominal melebihi sisa tagihan, transaksi tidak bisa diterima'];
                }
            }
        }

        $ok = $this->transaksi->verifikasiTransaksi($idTransaksi, $keputusan);

        if ($ok) {
    $diterima = $keputusan === 'terima';

            $this->notifikasi->kirimNotifikasi([
                'id_user_pemilik' => (int) $tr['id_user_pemilik'],
                'id_user_penyewa' => (int) $tr['id_user_penyewa'],
                'judul'           => $diterima ? 'Pembayaran diterima' : 'Pembayaran ditolak',
                'pesan'           => $diterima
                    ? 'Pembayaran kamu sudah diverifikasi pemilik.'
                    : 'Pembayaran kamu ditolak pemilik. Silakan cek bukti dan kirim ulang.',
                'keterangan'      => 'penyewa:pembayaran',
            ]);
    }

        return $ok
            ? ['status' => true,  'pesan' => $keputusan === 'terima' ? 'Pembayaran diterima' : 'Pembayaran ditolak']
            : ['status' => false, 'pesan' => 'Gagal memproses verifikasi'];
    }

    //helper: cek tagihan boleh dibayar sebesar $nominal; return pesan error atau null
    private function cekBisaDibayar(array $tagihan, float $nominal): ?string
    {
        $idTagihan = (int) $tagihan['id_tagihan'];

        if ($tagihan['status_tagihan'] === 'lunas') {
            return 'Tagihan sudah lunas';
        }

        if ($this->alokasi->adaTransaksiPendingUntukTagihan($idTagihan)) {
            return 'Masih ada pembayaran yang menunggu verifikasi';
        }

        if ($nominal <= 0) {
            return 'Nominal tidak valid';
        }

        $sisa = (float) $tagihan['total_tagihan'] - $this->alokasi->getTotalTerbayarTagihan($idTagihan);

        if ($sisa <= 0) {
            return 'Tagihan sudah terbayar penuh';
        }

        if ($nominal > $sisa + 0.01) {
            return 'Nominal melebihi sisa tagihan (Rp ' . number_format($sisa, 0, ',', '.') . ')';
        }

        if (self::WAJIB_LUNAS && abs($nominal - $sisa) > 0.01) {
            return 'Nominal harus sama dengan sisa tagihan (Rp ' . number_format($sisa, 0, ',', '.') . ')';
        }

        return null;
    }

    //helper: id pemilik unit dari tagihan (tagihan -> sewa -> kontrakan)
    private function idPemilikDariTagihan(array $tagihan): ?int
    {
        $sewa = $this->sewa->getById((int) $tagihan['id_kontrak_sewa']);
        if (!$sewa) {
            return null;
        }

        $unit = $this->kontrakan->getById((int) $sewa['id_kontrakan']);
        return $unit ? (int) $unit['id_user_pemilik'] : null;
    }

    //helper: simpan file bukti. return ['ok'=>bool, 'path'=>?string, 'pesan'=>string]
    private function simpanBukti(?array $file): array
    {
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'path' => null, 'pesan' => ''];
        }

        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return ['ok' => false, 'path' => null, 'pesan' => 'Upload bukti gagal'];
        }

        if ($file['size'] > self::MAKS_UKURAN) {
            return ['ok' => false, 'path' => null, 'pesan' => 'Ukuran bukti maksimal 2 MB'];
        }

        // tipe dicek dari isi file, bukan dari ekstensi buatan user
        $mime  = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'][$mime] ?? null;

        if ($ekstensi === null) {
            return ['ok' => false, 'path' => null, 'pesan' => 'Bukti harus berupa JPG, PNG, atau PDF'];
        }

        if (!is_dir(self::FOLDER_BUKTI) && !mkdir(self::FOLDER_BUKTI, 0755, true)) {
            return ['ok' => false, 'path' => null, 'pesan' => 'Folder penyimpanan bukti tidak bisa dibuat'];
        }

        $namaFile = bin2hex(random_bytes(16)) . '.' . $ekstensi;

        if (!move_uploaded_file($file['tmp_name'], self::FOLDER_BUKTI . '/' . $namaFile)) {
            return ['ok' => false, 'path' => null, 'pesan' => 'Gagal menyimpan bukti'];
        }

        return ['ok' => true, 'path' => 'uploads/bukti/' . $namaFile, 'pesan' => ''];
    }

    private function hapusBukti(?string $path): void
    {
        if ($path !== null) {
            $lengkap = __DIR__ . '/../' . $path;
            if (is_file($lengkap)) {
                unlink($lengkap);
            }
        }
    }

    private function tanggalValid(string $tanggal): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $tanggal);
        return $d && $d->format('Y-m-d') === $tanggal;
    }
}