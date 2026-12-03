<?php

require_once __DIR__ . '/Base_model.php';

class Tunggakan extends Base_model
{
    protected string $table      = 'riwayat_tunggakan';
    protected string $primary_key = 'id_tunggakan';

    // Daftar semua tagihan menunggak & riwayat tindakannya untuk Pemilik
    public function getDaftarTunggakanPemilik(): array
    {
        $sql = "SELECT 
                    t.id_tagihan,
                    t.periode_mulai,
                    t.periode_akhir,
                    t.tanggal_jatuh_tempo,
                    t.total_tagihan,
                    t.status_tagihan,
                    u.id_user AS id_user_penyewa,
                    u.nama AS nama_penyewa,
                    u.no_hp AS no_hp_penyewa,
                    k.nama_unit
                FROM tagihan t
                INNER JOIN sewa s ON t.id_kontrak_sewa = s.id_kontrak_sewa
                INNER JOIN users u ON s.id_user_penyewa = u.id_user
                INNER JOIN kontrakan k ON s.id_kontrakan = k.id_kontrakan
                WHERE t.status_tagihan = 'menunggak' 
                    OR (t.status_tagihan = 'belum_bayar' AND t.tanggal_jatuh_tempo < CURDATE())
                ORDER BY t.tanggal_jatuh_tempo ASC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Daftar tunggakan milik Penyewa
    public function getTunggakanByPenyewa(int $idPenyewa): array
    {
        $sql = "SELECT 
                    t.id_tagihan,
                    t.periode_mulai,
                    t.periode_akhir,
                    t.tanggal_jatuh_tempo,
                    t.total_tagihan,
                    t.status_tagihan,
                    k.nama_unit,
                    DATEDIFF(CURDATE(), t.tanggal_jatuh_tempo) AS hari_terlambat
                FROM tagihan t
                INNER JOIN sewa s ON t.id_kontrak_sewa = s.id_kontrak_sewa
                INNER JOIN kontrakan k ON s.id_kontrakan = k.id_kontrakan
                WHERE s.id_user_penyewa = :id_penyewa
                AND (t.status_tagihan = 'menunggak' 
                    OR (t.status_tagihan IN ('belum_bayar', 'cicilan') AND t.tanggal_jatuh_tempo < CURDATE()))
                ORDER BY t.tanggal_jatuh_tempo ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_penyewa' => $idPenyewa]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Riwayat tindakan / pengajuan keringanan pada 1 tagihan
    public function getRiwayatByTagihan(int $idTagihan): array
    {
        $sql = "SELECT * FROM {$this->table} 
                WHERE id_tagihan = :id_tagihan 
                ORDER BY id_tunggakan DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_tagihan' => $idTagihan]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mencatat tindakan tunggakan (peringatan, denda_keterlambatan, pengajuan_keringanan, keringanan_disetujui, keringanan_ditolak)
    public function catatTindakan(int $idUserPemilik, int $idTagihan, string $jenisTindakan, string $catatan, ?float $nominalDenda = null): bool
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "INSERT INTO {$this->table} (id_user_pemilik, id_tagihan, tanggal_tindakan, jenis_tindakan, catatan)
                VALUES (:id_pemilik, :id_tagihan, CURDATE(), :jenis, :catatan)"
            );
            $stmt->execute([
                'id_pemilik' => $idUserPemilik,
                'id_tagihan' => $idTagihan,
                'jenis'      => $jenisTindakan,
                'catatan'    => $catatan,
            ]);

            // Jika tindakan berupa denda keterlambatan, tambahkan nominal denda ke total_tagihan & tandai 'menunggak'
            if ($jenisTindakan === 'denda_keterlambatan' && $nominalDenda !== null && $nominalDenda > 0) {
                $stmtTagihan = $this->db->prepare(
                    "UPDATE tagihan 
                    SET total_tagihan = total_tagihan + :denda,
                        status_tagihan = 'menunggak'
                    WHERE id_tagihan = :id_tagihan"
                );
                $stmtTagihan->execute([
                    'denda'      => $nominalDenda,
                    'id_tagihan' => $idTagihan,
                ]);
            }

            $this->db->commit();
            return true;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }
}