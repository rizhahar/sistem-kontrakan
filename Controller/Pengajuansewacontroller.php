<?php

require_once __DIR__ . '/../Model/Pengajuan_sewa.php';
require_once __DIR__ . '/../Model/kontrakan.php';
require_once __DIR__ . '/../Trait/AuthTrait.php';

class Pengajuansewacontroller
{
    use AuthTrait;

    private PengajuanSewa $pengajuan;
    private Kontrakan $kontrakan;

    public function __construct()
    {
        $this->startSession();

        $this->pengajuan = new PengajuanSewa();
        $this->kontrakan = new Kontrakan();
    }

    //tampilan pengajuan sewa milik penyewa
    public function indexPenyewa(): array
    {
        if (!$this->isLogin() || !$this->hasRole('penyewa')){ 
            return [];
        }

        return $this->pengajuan->getByPenyewa((int) $_SESSION['id_user']);
    }

    //membuat pengajuan sewa untuk penyewa
    public function bPengajuan(array $data): array
    {
        //validasi login dan role
        if (!$this->isLogin() || !$this->hasRole('penyewa')){
            return ['status' => false, 'pesan' => 'Akses ditolak'];
        }

        $idPenyewa = (int) $_SESSION['id_user'];
        $idKontrakan = (int) ($data['id_kontrakan'] ?? 0);

        if ($idKontrakan <= 0){
            return ['status' => false, 'pesan' => 'Unit kontrakan tidak valid'];
        }

        //cek apakah masih ada pengajuan yang belum di putuskan pemilik
        if ($this->pengajuan->pengajuanPending($idPenyewa)){
            return [
                'status' => false,
                'pesan' => 'Anda masih memiliki pengajuan sewa yang belum diputuskan'
            ];
        }

        //cek kesesuaian jenis pengajuan
        $jenisValid = ['sewa baru', 'pindah unit'];
        $jenisPengajuan = trim($data['jenis_pengajuan'] ?? '');

        if (!in_array($jenisPengajuan, $jenisValid, true)){
            return ['status' => false, 'pesan' => 'Jenis pengajuan tidak valid'];
        }

        //validasi kesesuaian jenis pengajuan dengan status sewa
        $sewaAktif = $this->pengajuan->getSewaAktifPenyewa($idPenyewa);

        //jika sewa baru maka tidak bisa memilih jenis pengajuan sewa baru
        if ($jenisPengajuan === 'sewa baru' && $sewaAktif) {
            return [
                'status' => false,
                'pesan' => 'Anda sudah memiliki kontrakan aktif, silakan pilih jenis pengajuan pindah unit'
            ];
        }

        //jika pindah unit status sewa harus aktif dan tidak bisa mengajukan pindah unit ke tempat yang saman
        if ($jenisPengajuan === 'pindah unit'){
            if (!$sewaAktif) {
                return [
                    'status' => false,
                    'pesan' => 'Pengajuan pindah unit hanya bisa untuk penyewa yang sedang menempati unit aktif'
                ];
            }

            if ((int) $sewaAktif['id_kontrakan'] === $idKontrakan){
                return [
                    'status' => false,
                    'pesan' => 'Unit tujuan pindah tidak boleh sama dengan unit yang anda tempati'
                ];
            }
        }

        //validasi input tanggal durasi
        $tMulai = trim($data['tanggal_mulai'] ?? '');
        $dSewa = (int) ($data['durasi'] ?? '');

        if ($tMulai === '' || $dSewa <= 0) {
            return ['status' => false, 'pesan' => 'Tanggal mulai dan durasi wajib diisi'];
        }

        $dataAman = [
            'id_user_penyewa' => $idPenyewa,
            'id_kontrakan' => $idKontrakan,
            'jenis_pengajuan' => $jenisPengajuan,
            'tanggal_mulai' => $tMulai,
            'durasi' => $dSewa,
            'status_pengajuan' => 'pending',
            'alasan_penolaka' => null,
            'tanggal_pengajuan' => date('Y-m-d'),
        ];

        if ($this->pengajuan->createPengajuan($dataAman)){
            return ['status' => true, 'pesan' => 'Pengajuan berhasil dikirim, silahkan tunggu konfirmasi pemilik'];
        }
        return ['status' => false, 'pesan' => 'Gagal mengirimkan pengajuan'];
    }

