<?php

require_once __DIR__ . '/../Model/Notifikasi.php';
require_once __DIR__ . '/../Trait/AuthTrait.php';

class Notifikasicontroller
{
    use AuthTrait;

    private Notifikasi $notifikasi;

    public function __construct()
    {
        $this->startSession();
        $this->notifikasi = new Notifikasi;
    }

    //daftar notifikasi milik user yang login (sesuai role)
    public function index(): array
    {
        if (!$this->isLogin()) {
            return [];
        }

        $idUser = (int) $_SESSION['id_user'];

        if ($this->hasRole('pemilik')) {
            return $this->notifikasi->getByPemilik($idUser);
        }

        if ($this->hasRole('penyewa')) {
            return $this->notifikasi->getByPenyewa($idUser);
        }

        return [];
    }

    //jumlah notifikasi belum dibaca (untuk badge/lonceng di navbar)
    public function jumlahBelumDibaca(): int
    {
        if (!$this->isLogin()) {
            return 0;
        }

        $role = $_SESSION['role'] ?? '';

        if (!in_array($role, ['pemilik', 'penyewa'], true)) {
            return 0;
        }

        return $this->notifikasi->hitungBelumDibaca((int) $_SESSION['id_user'], $role);
    }

    //tandai 1 notifikasi sudah dibaca
    public function tandaiDibaca(int $idNotifikasi): bool
    {
        if (!$this->isLogin() || !$this->milikUserLogin($idNotifikasi)) {
            return false;
        }

        return $this->notifikasi->tandaiSudahDibaca($idNotifikasi);
    }

    //tandai semua notifikasi user yang login sudah dibaca
    public function tandaiSemuaDibaca(): bool
    {
        if (!$this->isLogin()) {
            return false;
        }

        $role = $_SESSION['role'] ?? '';

        if (!in_array($role, ['pemilik', 'penyewa'], true)) {
            return false;
        }

        return $this->notifikasi->tandaiSemuaSudahDibaca((int) $_SESSION['id_user'], $role);
    }

    //helper: pastikan notifikasi itu memang ditujukan untuk user yang login
    private function milikUserLogin(int $idNotifikasi): bool
    {
        $notif = $this->notifikasi->getById($idNotifikasi);

        if (!$notif) {
            return false;
        }

        $idUser     = (int) $_SESSION['id_user'];
        $keterangan = (string) $notif['keterangan'];

        if ($this->hasRole('pemilik')) {
            return (int) $notif['id_user_pemilik'] === $idUser
                && str_starts_with($keterangan, 'pemilik:');
        }

        if ($this->hasRole('penyewa')) {
            return (int) $notif['id_user_penyewa'] === $idUser
                && str_starts_with($keterangan, 'penyewa:');
        }

        return false;
    }
}