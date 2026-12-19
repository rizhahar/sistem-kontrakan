
<?php

require_once __DIR__ . '/Base_model.php';

/** [PBO][PEMWEB] Model akses alokasi pembayaran dan agregat transaksi yang sudah diverifikasi. */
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


    // Mengambil alokasi berdasarkan transaksi beserta total tagihannya.
    public function getByTransaksi(int $id): array
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, t.total_tagihan
             FROM alokasi_pembayaran a
             JOIN tagihan t ON t.id_tagihan = a.id_tagihan
             WHERE a.id_transaksi = :id'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Menghitung hanya pembayaran yang sudah diverifikasi pemilik.
    // [PEMWEB] Hanya alokasi dari transaksi terverifikasi mengurangi sisa tagihan.
    public function getTotalTerbayarTagihan(int $id): float
    {
        $stmt = $this->db->prepare(
            "SELECT IFNULL(SUM(a.nominal_alokasi), 0)
             FROM alokasi_pembayaran a
             JOIN transaksi t ON t.id_transaksi = a.id_transaksi
             WHERE a.id_tagihan = :id AND t.status_transaksi = 'terverifikasi'"
        );
        $stmt->execute(['id' => $id]);

        return (float) $stmt->fetchColumn();
    }

    // Bernilai true jika tagihan sudah memiliki pengajuan yang belum diputuskan pemilik.
    public function adaTransaksiPendingUntukTagihan(int $id): bool
    {
        $stmt = $this->db->prepare(
            "SELECT EXISTS (
                SELECT 1 FROM alokasi_pembayaran a
                JOIN transaksi t ON t.id_transaksi = a.id_transaksi
                WHERE a.id_tagihan = :id AND t.status_transaksi = 'menunggu_verifikasi'
             )"
        );
        $stmt->execute(['id' => $id]);

        return (bool) $stmt->fetchColumn();
    }

    // Menghitung seluruh alokasi, termasuk yang belum diverifikasi.
    public function getTotalAlokasi(int $id): float
    {
        $stmt = $this->db->prepare(
            'SELECT IFNULL(SUM(nominal_alokasi), 0) FROM alokasi_pembayaran WHERE id_tagihan = :id'
        );
        $stmt->execute(['id' => $id]);

        return (float) $stmt->fetchColumn();
    }


    // Menghapus alokasi pembayaran
    public function deleteAlokasi(int $id): bool
    {
        return $this->delete($id);
    }
}
