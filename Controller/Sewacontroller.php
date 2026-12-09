<?php

require_once __DIR__ . '/../Model/Sewa.php';
require_once __DIR__ . '/../Model/Kontrakan.php';
require_once __DIR__ . '/../Model/AuthTrait.php';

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

    // Pemilik dapat memperpanjang hanya kontrak aktif pada unit miliknya.
    public function perpanjang(
        int $idKontrakSewa,
        string $tanggalBerakhirBaru,
        string $tanggalJatuhTempoBaru
    ): array {
        if (!$this->hasRole('pemilik')) {
            return ['status' => false, 'pesan' => 'Akses ditolak'];
        }

        $kontrak = $this->sewa->getById($idKontrakSewa);
        if (!$kontrak || !$this->milikPemilikLogin($kontrak)) {
            return ['status' => false, 'pesan' => 'Kontrak tidak ditemukan'];
        }

        if ($kontrak['status_kontrak'] !== 'aktif') {
            return ['status' => false, 'pesan' => 'Hanya kontrak aktif yang bisa diperpanjang'];
        }

        if (!$this->tanggalValid($tanggalBerakhirBaru) || !$this->tanggalValid($tanggalJatuhTempoBaru)) {
            return ['status' => false, 'pesan' => 'Format tanggal tidak valid'];
        }

        if ($tanggalBerakhirBaru <= $kontrak['tanggal_berakhir']) {
            return ['status' => false, 'pesan' => 'Tanggal berakhir baru harus setelah tanggal berakhir saat ini'];
        }

        if ($tanggalJatuhTempoBaru < date('Y-m-d')) {
            return ['status' => false, 'pesan' => 'Tanggal jatuh tempo baru tidak valid'];
        }

        $ok = $this->sewa->perpanjangKontrak(
            $idKontrakSewa,
            $this->currentUserId(),
            $tanggalBerakhirBaru,
            $tanggalJatuhTempoBaru
        );

        return $ok
            ? ['status' => true, 'pesan' => 'Kontrak berhasil diperpanjang']
            : ['status' => false, 'pesan' => 'Gagal memperpanjang kontrak'];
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
