<?php

require_once __DIR__ . '/../Model/Pengakhiran_sewa.php';
require_once __DIR__ . '/../Model/Sewa.php';
require_once __DIR__ . '/../Model/Kontrakan.php';
require_once __DIR__ . '/../Model/AuthTrait.php';

/** [PEMWEB] Mengelola permohonan akhir sewa, pemeriksaan kewajiban, dan keputusan pemilik. */
class Pengakhiransewacontroller
{
    use AuthTrait;

    private PengakhiranSewa $pengakhiran;
    private Sewa $sewa;
    private Kontrakan $kontrakan;

    public function __construct(?PDO $pdo = null)
    {
        $this->startSession();
        $this->pengakhiran = new PengakhiranSewa($pdo);
        $this->sewa = new Sewa($pdo);
        $this->kontrakan = new Kontrakan($pdo);
    }

    // Pemilik: daftar pengajuan yang terkait dengan unit miliknya.
    public function index(): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return [];
        }

        return $this->pengakhiran->getAllForPemilik($this->currentUserId());
    }

    // Alias agar pemanggil baru tetap eksplisit soal role.
    public function indexPemilik(): array
    {
        return $this->index();
    }

    // Penyewa: riwayat pengakhiran untuk kontrak miliknya.
    public function riwayat(): array
    {
        if (!$this->isLogin() || !$this->hasRole('penyewa')) {
            return [];
        }

        return $this->pengakhiran->getByPenyewa($this->currentUserId());
    }

    public function riwayatPenyewa(): array
    {
        return $this->riwayat();
    }

    // Detail hanya boleh dilihat pemilik unit atau penyewa pada kontrak tersebut.
    public function detail(int $idPengakhiran): array|false
    {
        if (!$this->isLogin()) {
            return false;
        }

        $data = $this->pengakhiran->getDetailById($idPengakhiran);
        if (!$data) {
            return false;
        }

        if ($this->hasRole('pemilik') && $this->milikPemilikLogin($data)) {
            return $data;
        }
        if ($this->hasRole('penyewa')
            && (int) $data['id_user_penyewa'] === $this->currentUserId()
        ) {
            return $data;
        }

        return false;
    }

    // Penyewa mengajukan pengakhiran untuk kontraknya yang masih aktif.
    // [PEMWEB] Pastikan kontrak milik penyewa, masih aktif, dan tanggal keluar sesuai periode tagihan.
    public function ajukan(int $idKontrakSewa, array $data): array
    {
        if (!$this->isLogin() || !$this->hasRole('penyewa')) {
            return ['status' => false, 'pesan' => 'Akses ditolak.'];
        }

        $idPenyewa = $this->currentUserId();
        $sewa = $this->sewa->getById($idKontrakSewa);
        if (!$sewa || (int) $sewa['id_user_penyewa'] !== $idPenyewa) {
            return ['status' => false, 'pesan' => 'Data kontrak tidak ditemukan.'];
        }
        if ($sewa['status_kontrak'] !== 'aktif') {
            return ['status' => false, 'pesan' => 'Kontrak sewa tidak aktif.'];
        }
        if ($this->adaPengajuanPending($idPenyewa, $idKontrakSewa)) {
            return ['status' => false, 'pesan' => 'Masih ada pengajuan pengakhiran yang menunggu keputusan.'];
        }

        $tanggalKeluar = trim((string) ($data['tanggal_rencana_keluar'] ?? ''));
        $alasan = trim((string) ($data['alasan'] ?? ''));
        if (!$this->tanggalValid($tanggalKeluar)
            || $tanggalKeluar < date('Y-m-d')
            || $tanggalKeluar > $sewa['tanggal_berakhir']
        ) {
            return ['status' => false, 'pesan' => 'Tanggal keluar harus berada antara hari ini dan akhir kontrak.'];
        }
        if ($alasan === '' || strlen($alasan) > 5000) {
            return ['status' => false, 'pesan' => 'Alasan wajib diisi dan maksimal 5.000 karakter.'];
        }

        $idPengakhiran = $this->pengakhiran->ajukanPengakhiran(
            $idKontrakSewa,
            $idPenyewa,
            $tanggalKeluar,
            $alasan
        );
        if ($idPengakhiran === false) {
            return [
                'status' => false,
                'pesan' => 'Pengajuan gagal. Pilih awal periode tagihan yang akan datang atau akhir kontrak.',
            ];
        }

        return [
            'status' => true,
            'pesan' => 'Pengajuan pengakhiran sewa berhasil dikirim.',
            'id_pengakhiran' => $idPengakhiran,
        ];
    }

    // Pemilik menyetujui setelah model memeriksa tagihan dan data terkait.
    public function setujui(int $idPengakhiran, string $catatan = ''): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return ['status' => false, 'pesan' => 'Akses ditolak.'];
        }

        $data = $this->ambilPengajuanPemilik($idPengakhiran);
        if (!$data) {
            return ['status' => false, 'pesan' => 'Data pengajuan tidak ditemukan atau sudah diproses.'];
        }
        if (strlen(trim($catatan)) > 5000) {
            return ['status' => false, 'pesan' => 'Catatan maksimal 5.000 karakter.'];
        }
        if (!$this->pengakhiran->sudahLunasKewajiban(
            (int) $data['id_kontrak_sewa'],
            (string) $data['tanggal_rencana_keluar']
        )) {
            return ['status' => false, 'pesan' => 'Tagihan sampai tanggal keluar harus lunas sebelum pengakhiran disetujui.'];
        }

        return $this->pengakhiran->setujuiPengakhiran(
            $idPengakhiran,
            $this->currentUserId(),
            trim($catatan)
        );
    }

    // Pemilik menolak pengajuan dengan menyertakan alasan.
    public function tolak(int $idPengakhiran, string $catatan): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return ['status' => false, 'pesan' => 'Akses ditolak.'];
        }

        $data = $this->ambilPengajuanPemilik($idPengakhiran);
        if (!$data) {
            return ['status' => false, 'pesan' => 'Data pengajuan tidak ditemukan atau sudah diproses.'];
        }

        $catatan = trim($catatan);
        if ($catatan === '' || strlen($catatan) > 5000) {
            return ['status' => false, 'pesan' => 'Alasan penolakan wajib diisi dan maksimal 5.000 karakter.'];
        }

        return $this->pengakhiran->tolakPengakhiran(
            $idPengakhiran,
            $this->currentUserId(),
            $catatan
        );
    }

    // Validasi akses pemilik dan status pending sebelum mengambil keputusan.
    private function ambilPengajuanPemilik(int $idPengakhiran): array|false
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return false;
        }

        $data = $this->pengakhiran->getDetailById($idPengakhiran);
        if (!$data || !$this->milikPemilikLogin($data)
            || $data['status_pengakhiran'] !== 'pending'
        ) {
            return false;
        }

        return $data;
    }

    private function tanggalValid(string $tanggal): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);

        return $date !== false && $date->format('Y-m-d') === $tanggal;
    }

    private function adaPengajuanPending(int $idPenyewa, int $idKontrakSewa): bool
    {
        $kontrak = $this->sewa->getById($idKontrakSewa);

        return $kontrak
            && (int) $kontrak['id_user_penyewa'] === $idPenyewa
            && $this->pengakhiran->hasPendingRequest($idKontrakSewa);
    }

    private function milikPemilikLogin(array $data): bool
    {
        $unit = $this->kontrakan->getById((int) $data['id_kontrakan']);

        return $unit && (int) $unit['id_user_pemilik'] === $this->currentUserId();
    }
}
