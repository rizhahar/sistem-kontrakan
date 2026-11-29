
<?php

require_once __DIR__ . '/Base_model.php';

class PengakhiranSewa extends Base_model
{
    protected string $table = 'pengakhiran_sewa';
    protected string $primary_key = 'id_pengakhiran';


    // Membuat pengajuan pengakhiran sewa
    public function createPengakhiran(array $data): bool
    {
        return $this->insert($data);
    }


    // Mengambil pengakhiran berdasarkan kontrak
    public function getByKontrak(int $id): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_kontrak_sewa = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function hasUnpaidBills(int $idKontrak): bool
    {
        $sql = "SELECT COUNT(*)
                FROM {$this->table} t
                LEFT JOIN alokasi_pembayaran a
                ON t.id_tagihan = a.id_tagihan
                WHERE t.id_kontrak_sewa = :id
                GROUP BY t.id_tagihan, t.total_tagihan
                HAVING t.total_tagihan > COALESCE(
                SUM(a.nominal_alokasi), 0
            )";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idKontrak]);

        return $stmt->fetch() !== false;
    }

    // Mengambil pengakhiran berdasarkan status
    public function getByStatus(string $status): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE status_pengakhiran = :status";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['status' => $status]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Mengambil pengakhiran berdasarkan tanggal
    public function getByTanggal(string $tanggal): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE tanggal_pengajuan = :tanggal";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['tanggal' => $tanggal]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Mengubah status pengakhiran
    public function updateStatus(int $id, string $status): bool 
    {
        $sql = "UPDATE {$this->table}
                SET status_pengakhiran = :status
                WHERE {$this->primary_key} = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'status' => $status,
            'id' => $id
        ]);
    }


    // Mengubah keputusan dan catatan pemilik
    public function updateKeputusan(int $id, string $status, string $catatan): bool 
    {
        $sql = "UPDATE {$this->table}
                SET status_pengakhiran = :status,
                    catatan_pemilik = :catatan
                WHERE {$this->primary_key} = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'status' => $status,
            'catatan' => $catatan,
            'id' => $id
        ]);
    }


    // Menghapus pengajuan pengakhiran
    public function deletePengakhiran(int $id): bool
    {
        return $this->delete($id);
    }
}
