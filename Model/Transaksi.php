
<?php

require_once __DIR__ . '/Base_model.php';

class Transaksi extends Base_model
{
    protected string $table = 'transaksi';
    protected string $primary_key = 'id_transaksi';


    // Menambahkan transaksi
    public function createTransaksi(array $data): bool
    {
        return $this->insert($data);
    }


    // Mengambil transaksi berdasarkan penyewa
    public function getByPenyewa(int $id): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_user_penyewa = :id
                ORDER BY tanggal_bayar DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Mengambil transaksi berdasarkan pemilik
    public function getByPemilik(int $id): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_user_pemilik = :id
                ORDER BY tanggal_bayar DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Mengambil transaksi berdasarkan status
    public function getByStatus(string $status): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE status_transaksi = :status";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['status' => $status]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Mengambil transaksi berdasarkan tanggal
    public function getByTanggal(string $tanggal): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE tanggal_bayar = :tanggal";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['tanggal' => $tanggal]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // ==========================================
    // UPDATE
    // ==========================================

    // Mengubah status transaksi
    public function updateStatus(
        int $id,
        string $status
    ): bool {

        $sql = "UPDATE {$this->table}
                SET status_transaksi = :status
                WHERE {$this->primary_key} = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'status' => $status,
            'id' => $id
        ]);
    }


    // Menghapus transaksi
    public function deleteTransaksi(int $id): bool
    {
        return $this->delete($id);
    }
}
