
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

    // Daftar kontrak untuk pemilik dibatasi ke unit miliknya.
    public function getAllForPemilik(int $idPemilik): array
    {
        $query = $this->db->prepare(
            'SELECT s.*, k.nama_unit, k.alamat AS alamat_unit,
                    u.nama AS nama_penyewa
             FROM sewa s
             JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
             LEFT JOIN users u ON u.id_user = s.id_user_penyewa
             WHERE k.id_user_pemilik = :owner_id
             ORDER BY s.id_kontrak_sewa DESC'
        );
        $query->execute(['owner_id' => $idPemilik]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Kontrak aktif penyewa beserta ringkasan unit.
    public function getKontrakAktifByPenyewa(int $idPenyewa): array
    {
        $query = $this->db->prepare(
            "SELECT s.*, k.nama_unit, k.alamat AS alamat_unit
             FROM sewa s
             JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
             WHERE s.id_user_penyewa = :tenant_id
               AND s.status_kontrak = 'aktif'
             ORDER BY s.id_kontrak_sewa DESC"
        );
        $query->execute(['tenant_id' => $idPenyewa]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Riwayat kontrak penyewa beserta informasi unit dan kontak pemilik.
    public function getAllPenyewa(int $idPenyewa): array
    {
        $query = $this->db->prepare(
            'SELECT s.*, k.nama_unit, k.alamat,
                    pemilik.nama AS nama_pemilik,
                    pemilik.no_hp AS hp_pemilik
             FROM sewa s
             JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
             LEFT JOIN users pemilik ON pemilik.id_user = k.id_user_pemilik
             WHERE s.id_user_penyewa = :tenant_id
             ORDER BY s.id_kontrak_sewa DESC'
        );
        $query->execute(['tenant_id' => $idPenyewa]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Detail kontrak hanya dipanggil setelah controller memeriksa hak akses.
    public function getDetailKontrakan(int $idKontrak): array|false
    {
        $query = $this->db->prepare(
            'SELECT s.*, k.nama_unit, k.alamat AS alamat_unit,
                    k.deskrip, k.fasilitas,
                    pemilik.nama AS nama_pemilik,
                    pemilik.no_hp AS no_hp_pemilik,
                    penyewa.nama AS nama_penyewa
             FROM sewa s
             JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
             LEFT JOIN users pemilik ON pemilik.id_user = k.id_user_pemilik
             LEFT JOIN users penyewa ON penyewa.id_user = s.id_user_penyewa
             WHERE s.id_kontrak_sewa = :contract_id
             LIMIT 1'
        );
        $query->execute(['contract_id' => $idKontrak]);

        return $query->fetch(PDO::FETCH_ASSOC);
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

    // Perpanjang kontrak hanya jika masih aktif dan unit milik pemilik tersebut.
    public function perpanjangKontrak(
        int $idKontrak,
        int $idPemilik,
        string $tanggalBerakhir,
        string $tanggalJatuhTempo
    ): bool {
        $query = $this->db->prepare(
            "UPDATE sewa s
             JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
             SET s.tanggal_berakhir = :end_date,
                 s.tanggal_jatuh_tempo = :due_date
             WHERE s.id_kontrak_sewa = :contract_id
               AND k.id_user_pemilik = :owner_id
               AND s.status_kontrak = 'aktif'"
        );
        $query->execute([
            'end_date' => $tanggalBerakhir,
            'due_date' => $tanggalJatuhTempo,
            'contract_id' => $idKontrak,
            'owner_id' => $idPemilik,
        ]);

        return $query->rowCount() === 1;
    }

    // Menghapus data sewa
    public function deleteSewa(int $id): bool
    {
        return $this->delete($id);
    }
}