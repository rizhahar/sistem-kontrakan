
<?php

require_once __DIR__ . '/Base_model.php';

class AlokasiPembayaran extends Base_model
{
    protected string $table = 'alokasi_pembayaran';
    protected string $primary_key = 'id_alokasi';


    // Menambahkan alokasi pembayaran
    public function createAlokasi(array $data): bool
    {
        return $this->insert($data);
    }


    // Mengambil alokasi berdasarkan tagihan
    public function getByTagihan(int $id): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_tagihan = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Mengambil alokasi berdasarkan transaksi
    public function getByTransaksi(int $id): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_transaksi = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Menghitung total alokasi berdasarkan tagihan
    public function getTotalAlokasi(int $id): float
    {
        $sql = "SELECT SUM(nominal_alokasi)
                FROM {$this->table}
                WHERE id_tagihan = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return (float) $stmt->fetchColumn();
    }


    // Menghapus alokasi pembayaran
    public function deleteAlokasi(int $id): bool
    {
        return $this->delete($id);
    }
}