    //detail pengajuan pemilik dan penyewa
    public function detail(int $id): array|false
    {
        if (!$this->isLogin()){
            return false;
        }

        $data = $this->pengajuan->getDetailById($id);
        if (!$data){
            return false;
        }

        //penyewa hanya bisa melihat miliknya sendiri
        if ($this->hasRole('penyewa')){
            return ((int) $data['id_user_penyewa'] === (int) $_SESSION['id_user'] ? $data : false);
        }

        //pemilik dapat melihat pengajuan untuk setiap unitnya
        if ($this->hasRole('pemilik')) {
            return ((int) $data['id_user_pemilik'] === (int) $_SESSION['id_user'] ? $data : false);
        }
        return false;
    }

    //menyetejui pengajuan untuk role pemilik
    public function setujui(int $id, array $data = []): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return ['status' => false, 'pesan' => 'Akses ditolak.'];
        }

        $dataPengajuan = $this->pengajuan->getById($id);
        if (!$dataPengajuan || $dataPengajuan['status_pengajuan'] !== 'menunggu') {
            return ['status' => false, 'pesan' => 'Pengajuan tidak ditemukan atau sudah diproses.'];
        }

        $unit = $this->kontrakan->getById((int) $dataPengajuan['id_kontrakan']);
        if (!$unit || (int) $unit['id_user_pemilik'] !== (int) $_SESSION['id_user']) {
            return ['status' => false, 'pesan' => 'Unit kontrakan tidak valid.'];
        }

        if ($unit['status_unit'] !== 'tersedia') {
            return ['status' => false, 'pesan' => 'Unit kontrakan tujuan sudah terisi atau sedang perbaikan.'];
        }

        // Siapkan opsi tagihan untuk tabel 'sewa' (dengan nilai default jika tidak dikirim dari form)
        $opsiTagihan = [
            'metode_tagihan_awal' => trim($data['metode_tagihan_awal'] ?? 'bulanan'),
            'jadwal_tagihan'      => trim($data['jadwal_tagihan'] ?? 'bulanan'),
            'tanggal_jatuh_tempo' => trim($data['tanggal_jatuh_tempo'] ?? $dataPengajuan['tanggal_mulai']),
        ];

        if ($this->pengajuan->prosesSetujuiPengajuan($dataPengajuan, $unit, $opsiTagihan)) {
            return ['status' => true, 'pesan' => 'Pengajuan berhasil disetujui dan kontrak sewa telah dibuat.'];
        }

        return ['status' => false, 'pesan' => 'Gagal menyetujui pengajuan.'];
    }

    //tolak pengajuan
    public function tolak(int $id, string $alasan): array
    {
        if(!$this->isLogin() || !$this->hasRole('pemilik')){
            return ['status' => false, 'pesan' => 'Akses ditolak'];
        }

        $data = $this->pengajuan->getById($id);

        if (!$data || $data['status_pengajuan'] !== 'pending'){
            return['status' => false, 'pesan' => 'Pengajuan tidak dapat ditemukan'];
        }

        $unit = $this->kontrakan->getById((int) $data['id_kontrakan']) ;

        if (!$unit || (int) $unit['id_user_pemilik'] !== (int) $_SESSION['id_user']){
            return['status' => false, 'pesan' => 'Unit kontrakan tidak valid'];
        }

        $alasanBersih = trim($alasan);
        if ($alasanBersih === ''){
            return['status' => false, 'pesan' => 'Alasan penolakan wajib diisi'];
        }

        if ($this->pengajuan->tolakPengajuan($id, $alasanBersih)){
            return['status' => true, 'pesan' => 'Pengajuan sewa berhasil ditolak'];
        }
        return['status' => false, 'pesan' => 'Gagal memproses penolakan pengajuan'];
    }

    //menghapus pengajuan
    public function delete(int $id): array
    {
        if (!$this->isLogin() || !$this->hasRole('penyewa')){
            return['status' => false, 'pesan' => 'Akses ditolak'];
        }

        $data = $this->pengajuan->getById($id);
        if (!$data) {
            return['status' => false, 'pesan' => 'Data pengajuan tidak ditemukan'];
        }

        if ($data['status_pengajuan'] !== 'ditolak') {
            return [
                'status' => false,
                'pesan' => 'Hanya pengajuan yang berstatus ditolak yang dapat dihapus'
            ];
        }

        if ($this->pengajuan->deletePengajuan($id)){
            return['status' => true, 'pesan' => 'Data pengajuan berhasil dihapus'];
        }

        return['status' => false, 'pesan' => 'Gagal menghapus data pengajuan'];
    }
}