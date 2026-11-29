
<?php

require_once __DIR__ . '/Base_model.php';

class Sewa extends Base_model
{
    protected string $table = 'sewa';
    protected string $primary_key = 'id_kontrak_sewa';

    // Menambahkan data sewa
    public function createSewa(array $data): bool
    {
        return $this->insert($data);
    }

    // Mengambil semua data sewa berdasarkan penyewa
    public function getByPenyewa(int $idPenyewa): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_user_penyewa = :id
                ORDER BY id_kontrak_sewa DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idPenyewa]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil data sewa berdasarkan kontrakan
    public function getByKontrakan(int $idKontrakan): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_kontrakan = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idKontrakan]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil data sewa berdasarkan pengajuan
    public function getByPengajuan(int $idPengajuan): array|false
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_pengajuan = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idPengajuan]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Mengambil data sewa berdasarkan status
    public function getByStatus(string $status): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE status_kontrak = :status";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['status' => $status]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil kontrak yang masih aktif
    public function getKontrakAktif(int $idPenyewa): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_user_penyewa = :id
                AND status_kontrak = 'aktif'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idPenyewa]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengubah status kontrak
    public function updateStatus(int $id, string $status): bool
    {
        $sql = "UPDATE {$this->table}
                SET status_kontrak = :status
                WHERE {$this->primary_key} = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'status' => $status,
            'id' => $id
        ]);
    }

    // Menghapus data sewa
    public function deleteSewa(int $id): bool
    {
        return $this->delete($id);
    }
}