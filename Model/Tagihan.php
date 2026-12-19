
<?php

require_once __DIR__ . '/Base_model.php';
require_once __DIR__ . '/Notifikasi.php';

/** [PBO][PEMWEB] Model tagihan dan status tunggakan yang diturunkan dari jatuh tempo/pembayaran. */
class Tagihan extends Base_model
{
    protected string $table = 'tagihan';
    protected string $primary_key = 'id_tagihan';


    // Menjaga nama method lama tetap bisa dipakai sambil meneruskan penyimpanan ke model tagihan.
    public function createTagihan(array $data): bool
    {
        return $this->buatTagihan($data);
    }

    // Validasi dan simpan tagihan baru melalui satu query terparameterisasi.
    public function buatTagihan(array $data): bool
    {
        // Ubah input menjadi tipe yang tepat sebelum dipakai untuk validasi dan query.
        $idKontrak = filter_var($data['id_kontrak_sewa'] ?? null, FILTER_VALIDATE_INT);
        $mulai = (string) ($data['periode_mulai'] ?? '');
        $akhir = (string) ($data['periode_akhir'] ?? '');
        $jatuhTempo = (string) ($data['tanggal_jatuh_tempo'] ?? '');
        $total = filter_var($data['total_tagihan'] ?? null, FILTER_VALIDATE_FLOAT);
        // Tagihan baru tidak boleh langsung dibuat lunas tanpa transaksi pembayaran.
        $status = (string) ($data['status_tagihan'] ?? 'belum_bayar');

        if ($idKontrak === false || $idKontrak < 1
            || !$this->tanggalValid($mulai)
            || !$this->tanggalValid($akhir)
            || !$this->tanggalValid($jatuhTempo)
            || $akhir < $mulai
            || $total === false || $total <= 0
            || $status !== 'belum_bayar'
        ) {
            return false;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO tagihan (
                id_kontrak_sewa, periode_mulai, periode_akhir,
                tanggal_jatuh_tempo, total_tagihan, status_tagihan
             ) VALUES (
                :contract_id, :period_start, :period_end,
                :due_date, :total, :status
             )'
        );

        return $stmt->execute([
            'contract_id' => $idKontrak,
            'period_start' => $mulai,
            'period_end' => $akhir,
            'due_date' => $jatuhTempo,
            'total' => $total,
            'status' => $status,
        ]);
    }

    // Terima hanya tanggal kalender valid dengan format yang dipakai database.
    private function tanggalValid(string $tanggal): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
        return $parsed !== false && $parsed->format('Y-m-d') === $tanggal;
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


