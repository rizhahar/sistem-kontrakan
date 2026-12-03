<?php

require_once __DIR__ . '/Base_model.php';

class AlokasiPembayaran extends Base_model
{
    protected string $table      = 'alokasi_pembayaran';
    protected string $primary_key = 'id_alokasi';

    // Menyimpan catatan alokasi pembayaran baru (penghubung transaksi ke tagihan)
    public function buatAlokasi(int $idTagihan, int $idTransaksi, float $nominalAlokasi): int|false
    {
        return $this->insert([
            'id_tagihan'      => $idTagihan,
            'id_transaksi'    => $idTransaksi,
            'nominal_alokasi' => $nominalAlokasi,
        ]);
    }

    // Mengambil riwayat alokasi & status transaksi untuk 1 tagihan tertentu
    public function getByTagihan(int $idTagihan): array
    {
        $sql = "SELECT 
                    ap.id_alokasi,
                    ap.id_tagihan,
                    ap.id_transaksi,
                    ap.nominal_alokasi,
                    tr.tanggal_bayar,
                    tr.nominal AS nominal_transaksi,
                    tr.metode_pembayaran,
                    tr.bukti_pembayaran,
                    tr.status_transaksi
                FROM {$this->table} ap
                INNER JOIN transaksi tr ON ap.id_transaksi = tr.id_transaksi
                WHERE ap.id_tagihan = :id_tagihan
                ORDER BY ap.id_alokasi DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_tagihan' => $idTagihan]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil detail tagihan yang terhubung pada 1 transaksi tertentu
    public function getByTransaksi(int $idTransaksi): array
    {
        $sql = "SELECT 
                    ap.id_alokasi,
                    ap.id_tagihan,
                    ap.id_transaksi,
                    ap.nominal_alokasi,
                    t.id_kontrak_sewa,
                    t.periode_mulai,
                    t.periode_akhir,
                    t.total_tagihan,
                    t.status_tagihan,
                    k.nama_unit
                FROM {$this->table} ap
                INNER JOIN tagihan t ON ap.id_tagihan = t.id_tagihan
                INNER JOIN sewa s ON t.id_kontrak_sewa = s.id_kontrak_sewa
                INNER JOIN kontrakan k ON s.id_kontrakan = k.id_kontrakan
                WHERE ap.id_transaksi = :id_transaksi
                ORDER BY ap.id_alokasi ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_transaksi' => $idTransaksi]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengecek apakah 1 tagihan sudah memiliki transaksi berstatus 'pending' (mencegah bayar ganda)
    public function adaTransaksiPendingUntukTagihan(int $idTagihan): bool
    {
        $sql = "SELECT COUNT(*) 
                FROM {$this->table} ap
                INNER JOIN transaksi tr ON ap.id_transaksi = tr.id_transaksi
                WHERE ap.id_tagihan = :id_tagihan 
                AND tr.status_transaksi = 'pending'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_tagihan' => $idTagihan]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // Menghitung total nominal yang sudah diterima ('terima') pada 1 tagihan
    public function getTotalTerbayarTagihan(int $idTagihan): float
    {
        $sql = "SELECT COALESCE(SUM(ap.nominal_alokasi), 0)
                FROM {$this->table} ap
                INNER JOIN transaksi tr ON ap.id_transaksi = tr.id_transaksi
                WHERE ap.id_tagihan = :id_tagihan 
                AND tr.status_transaksi = 'terima'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_tagihan' => $idTagihan]);
        return (float) $stmt->fetchColumn();
    }
}