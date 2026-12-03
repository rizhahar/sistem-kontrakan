<?php

require_once __DIR__ . '/Base_model.php';

class Tagihan extends Base_model
{
    protected string $table      = 'tagihan';
    protected string $primary_key = 'id_tagihan';

    // Daftar semua tagihan untuk Pemilik lengkap dengan sisa tagihan
    public function getAllForPemilik(): array
    {
        $sql = $sql = "SELECT 
                    t.*,
                    s.id_user_penyewa,
                    u.nama AS nama_penyewa,
                    k.nama_unit
                FROM {$this->table} t
                INNER JOIN sewa s ON t.id_kontrak_sewa = s.id_kontrak_sewa
                INNER JOIN users u ON s.id_user_penyewa = u.id_user
                INNER JOIN kontrakan k ON s.id_kontrakan = k.id_kontrakan
                ORDER BY t.id_tagihan DESC";

        $stmt = $this->db->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['sisa_tagihan'] = max(0, (float) $row['total_tagihan'] - (float) $row['jumlah_terbayar']);
        }
        return $rows;
    }

    // Daftar tagihan milik Penyewa lengkap dengan sisa tagihan & status transaksi terakhir
    public function getByPenyewa(int $idPenyewa): array
    {
        $sql = "SELECT 
                    t.*,
                    k.nama_unit,
                    (
                        SELECT tr.status_transaksi
                        FROM alokasi_pembayaran ap
                        INNER JOIN transaksi tr ON ap.id_transaksi = tr.id_transaksi
                        WHERE ap.id_tagihan = t.id_tagihan
                        ORDER BY tr.id_transaksi DESC LIMIT 1
                    ) AS status_transaksi_terakhir
                FROM {$this->table} t
                INNER JOIN sewa s ON t.id_kontrak_sewa = s.id_kontrak_sewa
                INNER JOIN kontrakan k ON s.id_kontrakan = k.id_kontrakan
                WHERE s.id_user_penyewa = :id_penyewa
                ORDER BY t.id_tagihan DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_penyewa' => $idPenyewa]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['sisa_tagihan'] = max(0, (float) $row['total_tagihan'] - (float) $row['jumlah_terbayar']);
        }
        return $rows;
    }

    // Detail 1 tagihan beserta riwayat cicilan / pembayarannya
    public function getDetailTagihan(int $idTagihan): array|false
    {
        $sql = "SELECT 
                    t.*,
                    s.id_user_penyewa,
                    u.nama AS nama_penyewa,
                    k.nama_unit
                FROM {$this->table} t
                INNER JOIN sewa s ON t.id_kontrak_sewa = s.id_kontrak_sewa
                INNER JOIN users u ON s.id_user_penyewa = u.id_user
                INNER JOIN kontrakan k ON s.id_kontrakan = k.id_kontrakan
                WHERE t.id_tagihan = :id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idTagihan]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($data) {
            $data['sisa_tagihan'] = max(0, (float) $data['total_tagihan'] - (float) $data['jumlah_terbayar']);
        }
        return $data;
    }

    public function buatTagihan(array $data): int|false
    {
        return $this->insert([
            'id_kontrak_sewa'     => $data['id_kontrak_sewa'],
            'periode_mulai'       => $data['periode_mulai'],
            'periode_akhir'       => $data['periode_akhir'],
            'tanggal_jatuh_tempo' => $data['tanggal_jatuh_tempo'],
            'total_tagihan'       => $data['total_tagihan'],
            'status_tagihan'      => $data['status_tagihan'] ?? 'belum_bayar',
        ]);
    }

    // Menyetujui keringanan / perpanjangan tanggal jatuh tempo & penyesuaian nominal tagihan
    public function setujuiKeringananTagihan(int $idTagihan, string $jatuhTempoBaru, ?float $totalTagihanBaru = null): bool
    {
        $updateData = [
            'tanggal_jatuh_tempo' => $jatuhTempoBaru,
            'status_tagihan'      => 'belum bayar',
        ];

        if ($totalTagihanBaru !== null) {
            $updateData['total_tagihan'] = $totalTagihanBaru;
        }

        return $this->update($idTagihan, $updateData);
    }
}