    /**
     * Tandai tagihan yang sudah melewati jatuh tempo tanpa menambah nominal.
     * Dipanggil saat dashboard memuat daftar tagihan; pembaruan hanya terjadi
     * sekali karena hanya status belum_bayar yang diproses.
     */
    // [PEMWEB] Kunci tagihan terlambat, ubah status, catat riwayat, dan kirim notifikasi dalam satu transaksi.
    public function tandaiLewatJatuhTempo(?string $tanggalHariIni = null): int
    {
        $hariIni = $tanggalHariIni ?? date('Y-m-d');
        if (!$this->tanggalValid($hariIni)) {
            throw new InvalidArgumentException('Tanggal pemeriksaan tidak valid.');
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "SELECT t.id_tagihan, s.id_user_penyewa,
                        k.id_user_pemilik, k.nama_unit
                 FROM tagihan t
                 JOIN sewa s ON s.id_kontrak_sewa = t.id_kontrak_sewa
                 JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
                 WHERE t.status_tagihan = 'belum_bayar'
                   AND t.tanggal_jatuh_tempo < :today
                 ORDER BY t.id_tagihan
                 FOR UPDATE"
            );
            $stmt->execute(['today' => $hariIni]);
            $tagihanTerlambat = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $ubahStatus = $this->db->prepare(
                "UPDATE tagihan
                 SET status_tagihan = 'menunggak'
                 WHERE id_tagihan = :bill_id
                   AND status_tagihan = 'belum_bayar'
                   AND tanggal_jatuh_tempo < :today"
            );
            $catatRiwayat = $this->db->prepare(
                'INSERT INTO riwayat_tunggakan
                    (id_user_pemilik, id_tagihan, tanggal_tindakan, jenis_tindakan, catatan)
                 VALUES (:owner_id, :bill_id, :action_date, \'otomatis_menunggak\', :note)'
            );

            $jumlahDiubah = 0;
            foreach ($tagihanTerlambat as $tagihan) {
                $ubahStatus->execute([
                    'bill_id' => (int) $tagihan['id_tagihan'],
                    'today' => $hariIni,
                ]);
                if ($ubahStatus->rowCount() !== 1) {
                    continue;
                }

                $catatRiwayat->execute([
                    'owner_id' => (int) $tagihan['id_user_pemilik'],
                    'bill_id' => (int) $tagihan['id_tagihan'],
                    'action_date' => $hariIni,
                    'note' => 'Tagihan ditandai menunggak setelah melewati jatuh tempo. Tidak ada denda.',
                ]);

                $notifikasi = new Notifikasi($this->db);
                $referensi = 'tagihan_' . (int) $tagihan['id_tagihan'];
                foreach ([
                    [
                        (int) $tagihan['id_user_pemilik'],
                        'pemilik',
                        'Tagihan Melewati Jatuh Tempo',
                        'Tagihan unit ' . $tagihan['nama_unit'] . ' telah melewati jatuh tempo.',
                    ],
                    [
                        (int) $tagihan['id_user_penyewa'],
                        'penyewa',
                        'Tagihan Melewati Jatuh Tempo',
                        'Tagihan unit ' . $tagihan['nama_unit'] . ' telah melewati jatuh tempo. Tidak ada denda.',
                    ],
                ] as [$idPenerima, $rolePenerima, $judul, $pesan]) {
                    if (!$notifikasi->buatUntukPengguna(
                        $idPenerima,
                        $rolePenerima,
                        $judul,
                        $pesan,
                        $referensi
                    )) {
                        throw new RuntimeException('Notifikasi tunggakan gagal dibuat.');
                    }
                }

                $jumlahDiubah++;
            }

            $this->db->commit();
            return $jumlahDiubah;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    // Mengambil tagihan unit pemilik beserta identitas penyewa, unit, dan status pembayarannya.
public function getByPemilik(int $idPemilik): array
{
    $sql = "SELECT t.*, s.id_user_penyewa, s.id_kontrakan,
                   k.nama_unit, u.nama AS nama_penyewa,
                   IFNULL(p.total_terbayar, 0) AS total_terbayar,
                   IFNULL(p.ada_pending, 0) AS ada_pending
            FROM {$this->table} t
            JOIN sewa s ON t.id_kontrak_sewa = s.id_kontrak_sewa
            JOIN kontrakan k ON s.id_kontrakan = k.id_kontrakan
            LEFT JOIN users u ON u.id_user = s.id_user_penyewa
            LEFT JOIN (
                SELECT a.id_tagihan,
                       SUM(CASE WHEN tr.status_transaksi = 'terverifikasi' THEN a.nominal_alokasi ELSE 0 END) AS total_terbayar,
                       MAX(CASE WHEN tr.status_transaksi = 'menunggu_verifikasi' THEN 1 ELSE 0 END) AS ada_pending
                FROM alokasi_pembayaran a
                JOIN transaksi tr ON tr.id_transaksi = a.id_transaksi
                GROUP BY a.id_tagihan
            ) p ON p.id_tagihan = t.id_tagihan
            WHERE k.id_user_pemilik = :id
            ORDER BY t.tanggal_jatuh_tempo DESC";

    $stmt = $this->db->prepare($sql);
    $stmt->execute(['id' => $idPemilik]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Mengambil tagihan penyewa beserta nama unit dan status pembayaran untuk tampilan dashboard.
public function getByPenyewa(int $idPenyewa): array
{
    $sql = "SELECT t.*, s.id_kontrak_sewa, s.id_kontrakan,
                   k.nama_unit,
                   IFNULL(p.total_terbayar, 0) AS total_terbayar,
                   IFNULL(p.ada_pending, 0) AS ada_pending
            FROM {$this->table} t
            JOIN sewa s ON t.id_kontrak_sewa = s.id_kontrak_sewa
            JOIN kontrakan k ON s.id_kontrakan = k.id_kontrakan
            LEFT JOIN (
                SELECT a.id_tagihan,
                       SUM(CASE WHEN tr.status_transaksi = 'terverifikasi' THEN a.nominal_alokasi ELSE 0 END) AS total_terbayar,
                       MAX(CASE WHEN tr.status_transaksi = 'menunggu_verifikasi' THEN 1 ELSE 0 END) AS ada_pending
                FROM alokasi_pembayaran a
                JOIN transaksi tr ON tr.id_transaksi = a.id_transaksi
                GROUP BY a.id_tagihan
            ) p ON p.id_tagihan = t.id_tagihan
            WHERE s.id_user_penyewa = :id
            ORDER BY t.tanggal_jatuh_tempo ASC";

    $stmt = $this->db->prepare($sql);
    $stmt->execute(['id' => $idPenyewa]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


// Ambil pemilik dan penyewa yang terkait untuk validasi hak akses.
public function getDetailTagihan(int $idTagihan): array|false
{
    $stmt = $this->db->prepare(
        'SELECT t.*, s.id_user_penyewa, s.id_kontrakan,
                k.id_user_pemilik, k.nama_unit,
                u.nama AS nama_penyewa
         FROM tagihan t
         JOIN sewa s ON s.id_kontrak_sewa = t.id_kontrak_sewa
         JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
         LEFT JOIN users u ON u.id_user = s.id_user_penyewa
         WHERE t.id_tagihan = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $idTagihan]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Mengambil ringkasan tagihan penyewa
public function getRingkasanByPenyewa(int $idPenyewa): array
{
    $sql = "SELECT
                u.nama AS nama_penyewa,
                k.nama_unit AS nama_kontrakan,

                SUM(t.total_tagihan) AS total_tagihan,

                SUM(
                    IFNULL(a.total_dibayar, 0)
                ) AS total_dibayar,

                SUM(
                    t.total_tagihan - IFNULL(a.total_dibayar, 0)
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
                    a.id_tagihan,
                    SUM(a.nominal_alokasi) AS total_dibayar
                FROM alokasi_pembayaran a
                JOIN transaksi tr ON tr.id_transaksi = a.id_transaksi
                WHERE tr.status_transaksi = 'terverifikasi'
                GROUP BY a.id_tagihan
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
