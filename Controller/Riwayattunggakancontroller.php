<?php

require_once __DIR__ . '/../Model/Riwayat_tunggakan.php';
require_once __DIR__ . '/../Model/Tagihan.php';
require_once __DIR__ . '/../Model/AuthTrait.php';

/** [PEMWEB] Menyediakan daftar tunggakan dan riwayat tindakannya sesuai role pemilik/penyewa. */
class Riwayattunggakancontroller
{
    use AuthTrait;

    private RiwayatTunggakan $riwayat;
    private Tagihan $tagihan;

    public function __construct(?PDO $pdo = null)
    {
        $this->startSession();
        $this->riwayat = new RiwayatTunggakan($pdo);
        $this->tagihan = new Tagihan($pdo);
    }

    // Daftar tagihan menunggak milik pemilik yang sedang login.
    public function index(): array
    {
        if (!$this->hasRole('pemilik')) {
            return [];
        }

        $this->tagihan->tandaiLewatJatuhTempo();
        return $this->riwayat->getDaftarTunggakanPemilik($this->currentUserId());
    }

    // Daftar tagihan menunggak milik penyewa yang sedang login.
    public function milikSaya(): array
    {
        if (!$this->hasRole('penyewa')) {
            return [];
        }

        $this->tagihan->tandaiLewatJatuhTempo();
        return $this->riwayat->getTunggakanByPenyewa($this->currentUserId());
    }

    // Riwayat hanya dapat dilihat pemilik terkait atau penyewa pemilik tagihan.
    // [PEMWEB] Periksa hubungan akun dengan tagihan sebelum membuka catatan tindakannya.
    public function riwayatTagihan(int $idTagihan): array
    {
        if (!$this->isLogin()) {
            return [];
        }

        $tagihan = $this->tagihan->getDetailTagihan($idTagihan);
        if (!$tagihan) {
            return [];
        }

        $userId = $this->currentUserId();
        $boleh = ($this->hasRole('pemilik') && (int) $tagihan['id_user_pemilik'] === $userId)
            || ($this->hasRole('penyewa') && (int) $tagihan['id_user_penyewa'] === $userId);

        return $boleh ? $this->riwayat->getByTagihan($idTagihan) : [];
    }

    // Ambil riwayat tindakan sesuai akun pemilik.
    public function riwayatPemilik(): array
    {
        if (!$this->hasRole('pemilik')) {
            return [];
        }

        return $this->riwayat->getByPemilik($this->currentUserId());
    }

    // Ambil riwayat tindakan sesuai akun penyewa.
    public function riwayatSaya(): array
    {
        if (!$this->hasRole('penyewa')) {
            return [];
        }

        return $this->riwayat->getByPenyewa($this->currentUserId());
    }
}
