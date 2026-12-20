<?php

require_once __DIR__ . '/Base_model.php';

/** [PBO][PEMWEB] Model daftar tagihan menunggak dan jejak tindakan pemilik/penyewa. */
class RiwayatTunggakan extends Base_model
{
    protected string $table = 'riwayat_tunggakan';
    protected string $primary_key = 'id_tunggakan';

    // Daftar tagihan yang menunggak pada unit milik pemilik.
    public function getDaftarTunggakanPemilik(int $idPemilik): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, s.id_user_penyewa, k.nama_unit, u.nama AS nama_penyewa
             FROM tagihan t
             JOIN sewa s ON s.id_kontrak_sewa = t.id_kontrak_sewa
             JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
             LEFT JOIN users u ON u.id_user = s.id_user_penyewa
             WHERE k.id_user_pemilik = :owner_id
               AND t.status_tagihan = 'menunggak'
             ORDER BY t.tanggal_jatuh_tempo ASC, t.id_tagihan ASC"
        );
        $stmt->execute(['owner_id' => $idPemilik]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Daftar tagihan menunggak milik penyewa.
    public function getTunggakanByPenyewa(int $idPenyewa): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, s.id_kontrak_sewa, k.nama_unit
             FROM tagihan t
             JOIN sewa s ON s.id_kontrak_sewa = t.id_kontrak_sewa
             JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
             WHERE s.id_user_penyewa = :tenant_id
               AND t.status_tagihan = 'menunggak'
             ORDER BY t.tanggal_jatuh_tempo ASC, t.id_tagihan ASC"
        );
        $stmt->execute(['tenant_id' => $idPenyewa]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Riwayat tindakan valid mengikuti kolom pada tabel riwayat_tunggakan.
    public function getByTagihan(int $idTagihan): array
    {
        $stmt = $this->db->prepare(
            "SELECT id_tunggakan, id_user_pemilik, id_tagihan,
                    tanggal_tindakan, jenis_tindakan, catatan
             FROM {$this->table}
             WHERE id_tagihan = :bill_id
             ORDER BY tanggal_tindakan DESC, id_tunggakan DESC"
        );
        $stmt->execute(['bill_id' => $idTagihan]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Riwayat seluruh tindakan pada unit milik pemilik.
    public function getByPemilik(int $idPemilik): array
    {
        $stmt = $this->db->prepare(
            "SELECT r.id_tunggakan, r.id_user_pemilik, r.id_tagihan,
                    r.tanggal_tindakan, r.jenis_tindakan, r.catatan,
                    t.status_tagihan, t.tanggal_jatuh_tempo,
                    k.nama_unit, u.nama AS nama_penyewa
             FROM {$this->table} r
             JOIN tagihan t ON t.id_tagihan = r.id_tagihan
             JOIN sewa s ON s.id_kontrak_sewa = t.id_kontrak_sewa
             JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
             LEFT JOIN users u ON u.id_user = s.id_user_penyewa
             WHERE r.id_user_pemilik = :owner_id
             ORDER BY r.tanggal_tindakan DESC, r.id_tunggakan DESC"
        );
        $stmt->execute(['owner_id' => $idPemilik]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Riwayat tindakan tagihan yang terkait dengan penyewa.
    public function getByPenyewa(int $idPenyewa): array
    {
        $stmt = $this->db->prepare(
            "SELECT r.id_tunggakan, r.id_user_pemilik, r.id_tagihan,
                    r.tanggal_tindakan, r.jenis_tindakan, r.catatan,
                    t.status_tagihan, t.tanggal_jatuh_tempo, k.nama_unit
             FROM {$this->table} r
             JOIN tagihan t ON t.id_tagihan = r.id_tagihan
             JOIN sewa s ON s.id_kontrak_sewa = t.id_kontrak_sewa
             JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
             WHERE s.id_user_penyewa = :tenant_id
             ORDER BY r.tanggal_tindakan DESC, r.id_tunggakan DESC"
        );
        $stmt->execute(['tenant_id' => $idPenyewa]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
