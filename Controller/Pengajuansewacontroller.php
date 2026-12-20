<?php

require_once __DIR__ . '/../Model/Pengajuan_sewa.php';
require_once __DIR__ . '/../Model/Kontrakan.php';
require_once __DIR__ . '/../Model/AuthTrait.php';

/** [PEMWEB] Mengatur pengajuan sewa dari penyewa sampai keputusan pemilik melalui model. */
class Pengajuansewacontroller
{
    use AuthTrait;

    private PengajuanSewa $pengajuan;
    private Kontrakan $kontrakan;

    public function __construct(?PDO $pdo = null)
    {
        $this->startSession();
        $this->pengajuan = new PengajuanSewa($pdo);
        $this->kontrakan = new Kontrakan($pdo);
    }

    public function indexPenyewa(): array
    {
        if (!$this->hasRole('penyewa')) {
            return [];
        }

        return $this->pengajuan->getByPenyewa($this->currentUserId());
    }

    public function indexPemilik(): array
    {
        if (!$this->hasRole('pemilik')) {
            return [];
        }

        return $this->pengajuan->getByPemilik($this->currentUserId());
    }

    // Data awal yang diperlukan form pengajuan penyewa.
    public function formData(): array
    {
        if (!$this->hasRole('penyewa')) {
            return ['has_active_contract' => false, 'available_units' => []];
        }

        return [
            'has_active_contract' => (bool) $this->pengajuan->getSewaAktifPenyewa($this->currentUserId()),
            'available_units' => $this->kontrakan->getByStatus('tersedia'),
        ];
    }

    // [PEMWEB] Validasi role, unit, tanggal, durasi, dan pengajuan aktif sebelum menyimpan permintaan.
    public function bPengajuan(array $data): array
    {
        if (!$this->hasRole('penyewa')) {
            return ['status' => false, 'pesan' => 'Akses ditolak.'];
        }

        $tenantId = $this->currentUserId();
        $unitId = filter_var($data['id_kontrakan'] ?? null, FILTER_VALIDATE_INT);
        $jenis = trim((string) ($data['jenis_pengajuan'] ?? ''));
        $tanggalMulai = trim((string) ($data['tanggal_mulai'] ?? ''));
        $durasi = filter_var($data['durasi'] ?? null, FILTER_VALIDATE_INT);

        if ($unitId === false || $unitId < 1) {
            return ['status' => false, 'pesan' => 'Pilih unit kontrakan yang valid.'];
        }
        if ($jenis !== 'sewa baru') {
            return ['status' => false, 'pesan' => 'Saat ini hanya pengajuan sewa baru yang tersedia.'];
        }
        if (!$this->validTanggalMulai($tanggalMulai)) {
            return ['status' => false, 'pesan' => 'Tanggal mulai harus hari ini atau setelahnya.'];
        }
        if ($durasi === false || $durasi < 1 || $durasi > 60) {
            return ['status' => false, 'pesan' => 'Durasi sewa harus antara 1 sampai 60 bulan.'];
        }
        if ($this->pengajuan->getSewaAktifPenyewa($tenantId)) {
            return ['status' => false, 'pesan' => 'Kamu masih memiliki kontrak aktif.'];
        }
        if ($this->pengajuan->pengajuanPending($tenantId)) {
            return ['status' => false, 'pesan' => 'Kamu masih memiliki pengajuan yang menunggu keputusan pemilik.'];
        }
        if (!$this->pengajuan->unitTersedia($unitId)) {
            return ['status' => false, 'pesan' => 'Unit tersebut sudah tidak tersedia. Silakan pilih unit lain.'];
        }

        $created = $this->pengajuan->createPengajuan([
            'id_user_penyewa' => $tenantId,
            'id_kontrakan' => $unitId,
            'jenis_pengajuan' => $jenis,
            'tanggal_mulai' => $tanggalMulai,
            'durasi' => $durasi,
            'status_pengajuan' => 'pending',
            'alasan_penolakan' => null,
            'tanggal_pengajuan' => date('Y-m-d'),
        ]);

        return $created
            ? ['status' => true, 'pesan' => 'Pengajuan berhasil dikirim. Silakan tunggu keputusan pemilik.']
            : ['status' => false, 'pesan' => 'Pengajuan belum berhasil disimpan. Silakan coba lagi.'];
    }

    // [PEMWEB] Model memproses persetujuan atomik beserta pembuatan kontrak dan jadwal tagihan.
    public function setujui(int $idPengajuan): array
    {
        if (!$this->hasRole('pemilik')) {
            return ['status' => false, 'pesan' => 'Akses ditolak.'];
        }

        $success = $this->pengajuan->setujuiSewaBaru($idPengajuan, $this->currentUserId());
        // Persetujuan membuat kontrak sekaligus jadwal tagihan untuk seluruh durasi sewa.
        return $success
            ? ['status' => true, 'pesan' => 'Pengajuan disetujui. Kontrak dan jadwal tagihan bulanan berhasil dibuat.']
            : ['status' => false, 'pesan' => 'Pengajuan tidak dapat disetujui. Periksa status unit dan pengajuan.'];
    }

    public function tolak(int $idPengajuan, string $alasan): array
    {
        if (!$this->hasRole('pemilik')) {
            return ['status' => false, 'pesan' => 'Akses ditolak.'];
        }

        $alasan = trim($alasan);
        if ($alasan === '' || strlen($alasan) > 500) {
            return ['status' => false, 'pesan' => 'Alasan penolakan wajib diisi (maksimal 500 karakter).'];
        }

        $success = $this->pengajuan->tolakPending(
            $idPengajuan,
            $this->currentUserId(),
            $alasan
        );
        return $success
            ? ['status' => true, 'pesan' => 'Pengajuan berhasil ditolak.']
            : ['status' => false, 'pesan' => 'Pengajuan tidak ditemukan atau sudah diproses.'];
    }

    public function batalkan(int $idPengajuan): array
    {
        if (!$this->hasRole('penyewa')) {
            return ['status' => false, 'pesan' => 'Akses ditolak.'];
        }

        $success = $this->pengajuan->batalkanPending($idPengajuan, $this->currentUserId());
        return $success
            ? ['status' => true, 'pesan' => 'Pengajuan pending berhasil dibatalkan.']
            : ['status' => false, 'pesan' => 'Pengajuan tidak ditemukan atau sudah diproses.'];
    }

    private function validTanggalMulai(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false
            && $date->format('Y-m-d') === $value
            && $value >= date('Y-m-d');
    }

}
