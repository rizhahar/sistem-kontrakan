<?php

require_once __DIR__ . '/Base_model.php';

class PengakhiranSewa extends Base_model
{
    protected string $table      = 'pengakhiran_sewa';
    protected string $primary_key = 'id_pengakhiran';

    //daftar pengajuan pengakhiran sewa milik pemilik
    public function getAllForPemilik(): array
    {
        $sql = "SELECT 
                    ps.*,
                    s.id_kontrakan,
                    s.id_user_penyewa,
                    s.tanggal_mulai,
                    s.tanggal_berakhir,
                    u.nama AS nama_penyewa,
                    u.no_hp AS no_hp_penyewa,
                    k.nama_unit
                FROM {$this->table} ps
                INNER JOIN sewa s ON ps.id_kontrak_sewa = s.id_kontrak_sewa
                INNER JOIN users u ON s.id_user_penyewa = u.id_user
                INNER JOIN kontrakan k ON s.id_kontrakan = k.id_kontrakan
                ORDER BY ps.id_pengakhiran DESC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    //riwayat pengajuan pengakhiran milik penyewa
    public function getByPenyewa(int $idPenyewa): array
    {
        $sql = "SELECT 
                    ps.*,
                    k.nama_unit,
                    s.tanggal_mulai,
                    s.tanggal_berakhir
                FROM {$this->table} ps
                INNER JOIN sewa s ON ps.id_kontrak_sewa = s.id_kontrak_sewa
                INNER JOIN kontrakan k ON s.id_kontrakan = k.id_kontrakan
                WHERE s.id_user_penyewa = :id_penyewa
                ORDER BY ps.id_pengakhiran DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_penyewa' => $idPenyewa]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDetailById(int $idPengakhiran): array|false
    {
        $sql = "SELECT 
                    ps.*,
                    s.id_kontrakan,
                    s.id_user_penyewa,
                    s.status_kontrak,
                    u.nama AS nama_penyewa,
                    u.no_hp AS no_hp_penyewa,
                    k.nama_unit,
                    k.alamat AS alamat_unit
                FROM {$this->table} ps
                INNER JOIN sewa s ON ps.id_kontrak_sewa = s.id_kontrak_sewa
                INNER JOIN users u ON s.id_user_penyewa = u.id_user
                INNER JOIN kontrakan k ON s.id_kontrakan = k.id_kontrakan
                WHERE ps.id_pengakhiran = :id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idPengakhiran]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    //menghitung total sisa tunggakan yang belum dibayar
    public function hitungTotalKewajiban(int $idKontrakSewa): float
    {
        $sql = "SELECT 
                    COALESCE(SUM(t.total_tagihan), 0) - COALESCE((
                        SELECT SUM(ap.nominal_alokasi)
                        FROM alokasi_pembayaran ap
                        INNER JOIN tagihan t2 ON ap.id_tagihan = t2.id_tagihan
                        INNER JOIN transaksi tr ON ap.id_transaksi = tr.id_transaksi
                        WHERE t2.id_kontrak_sewa = :id_kontrak_sub
                        AND tr.status_transaksi = 'terima'
                    ), 0) AS sisa_kewajiban
                FROM tagihan t
                WHERE t.id_kontrak_sewa = :id_kontrak";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id_kontrak_sub' => $idKontrakSewa,
            'id_kontrak'     => $idKontrakSewa,
        ]);

        $sisa = (float) $stmt->fetchColumn();
        return max(0.0, $sisa);
    }

    //pengajuan pengakhiran sewa untuk penyewa
    public function ajukanPengakhiran(int $idKontrakSewa, string $tanggalRencanaKeluar, string $alasan): int|false
    {
        $totalKewajiban = $this->hitungTotalKewajiban($idKontrakSewa);

        return $this->insert([
            'id_kontrak_sewa'       => $idKontrakSewa,
            'tanggal_pengajuan'     => date('Y-m-d'),
            'tanggal_rencana_keluar'=> $tanggalRencanaKeluar,
            'alasan'                => $alasan,
            'total_kewajiban'       => $totalKewajiban,
            'status_pengakhiran'    => 'pending',
            'catatan_pemilik'       => null,
        ]);
    }

    //verifikasi apakah ada tunggakan atau tidak
    public function sudahLunasKewajiban(int $idKontrakSewa): bool
    {
        return $this->hitungTotalKewajiban($idKontrakSewa) <= 0.0;
    }

    //menolak pengajuan pengakhiran sewa dengan catatan pemilik
    public function tolakPengakhiran(int $idPengakhiran, string $catatanPemilik): bool
    {
        return $this->update($idPengakhiran, [
            'status_pengakhiran' => 'tolak',
            'catatan_pemilik'    => $catatanPemilik,
        ]);
    }


    //menyetujui pengakhiran sewa
    public function setujuiPengakhiran(array $dataPengakhiran, string $catatanPemilik): bool
    {
        try {
            $this->db->beginTransaction();

            $idPengakhiran = (int) $dataPengakhiran['id_pengakhiran'];
            $idKontrakSewa = (int) $dataPengakhiran['id_kontrak_sewa'];
            $idKontrakan   = (int) $dataPengakhiran['id_kontrakan'];
            $tglKeluar     = $dataPengakhiran['tanggal_rencana_keluar'];

            // 1. Update status pengakhiran & catatan serah terima / kondisi unit
            $stmt1 = $this->db->prepare(
                "UPDATE {$this->table} 
                SET status_pengakhiran = 'terima',
                    total_kewajiban = 0,
                    catatan_pemilik = :catatan
                WHERE id_pengakhiran = :id"
            );
            $stmt1->execute([
                'catatan' => $catatanPemilik,
                'id'      => $idPengakhiran,
            ]);

            // 2. Tutup kontrak sewa menjadi 'selesai'
            $stmt2 = $this->db->prepare(
                "UPDATE sewa 
                SET status_kontrak = 'selesai', tanggal_berakhir = :tgl_keluar 
                WHERE id_kontrak_sewa = :id_kontrak"
            );
            $stmt2->execute([
                'tgl_keluar' => $tglKeluar,
                'id_kontrak' => $idKontrakSewa,
            ]);

            // 3. Kembalikan status unit kontrakan menjadi 'tersedia'
            $stmt3 = $this->db->prepare(
                "UPDATE kontrakan SET status_unit = 'tersedia' WHERE id_kontrakan = :id_unit"
            );
            $stmt3->execute(['id_unit' => $idKontrakan]);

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