<?php

require_once __DIR__ . '/../Model/Sewa.php';
require_once __DIR__ . '/../Model/Kontrakan.php';
require_once __DIR__ . '/../Trait/AuthTrait.php';

class Sewacontroller
{
    use AuthTrait;

    private Sewa $sewa;
    private Kontrakan $kontrakan;

    public function __construct()
    {
        $this->startSession();
        $this->sewa      = new Sewa;
        $this->kontrakan = new Kontrakan;
    }

    //pemilik: daftar semua kontrak sewa
    public function index(): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return [];
        }

        return $this->sewa->getAllForPemilik();
    }

    //penyewa: kontrak aktif miliknya (untuk menu "kontrak saya")
    public function kontrakSaya(): array|false
    {
        if (!$this->isLogin() || !$this->hasRole('penyewa')) {
            return false;
        }

        return $this->sewa->getKontrakAktifByPenyewa((int) $_SESSION['id_user']);
    }

    //penyewa: riwayat semua kontraknya
    public function riwayat(): array
    {
        if (!$this->isLogin() || !$this->hasRole('penyewa')) {
            return [];
        }

        return $this->sewa->getAllPenyewa((int) $_SESSION['id_user']);
    }

    //detail 1 kontrak (pemilik unit atau penyewa yang bersangkutan)
    public function detail(int $idKontrakSewa): array|false
    {
        if (!$this->isLogin()) {
            return false;
        }

        // dicek dulu lewat getById(), karena getDetailKontrakan() bertipe array
        // dan akan TypeError kalau datanya tidak ada
        $kontrak = $this->sewa->getById($idKontrakSewa);
        if (!$kontrak || !$this->bolehAkses($kontrak)) {
            return false;
        }

        return $this->sewa->getDetailKontrakan($idKontrakSewa);
    }

    //pemilik: perpanjang kontrak yang masih aktif
    public function perpanjang(int $idKontrakSewa, string $tanggalBerakhirBaru, string $tanggalJatuhTempoBaru): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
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

        $ok = $this->sewa->perpanjangKontrak($idKontrakSewa, $tanggalBerakhirBaru, $tanggalJatuhTempoBaru);

        return $ok
            ? ['status' => true,  'pesan' => 'Kontrak berhasil diperpanjang']
            : ['status' => false, 'pesan' => 'Gagal memperpanjang kontrak'];
    }

    //helper: boleh akses kontrak ini? (pemilik unit atau penyewa kontrak)
    private function bolehAkses(array $kontrak): bool
    {
        if ($this->hasRole('pemilik')) {
            return $this->milikPemilikLogin($kontrak);
        }

        if ($this->hasRole('penyewa')) {
            return (int) $kontrak['id_user_penyewa'] === (int) $_SESSION['id_user'];
        }

        return false;
    }

    //helper: unit pada kontrak ini milik pemilik yang login?
    private function milikPemilikLogin(array $kontrak): bool
    {
        $unit = $this->kontrakan->getById((int) $kontrak['id_kontrakan']);
        return $unit && (int) $unit['id_user_pemilik'] === (int) $_SESSION['id_user'];
    }

    private function tanggalValid(string $tanggal): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $tanggal);
        return $d && $d->format('Y-m-d') === $tanggal;
    }
}