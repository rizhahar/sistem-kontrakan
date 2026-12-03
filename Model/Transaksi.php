<?php

require_once __DIR__ . '/Base_model.php';

class Transaksi extends Base_model
{
    protected string $table      = 'transaksi';
    protected string $primary_key = 'id_transaksi';

    // Daftar semua transaksi pembayaran untuk Pemilik (beserta tagihan terkait)
    public function getAllForPemilik(): array
    {
        $sql = "SELECT 
                    tr.*,
                    u.nama AS nama_penyewa,
                    ap.id_tagihan,
                    ap.nominal_alokasi,
                    t.periode_mulai,
                    t.periode_akhir,
                    t.total_tagihan,
                    k.nama_unit
                FROM {$this->table} tr
                INNER JOIN users u ON tr.id_user_penyewa = u.id_user
                LEFT JOIN alokasi_pembayaran ap ON tr.id_transaksi = ap.id_transaksi
                LEFT JOIN tagihan t ON ap.id_tagihan = t.id_tagihan
                LEFT JOIN sewa s ON t.id_kontrak_sewa = s.id_kontrak_sewa
                LEFT JOIN kontrakan k ON s.id_kontrakan = k.id_kontrakan
                ORDER BY tr.id_transaksi DESC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Riwayat transaksi milik Penyewa
    public function getByPenyewa(int $idPenyewa): array
    {
        $sql = "SELECT 
                    tr.*,
                    ap.id_tagihan,
                    ap.nominal_alokasi,
                    t.periode_mulai,
                    t.periode_akhir,
                    t.status_tagihan,
                    k.nama_unit
                FROM {$this->table} tr
                LEFT JOIN alokasi_pembayaran ap ON tr.id_transaksi = ap.id_transaksi
                LEFT JOIN tagihan t ON ap.id_tagihan = t.id_tagihan
                LEFT JOIN sewa s ON t.id_kontrak_sewa = s.id_kontrak_sewa
                LEFT JOIN kontrakan k ON s.id_kontrakan = k.id_kontrakan
                WHERE tr.id_user_penyewa = :id_penyewa
                ORDER BY tr.id_transaksi DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_penyewa' => $idPenyewa]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Penyewa mengajukan pembayaran (transfer / tunai) + otomatis hubungkan ke alokasi_pembayaran
    public function buatPembayaranPenyewa(array $dataTransaksi, int $idTagihan): int|false
    {
        try {
            $this->db->beginTransaction();

            $stmtTr = $this->db->prepare(
                "INSERT INTO {$this->table} (
                    id_user_penyewa, id_user_pemilik, tanggal_bayar,
                    nominal, metode_pembayaran, bukti_pembayaran, status_transaksi
                ) VALUES (
                    :id_penyewa, :id_pemilik, :tanggal_bayar,
                    :nominal, :metode, :bukti, 'pending'
                )"
            );
            $stmtTr->execute([
                'id_penyewa'    => $dataTransaksi['id_user_penyewa'],
                'id_pemilik'    => $dataTransaksi['id_user_pemilik'],
                'tanggal_bayar' => $dataTransaksi['tanggal_bayar'],
                'nominal'       => $dataTransaksi['nominal'],
                'metode'        => $dataTransaksi['metode_pembayaran'],
                'bukti'         => $dataTransaksi['bukti_pembayaran'] ?? null,
            ]);

            $idTransaksi = (int) $this->db->lastInsertId();

            $stmtAlokasi = $this->db->prepare(
                "INSERT INTO alokasi_pembayaran (id_tagihan, id_transaksi, nominal_alokasi)
                VALUES (:id_tagihan, :id_transaksi, :nominal_alokasi)"
            );
            $stmtAlokasi->execute([
                'id_tagihan'      => $idTagihan,
                'id_transaksi'    => $idTransaksi,
                'nominal_alokasi' => $dataTransaksi['nominal'],
            ]);

            $this->db->commit();
            return $idTransaksi;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }

    // Pemilik mencatat pembayaran tunai langsung -> otomatis 'terima' & update status_tagihan
    public function catatPembayaranTunaiPemilik(array $dataTransaksi, int $idTagihan): bool
    {
        try {
            $this->db->beginTransaction();

            $stmtTr = $this->db->prepare(
                "INSERT INTO {$this->table} (
                    id_user_penyewa, id_user_pemilik, tanggal_bayar,
                    nominal, metode_pembayaran, bukti_pembayaran, status_transaksi
                ) VALUES (
                    :id_penyewa, :id_pemilik, :tanggal_bayar,
                    :nominal, 'tunai', :bukti, 'terima'
                )"
            );
            $stmtTr->execute([
                'id_penyewa'    => $dataTransaksi['id_user_penyewa'],
                'id_pemilik'    => $dataTransaksi['id_user_pemilik'],
                'tanggal_bayar' => $dataTransaksi['tanggal_bayar'],
                'nominal'       => $dataTransaksi['nominal'],
                'bukti'         => $dataTransaksi['bukti_pembayaran'] ?? 'tunai_langsung',
            ]);

            $idTransaksi = (int) $this->db->lastInsertId();

            $stmtAlokasi = $this->db->prepare(
                "INSERT INTO alokasi_pembayaran (id_tagihan, id_transaksi, nominal_alokasi)
                VALUES (:id_tagihan, :id_transaksi, :nominal_alokasi)"
            );
            $stmtAlokasi->execute([
                'id_tagihan'      => $idTagihan,
                'id_transaksi'    => $idTransaksi,
                'nominal_alokasi' => $dataTransaksi['nominal'],
            ]);

            $this->sinkronkanStatusTagihan($idTagihan);

            $this->db->commit();
            return true;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }

    // Pemilik memverifikasi transaksi ('terima' atau 'tolak')
    public function verifikasiTransaksi(int $idTransaksi, string $keputusan): bool
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "UPDATE {$this->table} SET status_transaksi = :status WHERE id_transaksi = :id"
            );
            $stmt->execute([
                'status' => $keputusan,
                'id'     => $idTransaksi,
            ]);

            if ($keputusan === 'terima') {
                $stmtGetTagihan = $this->db->prepare(
                    "SELECT id_tagihan FROM alokasi_pembayaran WHERE id_transaksi = :id_transaksi"
                );
                $stmtGetTagihan->execute(['id_transaksi' => $idTransaksi]);
                $tagihanIds = $stmtGetTagihan->fetchAll(PDO::FETCH_COLUMN);

                foreach ($tagihanIds as $idTagihan) {
                    $this->sinkronkanStatusTagihan((int) $idTagihan);
                }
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

    // Hitung ulang total terbayar -> otomatis ubah tagihan jadi 'lunas' atau 'cicilan'
    private function sinkronkanStatusTagihan(int $idTagihan)
    {
        $stmtUpdate = $this->db->prepare("UPDATE tagihan SET status_tagihan = 'lunas' WHERE id_tagihan = :id");
        $stmtUpdate->execute(['id' => $idTagihan]);
    }
}