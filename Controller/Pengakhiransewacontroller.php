<?php

require_once __DIR__ . '/../Model/Pengakhiran_sewa.php';
require_once __DIR__ . '/../Model/Sewa.php';
require_once __DIR__ . '/../Model/Kontrakan.php';
require_once __DIR__ . '/../Trait/AuthTrait.php';

class Pengakhiransewacontroller
{
    use AuthTrait;

    private PengakhiranSewa $pengakhiran;
    private Sewa $sewa;
    private Kontrakan $kontrakan;

    public function __construct()
    {
        $this->startSession();
        $this->pengakhiran = new pengakhiranSewa;
        $this->sewa = new Sewa;
        $this->kontrakan = new Kontrakan;
    }

    // pemilik: daftar semua pengajuan di kontrakannya
    public function index(): array
    {
        if (!$this->isLogin() || !$this->hasrole('pemilik')) {
            return [];
        }
        
        return $this->pengakhiran->getAllForPemilik();
    }

    //penyewa: riwayat pengajuan milik penyewa
    public function riwayat(): array
    {
        if (!$this->isLogin() || !$this->hasRole('penyewa')) {
            return [];
        }

        return $this->pengakhiran->getByPenyewa((int) $_SESSION['id_user']);
    }

    //detail 1 pengajuan (pemilik unit atau penyewa yang mengajukan)
    public function detail(int $idPengakhiran): array|false
    {
        if (!$this->isLogin()) {
            return false;
        }

        $data = $this->pengakhiran->getDetailById($idPengakhiran);
        if (!$data) {
            return false;
        }

        $idUser = (int) $_SESSION['id_user'];
        
        if ($this->hasRole('pemilik') && $this->milikPemilikLogin($data)) {
            return $data;
        }

        if ($this->hasRole('penyewa') && (int) $data['id_user_penyewa'] === $idUser) {
            return $data;
        }
        
        return false;
    }

    //penyewa mengajukan pengakhiran sewa
    public function ajukan(int $idKontrakSewa, array $data): array
    {
        if (!$this->isLogin() || !$this->hasRole('penyewa')) {
            return ['status' => false, 'pesan' => 'Akses ditolak'];
        }
        
        $sewa = $this->sewa->getById($idKontrakSewa);
        
        //kontrak harus milik penyewa yang login dan masih aktif
        if (!$sewa || (int) $sewa['id_user_penyewa'] !== (int) $_SESSION['id_user']) {
            return ['status' => false, 'pesan' => 'Data sewa tidak ditemukan'];
        }
        
        if ($sewa['status_kontrak'] !== 'aktif') {
            return ['status' => false, 'pesan' => 'Kontrak sewa tidak aktif'];
        }

        //cegah pengajuan ganda
        if ($this->adaPengajuanPending((int) $_SESSION['id_user'], $idKontrakSewa)) {
            return ['status' => false, 'pesan' => 'Masih ada pengajuan yang menunggu keputusan'];
        }

        $tanggalKeluar = trim($data['tanggal_rencana_keluar'] ?? '');
        $alasan = trim($data['alasan'] ?? '');

        if ($alasan === '') {
            return ['status' => false, 'pesan' => 'Alasan wajib diisi '];
        }
        if (!$this->tanggalValid($tanggalKeluar) || $tanggalKeluar < date('Y-m-d')) {
            return ['status' => false, 'pesan' => 'Tanggal rencana keluar tidak valid'];
        }

        $id = $this->pengakhiran->ajukanPengakhiran($idKontrakSewa, $tanggalKeluar, $alasan);
        
        if ($id === false) {
            return ['status' => false, 'pesan' => 'Gagal mengajukan pengakhiran sewa'];
        }

        return ['status' => true, 'pesan' => 'Pengajuan berhasil dikirim', 'id_pengakhiran' => $id];
    }

    //pemilik menyetujui pengajuan
    public function setujui(int $idPengakhiran, string $catatan = ''): array
    {
        $data = $this->ambilPengajuanPemilik($idPengakhiran);
        if (is_array($data) && isset($data['status'])) {
            return $data; //berisi pesan error
        }

        //tidak boleh disetujui kalau masih ada tunggakan
        if (!$this->pengakhiran->sudahLunasKewajiban((int) $data['id_kontrak_sewa'])) {
            return ['status' => false, 'pesan' => 'penyewa masih memiliki tunggakan'];
        }

        $ok = $this->pengakhiran->setujuiPengakhiran($data, trim($catatan));

        return $ok
            ? ['status' => true, 'pesan' => 'Pengakhiran sewa disetujui']
            : ['status' => false, 'pesan' => 'Gagal menyetujui pengakhiran sewa'];
    }

    //pemilik menolak pengajuan
    public function tolak(int $idPengakhiran, string $catatan): array
    {
        $data = $this->ambilPengajuanPemilik($idPengakhiran);
        if (is_array($data) && isset($data['status'])) {
            return $data;
        }

        $catatan = trim($catatan);
        if ($catatan === '') {
            return ['status' => false, 'pesan' => 'Catatan penolakan wajib diisi'];
        }

        $ok = $this->pengakhiran->tolakPengakhiran($idPengakhiran, $catatan);
        
        return $ok
            ? ['status' => true, 'pesan' => 'Pengajuan ditolak']
            : ['status' => false, 'pesan' => 'Gagal menolak pengajuan'];
    }

    //helper: validasi akses pemilik + status masih pending
    //return data pengajuan jika lolos, atau array ['status'=>false...] jika gagal 
    private function ambilPengajuanPemilik(int $idPengakhiran): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return ['status' => false, 'pesan' => 'Akses ditolak'];
        }
        
        $data = $this->pengakhiran->getDetailById($idPengakhiran);

        if (!$data || !$this->milikPemilikLogin($data)) {
            return ['status' => false, 'pesan' => 'Data pengajuan tidak ditemukan'];
        }

        if ($data['status_pengakhiran'] !== 'pending') {
            return ['status' => false, 'pesan' => 'Pengajuan sudah diproses'];
        }

        return $data;
    }

    private function tanggalValid(string $tanggal): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $tanggal);
        return $d && $d->format('Y-m-d') === $tanggal;
    }
    //helper: cek apakah kontrak ini masih punya pengajuan pengakhiran yang pending
    private function adaPengajuanPending(int $idPenyewa, int $idKontrakSewa): bool
    {
        foreach ($this->pengakhiran->getByPenyewa($idPenyewa) as $p) {
            if ((int) $p['id_kontrak_sewa'] === $idKontrakSewa
                && $p['status_pengakhiran'] === 'pending') {
                return true;
            }
        }
        return false;
    }

    //helper: cek apakah unit di pengajuan ini milik pemilik yang sedang login
    private function milikPemilikLogin(array $data): bool
    {
        $unit = $this->kontrakan->getById((int) $data['id_kontrakan']);

        return $unit && (int) $unit['id_user_pemilik'] === (int) $_SESSION['id_user'];
    }
}