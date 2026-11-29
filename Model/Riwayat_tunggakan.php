
<?php

require_once __DIR__ . '/Base_model.php';

class RiwayatTunggakan extends Base_model
{
    protected string $table = 'riwayat_tunggakan';
    protected string $primary_key = 'id_tunggakan';

    // Menambahkan riwayat tunggakan
    public function createTunggakan(array $data): bool
    {
        return $this->insert($data);
    }

    // Mengambil riwayat berdasarkan kontrak
    public function getByKontrak(int $idKontrak): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_kontrak_sewa = :id
                ORDER BY id_tunggakan DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idKontrak]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil riwayat berdasarkan tagihan
    public function getByTagihan(int $idTagihan): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_tagihan = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idTagihan]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil riwayat berdasarkan status
    public function getByStatus(string $status): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE status_tunggakan = :status";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['status' => $status]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Menghapus riwayat tunggakan
    public function deleteTunggakan(int $id): bool
    {
        return $this->delete($id);
    }
}
