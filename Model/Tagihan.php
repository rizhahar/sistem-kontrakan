
<?php

require_once __DIR__ . '/Base_model.php';

class Tagihan extends Base_model
{
    protected string $table = 'tagihan';
    protected string $primary_key = 'id_tagihan';


    // Membuat tagihan baru
    public function createTagihan(array $data): bool
    {
        return $this->insert($data);
    }


    // Mengambil tagihan berdasarkan kontrak
    public function getByKontrak(int $id): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_kontrak_sewa = :id
                ORDER BY periode_mulai DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Mengambil tagihan berdasarkan status
    public function getByStatus(string $status): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE status_tagihan = :status";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['status' => $status]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Mengambil tagihan berdasarkan tanggal jatuh tempo
    public function getByJatuhTempo(string $tanggal): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE tanggal_jatuh_tempo = :tanggal";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['tanggal' => $tanggal]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Menghitung total seluruh tagihan
    public function getTotalTagihan(int $id): float
    {
        $sql = "SELECT SUM(total_tagihan)
                FROM {$this->table}
                WHERE id_kontrak_sewa = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return (float) $stmt->fetchColumn();
    }


    // Mengubah status tagihan
    public function updateStatus(
        int $id,
        string $status
    ): bool {

        $sql = "UPDATE {$this->table}
                SET status_tagihan = :status
                WHERE {$this->primary_key} = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'status' => $status,
            'id' => $id
        ]);
    }


// Mengambil semua tagihan milik penyewa dari unit pemilik
public function getByPemilik(int $idPemilik): array
{
    $sql = "SELECT 
                t.*,
                s.id_user_penyewa,
                s.id_kontrakan
            FROM {$this->table} t
            JOIN sewa s
                ON t.id_kontrak_sewa = s.id_kontrak_sewa
            JOIN kontrakan k
                ON s.id_kontrakan = k.id_kontrakan
            WHERE k.id_user_pemilik = :id
            ORDER BY t.tanggal_jatuh_tempo DESC";

    $stmt = $this->db->prepare($sql);
    $stmt->execute(['id' => $idPemilik]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Mengambil semua tagihan milik penyewa
public function getByPenyewa(int $idPenyewa): array
{
    $sql = "SELECT 
                t.*,
                s.id_kontrak_sewa,
                s.id_kontrakan
            FROM {$this->table} t
            JOIN sewa s
                ON t.id_kontrak_sewa = s.id_kontrak_sewa
            WHERE s.id_user_penyewa = :id
            ORDER BY t.tanggal_jatuh_tempo DESC";

    $stmt = $this->db->prepare($sql);
    $stmt->execute(['id' => $idPenyewa]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


// Mengambil ringkasan tagihan penyewa
public function getRingkasanByPenyewa(int $idPenyewa): array
{
    $sql = "SELECT
                u.nama AS nama_penyewa,
                k.nama_unit AS nama_kontrakan,

                SUM(t.total_tagihan) AS total_tagihan,

                SUM(
                    COALESCE(a.total_dibayar, 0)
                ) AS total_dibayar,

                SUM(
                    t.total_tagihan - COALESCE(a.total_dibayar, 0)
                ) AS sisa_tagihan

            FROM tagihan t
            JOIN sewa s
                ON t.id_kontrak_sewa = s.id_kontrak_sewa
            JOIN users u
                ON s.id_user_penyewa = u.id_user
            JOIN kontrakan k
                ON s.id_kontrakan = k.id_kontrakan
            LEFT JOIN (
                SELECT
                    id_tagihan,
                    SUM(nominal_alokasi) AS total_dibayar
                FROM alokasi_pembayaran
                GROUP BY id_tagihan
            ) a
                ON t.id_tagihan = a.id_tagihan
            WHERE s.id_user_penyewa = :id
            GROUP BY
                u.id_user,
                u.nama,
                k.id_kontrakan,
                k.nama_unit";

    $stmt = $this->db->prepare($sql);
    $stmt->execute(['id' => $idPenyewa]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


    // Menghapus tagihan
    public function deleteTagihan(int $id): bool
    {
        return $this->delete($id);
    }
}
