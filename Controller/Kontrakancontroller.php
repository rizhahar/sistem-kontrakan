<?php

require_once __DIR__ . '/../Model/Kontrakan.php';
require_once __DIR__ . '/../Model/AuthTrait.php';

class Kontrakancontroller
{
    use AuthTrait;

    private Kontrakan $kontrakan;

    // Siapkan session dan model unit untuk request saat ini.
    public function __construct(?PDO $pdo = null)
    {
        $this->startSession();
        $this->kontrakan = new Kontrakan($pdo);
    }

    // Ambil hanya unit milik pemilik yang sedang login.
    public function index(): array
    {
        if (!$this->hasRole('pemilik')) {
            return [];
        }

        return $this->kontrakan->getByPemilik($this->currentUserId());
    }

    // Buat unit baru dengan status awal tersedia.
    public function create(array $data): bool
    {
        if (!$this->hasRole('pemilik')) {
            return false;
        }

        $unit = $this->validateUnitData($data);
        if ($unit === false) {
            return false;
        }

        $unit['id_user_pemilik'] = $this->currentUserId();
        $unit['status_unit'] = 'tersedia';

        return $this->kontrakan->createKontrakan($unit);
    }

    // Ubah informasi unit hanya jika unit tersebut milik pemilik ini.
    public function update(int $id, array $data): bool
    {
        if (!$this->hasRole('pemilik') || $id < 1) {
            return false;
        }

        $unit = $this->validateUnitData($data);
        if ($unit === false) {
            return false;
        }

        return $this->kontrakan->updateKontrakan($id, $this->currentUserId(), $unit);
    }

    // Hapus hanya unit yang belum memiliki pengajuan atau riwayat kontrak.
    public function delete(int $id): array
    {
        if (!$this->hasRole('pemilik') || $id < 1) {
            return ['status' => false, 'pesan' => 'Akses ditolak.'];
        }

        if (!$this->kontrakan->deleteKontrakan($id, $this->currentUserId())) {
            return [
                'status' => false,
                'pesan' => 'Unit tidak ditemukan, sedang disewa, atau memiliki riwayat pengajuan/kontrak sehingga tidak dapat dihapus.',
            ];
        }

        return ['status' => true, 'pesan' => 'Unit berhasil dihapus.'];
    }

    // Status "disewa" hanya berubah saat pengajuan sewa disetujui.
    public function changeStatus(int $id, string $status): bool
    {
        if (!$this->hasRole('pemilik') || $id < 1
            || !in_array($status, ['tersedia', 'perbaikan'], true)
        ) {
            return false;
        }

        return $this->kontrakan->updateStatus($id, $this->currentUserId(), $status);
    }

    // Rapikan dan validasi data sebelum diteruskan ke model.
    private function validateUnitData(array $data): array|false
    {
        $nama = trim((string) ($data['nama_unit'] ?? ''));
        $alamat = trim((string) ($data['alamat'] ?? ''));
        $deskripsi = trim((string) ($data['deskrip'] ?? ''));
        $fasilitas = trim((string) ($data['fasilitas'] ?? ''));
        $harga = filter_var($data['harga_sewa'] ?? null, FILTER_VALIDATE_FLOAT);

        if ($nama === '' || strlen($nama) > 100
            || $alamat === '' || strlen($alamat) > 255
            || $deskripsi === '' || $harga === false || $harga <= 0
        ) {
            return false;
        }

        return [
            'nama_unit' => $nama,
            'alamat' => $alamat,
            'deskrip' => $deskripsi,
            'harga_sewa' => $harga,
            'fasilitas' => $fasilitas,
        ];
    }

}
