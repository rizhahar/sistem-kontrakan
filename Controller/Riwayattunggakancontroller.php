<?php

require_once __DIR__ . '/../Model/Riwayat_tunggakan.php';
require_once __DIR__ . '/../Model/Tagihan.php';
require_once __DIR__ . '/../Model/Sewa.php';
require_once __DIR__ . '/../Model/Kontrakan.php';
require_once __DIR__ . '/../Trait/AuthTrait.php';

class Riwayattunggakancontroller
{
    use AuthTrait;

    private Tunggakan $tunggakan;
    private Tagihan $tagihan;
    private Sewa $sewa;
    private Kontrakan $kontrakan;

    public function __construct()
    {
        $this->startSession();
        $this->tunggakan = new Tunggakan;
        $this->tagihan   = new Tagihan;
        $this->sewa      = new Sewa;
        $this->kontrakan = new Kontrakan;
    }

    //pemilik: daftar semua tagihan yang menunggak
    public function index(): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return [];
        }

        return $this->tunggakan->getDaftarTunggakanPemilik();
    }

    //penyewa: daftar tunggakan miliknya sendiri
    public function milikSaya(): array
    {
        if (!$this->isLogin() || !$this->hasRole('penyewa')) {
            return [];
        }

        return $this->tunggakan->getTunggakanByPenyewa((int) $_SESSION['id_user']);
    }

    //riwayat tindakan pada 1 tagihan (pemilik, atau penyewa yang memiliki tagihan itu)
    public function riwayatTagihan(int $idTagihan): array
    {
        if (!$this->isLogin()) {
            return [];
        }

        $tagihan = $this->tagihan->getDetailTagihan($idTagihan);
        if (!$tagihan) {
            return [];
        }

        $boleh = $this->hasRole('pemilik') || ($this->hasRole('penyewa') && (int) $tagihan['id_user_penyewa'] === (int) $_SESSION['id_user']);

        if (!$boleh) {
            return [];
        }

        return $this->tunggakan->getRiwayatByTagihan($idTagihan);
    }

    //pemilik: beri peringatan atau denda keterlambatan
    public function beriTindakan(int $idTagihan, string $jenis, string $catatan, ?float $nominalDenda = null): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return ['status' => false, 'pesan' => 'Akses ditolak'];
        }

        if (!in_array($jenis, ['peringatan', 'denda_keterlambatan'], true)) {
            return ['status' => false, 'pesan' => 'Jenis tindakan tidak valid'];
        }

        $catatan = trim($catatan);
        if ($catatan === '') {
            return ['status' => false, 'pesan' => 'Catatan wajib diisi'];
        }

        // tagihan harus memang sedang menunggak
        if (!$this->adaDiDaftar($this->tunggakan->getDaftarTunggakanPemilik(), $idTagihan)) {
            return ['status' => false, 'pesan' => 'Tagihan tidak termasuk tunggakan'];
        }

        if ($jenis === 'denda_keterlambatan') {
            if ($nominalDenda === null || $nominalDenda <= 0) {
                return ['status' => false, 'pesan' => 'Nominal denda tidak valid'];
            }

            // cegah denda diberikan berulang pada tagihan yang sama
            foreach ($this->tunggakan->getRiwayatByTagihan($idTagihan) as $r) {
                if ($r['jenis_tindakan'] === 'denda_keterlambatan') {
                    return ['status' => false, 'pesan' => 'Denda sudah pernah diberikan pada tagihan ini'];
                }
            }
        } else {
            $nominalDenda = null;
        }

        $ok = $this->tunggakan->catatTindakan(
            (int) $_SESSION['id_user'], $idTagihan, $jenis, $catatan, $nominalDenda
        );

        return $ok
            ? ['status' => true,  'pesan' => 'Tindakan berhasil dicatat']
            : ['status' => false, 'pesan' => 'Gagal mencatat tindakan'];
    }

    //penyewa: mengajukan keringanan atas tagihan yang menunggak
    public function ajukanKeringanan(int $idTagihan, string $alasan): array
    {
        if (!$this->isLogin() || !$this->hasRole('penyewa')) {
            return ['status' => false, 'pesan' => 'Akses ditolak'];
        }

        $alasan = trim($alasan);
        if ($alasan === '') {
            return ['status' => false, 'pesan' => 'Alasan wajib diisi'];
        }

        // hanya boleh untuk tunggakan milik penyewa yang login
        $milikSaya = $this->tunggakan->getTunggakanByPenyewa((int) $_SESSION['id_user']);
        if (!$this->adaDiDaftar($milikSaya, $idTagihan)) {
            return ['status' => false, 'pesan' => 'Tagihan tidak ditemukan atau tidak menunggak'];
        }

        if ($this->adaPengajuanPending($idTagihan)) {
            return ['status' => false, 'pesan' => 'Masih ada pengajuan keringanan yang menunggu keputusan'];
        }

        // id pemilik diambil dari tagihan -> sewa -> kontrakan
        $idPemilik = $this->idPemilikDariTagihan($idTagihan);
        if ($idPemilik === null) {
            return ['status' => false, 'pesan' => 'Data pemilik unit tidak ditemukan'];
        }

        $ok = $this->tunggakan->catatTindakan($idPemilik, $idTagihan, 'pengajuan_keringanan', $alasan);

        return $ok
            ? ['status' => true,  'pesan' => 'Pengajuan keringanan berhasil dikirim']
            : ['status' => false, 'pesan' => 'Gagal mengirim pengajuan'];
    }

    //pemilik: menyetujui keringanan (jatuh tempo baru, total tagihan boleh diubah)
    public function setujuiKeringanan(int $idTagihan, string $jatuhTempoBaru, ?float $totalTagihanBaru = null, string $catatan = ''): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return ['status' => false, 'pesan' => 'Akses ditolak'];
        }

        if (!$this->tagihan->getDetailTagihan($idTagihan)) {
            return ['status' => false, 'pesan' => 'Tagihan tidak ditemukan'];
        }

        if (!$this->adaPengajuanPending($idTagihan)) {
            return ['status' => false, 'pesan' => 'Tidak ada pengajuan keringanan yang menunggu'];
        }

        if (!$this->tanggalValid($jatuhTempoBaru) || $jatuhTempoBaru < date('Y-m-d')) {
            return ['status' => false, 'pesan' => 'Tanggal jatuh tempo baru tidak valid'];
        }

        if ($totalTagihanBaru !== null && $totalTagihanBaru <= 0) {
            return ['status' => false, 'pesan' => 'Total tagihan baru tidak valid'];
        }

        if (!$this->tagihan->setujuiKeringananTagihan($idTagihan, $jatuhTempoBaru, $totalTagihanBaru)) {
            return ['status' => false, 'pesan' => 'Gagal memperbarui tagihan'];
        }

        $catatan = trim($catatan) !== '' ? trim($catatan) : 'Keringanan disetujui';
        $this->tunggakan->catatTindakan((int) $_SESSION['id_user'], $idTagihan, 'keringanan_disetujui', $catatan);

        return ['status' => true, 'pesan' => 'Keringanan disetujui'];
    }

    //pemilik: menolak pengajuan keringanan
    public function tolakKeringanan(int $idTagihan, string $catatan): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return ['status' => false, 'pesan' => 'Akses ditolak'];
        }

        $catatan = trim($catatan);
        if ($catatan === '') {
            return ['status' => false, 'pesan' => 'Catatan penolakan wajib diisi'];
        }

        if (!$this->adaPengajuanPending($idTagihan)) {
            return ['status' => false, 'pesan' => 'Tidak ada pengajuan keringanan yang menunggu'];
        }

        $ok = $this->tunggakan->catatTindakan((int) $_SESSION['id_user'], $idTagihan, 'keringanan_ditolak', $catatan);

        return $ok
            ? ['status' => true,  'pesan' => 'Pengajuan keringanan ditolak']
            : ['status' => false, 'pesan' => 'Gagal menolak pengajuan'];
    }

    //helper: apakah id tagihan ada di daftar hasil query
    private function adaDiDaftar(array $daftar, int $idTagihan): bool
    {
        foreach ($daftar as $row) {
            if ((int) $row['id_tagihan'] === $idTagihan) {
                return true;
            }
        }
        return false;
    }

    //helper: pengajuan keringanan masih menunggu jika tindakan keringanan terbaru adalah 'pengajuan_keringanan'
    private function adaPengajuanPending(int $idTagihan): bool
    {
        $jenisKeringanan = ['pengajuan_keringanan', 'keringanan_disetujui', 'keringanan_ditolak'];

        // riwayat sudah diurutkan dari yang terbaru
        foreach ($this->tunggakan->getRiwayatByTagihan($idTagihan) as $r) {
            if (in_array($r['jenis_tindakan'], $jenisKeringanan, true)) {
                return $r['jenis_tindakan'] === 'pengajuan_keringanan';
            }
        }
        return false;
    }

    //helper: cari id pemilik unit dari tagihan
    private function idPemilikDariTagihan(int $idTagihan): ?int
    {
        $tagihan = $this->tagihan->getById($idTagihan);
        if (!$tagihan) {
            return null;
        }

        $sewa = $this->sewa->getById((int) $tagihan['id_kontrak_sewa']);
        if (!$sewa) {
            return null;
        }

        $unit = $this->kontrakan->getById((int) $sewa['id_kontrakan']);
        return $unit ? (int) $unit['id_user_pemilik'] : null;
    }

    private function tanggalValid(string $tanggal): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $tanggal);
        return $d && $d->format('Y-m-d') === $tanggal;
    }
}