<?php

require_once __DIR__ . '/../Model/Transaksi.php';
require_once __DIR__ . '/../Model/Tagihan.php';
require_once __DIR__ . '/../Model/Alokasi_pembayaran.php';
require_once __DIR__ . '/../Model/AuthTrait.php';

/** [PBO][PEMWEB] Mengorkestrasi pembayaran, bukti unggah, dan verifikasi dengan model terkait. */
class Transaksicontroller
{
    use AuthTrait;


    // Pembayaran online penyewa hanya QRIS; tunai dicatat pemilik setelah diterima.
    private const METODE_VALID  = ['qris'];
    private const MAKS_UKURAN   = 5 * 1024 * 1024; // Maksimal 5 MB.
    private const FOLDER_BUKTI  = __DIR__ . '/../storage/payment-proofs';

    private Transaksi $transaksi;
    private Tagihan $tagihan;
    private AlokasiPembayaran $alokasi;

    /** Siapkan model transaksi terkait memakai koneksi database yang sama. */
    public function __construct(?PDO $db = null)
    {
        $this->startSession();
        $this->transaksi = new Transaksi($db);
        $this->tagihan   = new Tagihan($db);
        $this->alokasi   = new AlokasiPembayaran($db);
    }

    //pemilik: daftar transaksi yang ditujukan ke dirinya
    public function index(): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return [];
        }

        return $this->transaksi->getByPemilik($this->currentUserId());
    }

    //penyewa: riwayat transaksi miliknya
    public function riwayat(): array
    {
        if (!$this->isLogin() || !$this->hasRole('penyewa')) {
            return [];
        }

        return $this->transaksi->getByPenyewa($this->currentUserId());
    }

    /**
     * Menangani pengajuan penyewa: cek hak akses dan tagihan, validasi nominal
     * di server, simpan bukti, lalu minta model membuat transaksi pending.
     */
    public function bayar(int $idTagihan, array $data, ?array $fileBukti = null): array
    {
        if (!$this->isLogin() || !$this->hasRole('penyewa')) {
            return ['status' => false, 'pesan' => 'Akses ditolak'];
        }

        $tagihan = $this->tagihan->getDetailTagihan($idTagihan);
        if (!$tagihan || (int) $tagihan['id_user_penyewa'] !== $this->currentUserId()) {
            return ['status' => false, 'pesan' => 'Tagihan tidak ditemukan'];
        }

        $nominalInput = filter_var($data['nominal'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($nominalInput === false) {
            return ['status' => false, 'pesan' => 'Nominal pembayaran tidak valid'];
        }
        $nominal = round((float) $nominalInput, 2);
        $metode  = trim((string) ($data['metode_pembayaran'] ?? ''));
        $tanggal = trim($data['tanggal_bayar'] ?? '') ?: date('Y-m-d');

        if ($metode === 'tunai') {
            return ['status' => false, 'pesan' => 'Pembayaran tunai dilakukan langsung kepada pemilik. Pemilik akan mencatatnya setelah uang diterima.'];
        }
        if (!in_array($metode, self::METODE_VALID, true)) {
            return ['status' => false, 'pesan' => 'Metode pembayaran tidak valid'];
        }

        if (!$this->tanggalValid($tanggal) || $tanggal > date('Y-m-d')) {
            return ['status' => false, 'pesan' => 'Tanggal bayar tidak valid'];
        }

        $error = $this->cekBisaDibayar($tagihan, $nominal, true);
        if ($error !== null) {
            return ['status' => false, 'pesan' => $error];
        }

        $idPemilik = (int) ($tagihan['id_user_pemilik'] ?? 0);
        if ($idPemilik <= 0) {
            return ['status' => false, 'pesan' => 'Data pemilik unit tidak ditemukan'];
        }


        // Bukti pembayaran wajib untuk pengajuan QRIS; tunai dicatat pemilik.
        $bukti = $this->simpanBukti($fileBukti);
        if (!$bukti['ok']) {
            return ['status' => false, 'pesan' => $bukti['pesan']];
        }
        if ($bukti['path'] === null) {
            return ['status' => false, 'pesan' => 'Bukti pembayaran wajib diunggah'];
        }

        try {
            $id = $this->transaksi->buatPembayaranPenyewa([
                'id_user_penyewa'   => $this->currentUserId(),
                'id_user_pemilik'   => $idPemilik,
                'tanggal_bayar'     => $tanggal,
                'nominal'           => $nominal,
                'metode_pembayaran' => $metode,
                'bukti_pembayaran'  => $bukti['path'],
            ], $idTagihan);
        } catch (Throwable $error) {
            $this->hapusBukti($bukti['path']);
            throw $error;
        }

        if ($id === false) {
            $this->hapusBukti($bukti['path']);
            return ['status' => false, 'pesan' => 'Tagihan tidak dapat dibayar atau masih menunggu verifikasi.'];
        }

        return ['status' => true, 'pesan' => 'Bukti pembayaran dikirim untuk diverifikasi.', 'id_transaksi' => $id];
    }

    /** Catat pembayaran tunai yang sudah diterima pemilik secara langsung. */
    public function catatTunai(int $idTagihan, array $data, ?array $fileBukti = null): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return ['status' => false, 'pesan' => 'Akses ditolak'];
        }

        $tagihan = $this->tagihan->getDetailTagihan($idTagihan);
        if (!$tagihan || (int) $tagihan['id_user_pemilik'] !== $this->currentUserId()) {
            return ['status' => false, 'pesan' => 'Tagihan tidak ditemukan'];
        }

        $nominal = (float) ($data['nominal'] ?? 0);
        $tanggal = trim($data['tanggal_bayar'] ?? '') ?: date('Y-m-d');

        if (!$this->tanggalValid($tanggal) || $tanggal > date('Y-m-d')) {
            return ['status' => false, 'pesan' => 'Tanggal bayar tidak valid'];
        }

        $error = $this->cekBisaDibayar($tagihan, $nominal, true);
        if ($error !== null) {
            return ['status' => false, 'pesan' => $error];
        }

        $bukti = $this->simpanBukti($fileBukti);
        if (!$bukti['ok']) {
            return ['status' => false, 'pesan' => $bukti['pesan']];
        }

        try {
            $ok = $this->transaksi->catatPembayaranTunaiPemilik([
                'id_user_penyewa'  => (int) $tagihan['id_user_penyewa'],
                'id_user_pemilik'  => $this->currentUserId(),
                'tanggal_bayar'    => $tanggal,
                'nominal'          => $nominal,
                'bukti_pembayaran' => $bukti['path'],
            ], $idTagihan);
        } catch (Throwable $error) {
            $this->hapusBukti($bukti['path']);
            throw $error;
        }

        if (!$ok) {
            $this->hapusBukti($bukti['path']);
            return ['status' => false, 'pesan' => 'Gagal mencatat pembayaran tunai'];
        }

        return ['status' => true, 'pesan' => 'Pembayaran tunai berhasil dicatat'];
    }

    /** Validasi pemilik dan keputusan sebelum model mengubah status transaksi. */
    // [PEMWEB] Hanya pemilik transaksi pending yang dapat memberikan keputusan terima/tolak.
    public function verifikasi(int $idTransaksi, string $keputusan): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return ['status' => false, 'pesan' => 'Akses ditolak'];
        }

        if (!in_array($keputusan, ['terima', 'tolak'], true)) {
            return ['status' => false, 'pesan' => 'Keputusan tidak valid'];
        }

        $tr = $this->transaksi->getById($idTransaksi);
        if (!$tr || (int) $tr['id_user_pemilik'] !== $this->currentUserId()) {
            return ['status' => false, 'pesan' => 'Transaksi tidak ditemukan'];
        }

        if ($tr['status_transaksi'] !== 'menunggu_verifikasi') {
            return ['status' => false, 'pesan' => 'Transaksi sudah diproses'];
        }

        $ok = $this->transaksi->verifikasiTransaksi(
            $idTransaksi,
            $keputusan,
            $this->currentUserId()
        );

        return $ok
            ? ['status' => true,  'pesan' => $keputusan === 'terima' ? 'Pembayaran diterima' : 'Pembayaran ditolak']
            : ['status' => false, 'pesan' => 'Gagal memproses verifikasi'];
    }

    /** Cegah tagihan lunas, pending, nominal nol, atau pembayaran melebihi sisa. */
    private function cekBisaDibayar(array $tagihan, float $nominal, bool $wajibLunas = false): ?string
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

        if ($wajibLunas && abs($nominal - $sisa) > 0.01) {
            return 'Nominal harus sama dengan sisa tagihan (Rp ' . number_format($sisa, 0, ',', '.') . ')';
        }

        return null;
    }


    /**
     * Validasi upload dari MIME dan ukuran, beri nama acak, lalu simpan di luar public.
     * Hasil path relatif disimpan di database, bukan menerima path dari pengguna.
     */
    private function simpanBukti(?array $file): array
    {
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'path' => null, 'pesan' => ''];
        }

        if (($file['error'] ?? null) !== UPLOAD_ERR_OK
            || !isset($file['tmp_name'])
            || !is_string($file['tmp_name'])
            || !is_uploaded_file($file['tmp_name'])
        ) {
            return ['ok' => false, 'path' => null, 'pesan' => 'Upload bukti gagal'];
        }

        if ($file['size'] > self::MAKS_UKURAN) {
            return ['ok' => false, 'path' => null, 'pesan' => 'Ukuran bukti maksimal 5 MB'];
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

        return ['ok' => true, 'path' => 'storage/payment-proofs/' . $namaFile, 'pesan' => ''];
    }

    // Hapus file jika penyimpanan transaksi gagal agar tidak meninggalkan file yatim.
    private function hapusBukti(?string $path): void
    {
        if ($path !== null) {
            $lengkap = __DIR__ . '/../' . $path;
            if (is_file($lengkap)) {
                unlink($lengkap);
            }
        }
    }

    // Pastikan tanggal benar-benar berbentuk tanggal kalender YYYY-MM-DD.
    private function tanggalValid(string $tanggal): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $tanggal);
        return $d && $d->format('Y-m-d') === $tanggal;
    }
}