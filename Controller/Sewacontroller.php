<?php

require_once __DIR__ . '/../Model/Sewa.php';
require_once __DIR__ . '/../Model/Kontrakan.php';
require_once __DIR__ . '/../Model/AuthTrait.php';

/** [PEMWEB] Mengatur daftar, akses detail, dan perpanjangan kontrak sewa. */
class Sewacontroller
{
    use AuthTrait;

    private Sewa $sewa;
    private Kontrakan $kontrakan;

    public function __construct(?PDO $db = null)
    {
        $this->startSession();
        $this->sewa = new Sewa($db);
        $this->kontrakan = new Kontrakan($db);
    }

    // Pemilik hanya melihat kontrak pada unit miliknya.
    public function index(): array
    {
        if (!$this->hasRole('pemilik')) {
            return [];
        }

        return $this->sewa->getAllForPemilik($this->currentUserId());
    }

    // Kontrak aktif milik penyewa yang sedang login.
    public function kontrakSaya(): array
    {
        if (!$this->hasRole('penyewa')) {
            return [];
        }

        return $this->sewa->getKontrakAktifByPenyewa($this->currentUserId());
    }

    // Riwayat kontrak dibatasi ke penyewa yang sedang login.
    public function riwayat(): array
    {
        if (!$this->hasRole('penyewa')) {
            return [];
        }

        return $this->sewa->getAllPenyewa($this->currentUserId());
    }

    // Detail hanya boleh dilihat oleh pemilik unit atau penyewa pada kontrak itu.
    public function detail(int $idKontrakSewa): array|false
    {
        if (!$this->isLogin() || $idKontrakSewa < 1) {
            return false;
        }

        $kontrak = $this->sewa->getById($idKontrakSewa);
        if (!$kontrak || !$this->bolehAkses($kontrak)) {
            return false;
        }

        return $this->sewa->getDetailKontrakan($idKontrakSewa);
    }

    // Pemilik dapat menambah durasi kontrak aktif miliknya, maksimal 60 bulan.
    // [PEMWEB] Cegah perubahan usang/di luar kepemilikan sebelum model memperbarui kontrak dan tagihan.
    public function perpanjang(
        int $idKontrakSewa,
        int $jumlahBulan,
        string $tanggalBerakhirSaatIni
    ): array {
        if (!$this->hasRole('pemilik')) {
            return ['status' => false, 'pesan' => 'Akses ditolak.'];
        }

        if ($jumlahBulan < 1 || $jumlahBulan > 60 || !$this->tanggalValid($tanggalBerakhirSaatIni)) {
            return ['status' => false, 'pesan' => 'Durasi perpanjangan atau tanggal kontrak tidak valid.'];
        }

        $kontrak = $this->sewa->getById($idKontrakSewa);
        if (!$kontrak || !$this->milikPemilikLogin($kontrak)) {
            return ['status' => false, 'pesan' => 'Kontrak tidak ditemukan.'];
        }

        if ($kontrak['status_kontrak'] !== 'aktif') {
            return ['status' => false, 'pesan' => 'Hanya kontrak aktif yang bisa diperpanjang.'];
        }

        if ($kontrak['tanggal_berakhir'] !== $tanggalBerakhirSaatIni) {
            return ['status' => false, 'pesan' => 'Data kontrak berubah. Muat ulang halaman lalu coba lagi.'];
        }

        $ok = $this->sewa->perpanjangKontrak(
            $idKontrakSewa,
            $this->currentUserId(),
            $jumlahBulan,
            $tanggalBerakhirSaatIni
        );

        return $ok
            ? ['status' => true, 'pesan' => 'Kontrak dan jadwal tagihan berhasil diperpanjang.']
            : ['status' => false, 'pesan' => 'Perpanjangan gagal. Periksa pengajuan pengakhiran atau tagihan kontrak.'];
    }

    private function bolehAkses(array $kontrak): bool
    {
        if ($this->hasRole('pemilik')) {
            return $this->milikPemilikLogin($kontrak);
        }

        return $this->hasRole('penyewa')
            && (int) $kontrak['id_user_penyewa'] === $this->currentUserId();
    }

    private function milikPemilikLogin(array $kontrak): bool
    {
        $unit = $this->kontrakan->getById((int) $kontrak['id_kontrakan']);

        return is_array($unit)
            && (int) $unit['id_user_pemilik'] === $this->currentUserId();
    }

    private function tanggalValid(string $tanggal): bool
    {
        $date = DateTime::createFromFormat('!Y-m-d', $tanggal);

        return $date !== false && $date->format('Y-m-d') === $tanggal;
    }
}
