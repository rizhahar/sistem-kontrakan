<?php

require_once __DIR__ . '/../Model/Kontrakan.php';
require_once __DIR__ . '/../Model/AuthTrait.php';

/** [PBO][PEMWEB] Controller mengatur akses unit melalui model Kontrakan dan session role. */
class Kontrakancontroller
{
    use AuthTrait;

    private Kontrakan $kontrakan;

    // [PBO] Inject PDO agar controller dan model memakai koneksi request yang sama.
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

    // [PEMWEB][DAA] Validasi parameter GET dengan whitelist sebelum diproses algoritma.
    public function normalizeFilter(array $query): array
    {
        $keyword = trim((string) ($query['keyword'] ?? ''));
        if (strlen($keyword) > 100) {
            $keyword = substr($keyword, 0, 100);
        }

        $status = (string) ($query['status'] ?? '');
        if (!in_array($status, ['tersedia', 'disewa', 'perbaikan'], true)) {
            $status = '';
        }

        $min = $this->normalizeHarga($query['harga_min'] ?? '');
        $max = $this->normalizeHarga($query['harga_max'] ?? '');
        if ($min !== null && $max !== null && $min > $max) {
            [$min, $max] = [$max, $min];
        }

        $urutan = (string) ($query['urutan'] ?? 'terbaru');
        if (!in_array($urutan, ['terbaru', 'nama_asc', 'nama_desc', 'harga_asc', 'harga_desc'], true)) {
            $urutan = 'terbaru';
        }

        return [
            'keyword' => $keyword,
            'status' => $status,
            'harga_min' => $min,
            'harga_max' => $max,
            'urutan' => $urutan,
        ];
    }

    // [PBO][PEMWEB][DAA] Controller meneruskan filter; role membatasi data yang boleh dicari.
    public function cari(array $filter): array
    {
        if (!$this->hasRole('pemilik') && !$this->hasRole('penyewa')) {
            return [];
        }

        if ($this->hasRole('pemilik')) {
            $filter['pemilik_id'] = $this->currentUserId();
        }

        return $this->kontrakan->cari($filter);
    }

    // [PEMWEB] Validasi harga di server agar input form tidak langsung dipercaya.
    private function normalizeHarga(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        $harga = filter_var($value, FILTER_VALIDATE_FLOAT);

        return $harga !== false && $harga >= 0 ? (float) $harga : null;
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
    public function validateUnitData(array $data): array|false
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
