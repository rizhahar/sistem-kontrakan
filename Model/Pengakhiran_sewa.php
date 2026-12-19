<?php

require_once __DIR__ . '/Base_model.php';

/** [PBO][PEMWEB] Model permohonan pengakhiran dan konsistensi tagihan/kontrak/unit. */
class PengakhiranSewa extends Base_model
{
    protected string $table = 'pengakhiran_sewa';
    protected string $primary_key = 'id_pengakhiran';

    // Method dasar dari model awal tetap dipertahankan untuk pemanggil lama.
    public function createPengakhiran(array $data): bool
    {
        $allowed = [
            'id_kontrak_sewa',
            'tanggal_pengajuan',
            'tanggal_rencana_keluar',
            'alasan',
            'total_kewajiban',
            'status_pengakhiran',
            'catatan_pemilik',
        ];
        $data = array_intersect_key($data, array_flip($allowed));

        return $this->insert($data);
    }

    public function getByKontrak(int $id): array
    {
        $query = $this->db->prepare(
            "SELECT * FROM {$this->table}
             WHERE id_kontrak_sewa = :contract_id
             ORDER BY id_pengakhiran DESC"
        );
        $query->execute(['contract_id' => $id]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Periksa semua tagihan berdasarkan pembayaran yang sudah terverifikasi.
    public function hasUnpaidBills(int $idKontrak): bool
    {
        $query = $this->db->prepare(
            "SELECT EXISTS (
                SELECT 1
                FROM tagihan t
                WHERE t.id_kontrak_sewa = :contract_id
                  AND t.total_tagihan > COALESCE((
                      SELECT SUM(a.nominal_alokasi)
                      FROM alokasi_pembayaran a
                      JOIN transaksi tr ON tr.id_transaksi = a.id_transaksi
                      WHERE a.id_tagihan = t.id_tagihan
                        AND tr.status_transaksi = 'terverifikasi'
                  ), 0)
            )"
        );
        $query->execute(['contract_id' => $idKontrak]);

        return (bool) $query->fetchColumn();
    }

    public function getByStatus(string $status): array
    {
        $query = $this->db->prepare(
            "SELECT * FROM {$this->table}
             WHERE status_pengakhiran = :status"
        );
        $query->execute(['status' => $status]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByTanggal(string $tanggal): array
    {
        $query = $this->db->prepare(
            "SELECT * FROM {$this->table}
             WHERE tanggal_pengajuan = :request_date"
        );
        $query->execute(['request_date' => $tanggal]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateStatus(int $id, string $status): bool
    {
        $query = $this->db->prepare(
            "UPDATE {$this->table}
             SET status_pengakhiran = :status
             WHERE {$this->primary_key} = :request_id"
        );

        return $query->execute(['status' => $status, 'request_id' => $id]);
    }

    public function updateKeputusan(int $id, string $status, string $catatan): bool
    {
        $query = $this->db->prepare(
            "UPDATE {$this->table}
             SET status_pengakhiran = :status,
                 catatan_pemilik = :note
             WHERE {$this->primary_key} = :request_id"
        );

        return $query->execute([
            'status' => $status,
            'note' => $catatan,
            'request_id' => $id,
        ]);
    }

    public function getAllForPemilik(int $idPemilik): array
    {
        $query = $this->db->prepare(
            'SELECT p.*, s.id_kontrakan, s.id_user_penyewa,
                    s.tanggal_mulai, s.tanggal_berakhir, s.status_kontrak,
                    k.id_user_pemilik, k.nama_unit, u.nama AS nama_penyewa
             FROM pengakhiran_sewa p
             JOIN sewa s ON s.id_kontrak_sewa = p.id_kontrak_sewa
             JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
             LEFT JOIN users u ON u.id_user = s.id_user_penyewa
             WHERE k.id_user_pemilik = :owner_id
             ORDER BY p.id_pengakhiran DESC'
        );
        $query->execute(['owner_id' => $idPemilik]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByPenyewa(int $idPenyewa): array
    {
        $query = $this->db->prepare(
            'SELECT p.*, s.id_kontrakan, s.id_user_penyewa,
                    s.tanggal_mulai, s.tanggal_berakhir, s.status_kontrak,
                    k.nama_unit, pemilik.nama AS nama_pemilik
             FROM pengakhiran_sewa p
             JOIN sewa s ON s.id_kontrak_sewa = p.id_kontrak_sewa
             JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
             LEFT JOIN users pemilik ON pemilik.id_user = k.id_user_pemilik
             WHERE s.id_user_penyewa = :tenant_id
             ORDER BY p.id_pengakhiran DESC'
        );
        $query->execute(['tenant_id' => $idPenyewa]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDetailById(int $idPengakhiran): array|false
    {
        $query = $this->db->prepare(
            'SELECT p.*, s.id_kontrakan, s.id_user_penyewa,
                    s.tanggal_mulai, s.tanggal_berakhir, s.status_kontrak,
                    k.id_user_pemilik, k.nama_unit,
                    u.nama AS nama_penyewa
             FROM pengakhiran_sewa p
             JOIN sewa s ON s.id_kontrak_sewa = p.id_kontrak_sewa
             JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
             LEFT JOIN users u ON u.id_user = s.id_user_penyewa
             WHERE p.id_pengakhiran = :request_id
             LIMIT 1'
        );
        $query->execute(['request_id' => $idPengakhiran]);

        return $query->fetch(PDO::FETCH_ASSOC);
    }

    public function hasPendingRequest(int $idKontrak): bool
    {
        $query = $this->db->prepare(
            "SELECT EXISTS (
                SELECT 1 FROM pengakhiran_sewa
                WHERE id_kontrak_sewa = :contract_id
                  AND status_pengakhiran = 'pending'
            )"
        );
        $query->execute(['contract_id' => $idKontrak]);

        return (bool) $query->fetchColumn();
    }

    // [PEMWEB] Jumlahkan sisa tagihan periode sebelum tanggal keluar memakai alokasi terverifikasi saja.
    public function getTotalKewajiban(int $idKontrak, string $tanggalKeluar): float
    {
        $query = $this->db->prepare(
            "SELECT COALESCE(SUM(GREATEST(
                t.total_tagihan - COALESCE((
                    SELECT SUM(a.nominal_alokasi)
                    FROM alokasi_pembayaran a
                    JOIN transaksi tr ON tr.id_transaksi = a.id_transaksi
                    WHERE a.id_tagihan = t.id_tagihan
                      AND tr.status_transaksi = 'terverifikasi'
                ), 0),
                0
            )), 0)
             FROM tagihan t
             WHERE t.id_kontrak_sewa = :contract_id
               AND t.periode_mulai < :exit_date"
        );
        $query->execute([
            'contract_id' => $idKontrak,
            'exit_date' => $tanggalKeluar,
        ]);

        return (float) $query->fetchColumn();
    }

    // Nama lama dipertahankan; tanggal keluar membatasi kewajiban yang diperiksa.
    public function sudahLunasKewajiban(int $idKontrak, ?string $tanggalKeluar = null): bool
    {
        $tanggalBatas = $tanggalKeluar ?? '9999-12-31';

        return $this->getTotalKewajiban($idKontrak, $tanggalBatas) <= 0.009;
    }

    // [PEMWEB] Kunci kontrak dan pastikan tanggal keluar berada di batas periode tagihan yang sah.
    public function ajukanPengakhiran(
        int $idKontrak,
        int $idPenyewa,
        string $tanggalKeluar,
        string $alasan
    ): int|false {
        if ($idKontrak < 1 || $idPenyewa < 1 || !$this->tanggalValid($tanggalKeluar)) {
            return false;
        }

        try {
            $this->db->beginTransaction();
            $contractQuery = $this->db->prepare(
                'SELECT s.id_kontrak_sewa, s.tanggal_berakhir, s.status_kontrak
                 FROM sewa s
                 WHERE s.id_kontrak_sewa = :contract_id
                   AND s.id_user_penyewa = :tenant_id
                 FOR UPDATE'
            );
            $contractQuery->execute([
                'contract_id' => $idKontrak,
                'tenant_id' => $idPenyewa,
            ]);
            $contract = $contractQuery->fetch(PDO::FETCH_ASSOC);

            if (!$contract || $contract['status_kontrak'] !== 'aktif'
                || $tanggalKeluar < date('Y-m-d')
                || $tanggalKeluar > $contract['tanggal_berakhir']
                || !$this->isBillingBoundary($idKontrak, $tanggalKeluar, $contract['tanggal_berakhir'])
                || $this->hasPendingRequest($idKontrak)
            ) {
                $this->db->rollBack();
                return false;
            }

            $totalKewajiban = $this->getTotalKewajiban($idKontrak, $tanggalKeluar);
            $insert = $this->db->prepare(
                "INSERT INTO pengakhiran_sewa (
                    id_kontrak_sewa, tanggal_pengajuan, tanggal_rencana_keluar,
                    alasan, total_kewajiban, status_pengakhiran
                 ) VALUES (
                    :contract_id, CURRENT_DATE, :exit_date,
                    :reason, :obligation, 'pending'
                 )"
            );
            $insert->execute([
                'contract_id' => $idKontrak,
                'exit_date' => $tanggalKeluar,
                'reason' => $alasan,
                'obligation' => $totalKewajiban,
            ]);
            $requestId = (int) $this->db->lastInsertId();
            $this->db->commit();

            return $requestId;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log($error->getMessage());
            return false;
        }
    }

    // [PEMWEB] Dalam satu transaksi, lunasi kewajiban, hapus tagihan masa depan tanpa riwayat,
    // lalu selesaikan kontrak, bebaskan unit, dan ubah status pengajuan.
    public function setujuiPengakhiran(int $idPengakhiran, int $idPemilik, string $catatan): array
    {
        try {
            $this->db->beginTransaction();
            $requestQuery = $this->db->prepare(
                'SELECT p.*, s.id_kontrak_sewa, s.id_kontrakan,
                        s.status_kontrak, s.tanggal_berakhir,
                        k.id_user_pemilik
                 FROM pengakhiran_sewa p
                 JOIN sewa s ON s.id_kontrak_sewa = p.id_kontrak_sewa
                 JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
                 WHERE p.id_pengakhiran = :request_id
                   AND k.id_user_pemilik = :owner_id
                 FOR UPDATE'
            );
            $requestQuery->execute([
                'request_id' => $idPengakhiran,
                'owner_id' => $idPemilik,
            ]);
            $request = $requestQuery->fetch(PDO::FETCH_ASSOC);

            if (!$request || $request['status_pengakhiran'] !== 'pending'
                || $request['status_kontrak'] !== 'aktif'
                || !$this->isBillingBoundary(
                    (int) $request['id_kontrak_sewa'],
                    $request['tanggal_rencana_keluar'],
                    $request['tanggal_berakhir']
                )
            ) {
                return $this->gagal('Pengajuan tidak ditemukan atau sudah diproses.');
            }

            $idKontrak = (int) $request['id_kontrak_sewa'];
            $tanggalKeluar = (string) $request['tanggal_rencana_keluar'];
            if ($this->getTotalKewajiban($idKontrak, $tanggalKeluar) > 0.009) {
                return $this->gagal('Tagihan sampai tanggal keluar harus lunas sebelum pengakhiran disetujui.');
            }

            $futureBills = $this->db->prepare(
                'SELECT id_tagihan
                 FROM tagihan
                 WHERE id_kontrak_sewa = :contract_id
                   AND periode_mulai >= :exit_date
                 FOR UPDATE'
            );
            $futureBills->execute([
                'contract_id' => $idKontrak,
                'exit_date' => $tanggalKeluar,
            ]);
            $idTagihanMendatang = array_map(
                'intval',
                $futureBills->fetchAll(PDO::FETCH_COLUMN)
            );

            foreach ($idTagihanMendatang as $idTagihan) {
                if ($this->tagihanMemilikiRiwayat($idTagihan)) {
                    return $this->gagal(
                        'Tagihan setelah tanggal keluar sudah memiliki pembayaran atau riwayat. Selesaikan dulu sebelum menyetujui pengakhiran.'
                    );
                }
            }

            if ($idTagihanMendatang !== []) {
                $deleteBills = $this->db->prepare(
                    'DELETE FROM tagihan
                     WHERE id_kontrak_sewa = :contract_id
                       AND periode_mulai >= :exit_date'
                );
                $deleteBills->execute([
                    'contract_id' => $idKontrak,
                    'exit_date' => $tanggalKeluar,
                ]);
            }

            $endContract = $this->db->prepare(
                "UPDATE sewa
                 SET tanggal_berakhir = :exit_date,
                     status_kontrak = 'selesai'
                 WHERE id_kontrak_sewa = :contract_id
                   AND status_kontrak = 'aktif'"
            );
            $endContract->execute([
                'exit_date' => $tanggalKeluar,
                'contract_id' => $idKontrak,
            ]);
            if ($endContract->rowCount() !== 1) {
                return $this->gagal('Status kontrak berubah. Muat ulang halaman lalu coba lagi.');
            }

            $releaseUnit = $this->db->prepare(
                "UPDATE kontrakan
                 SET status_unit = 'tersedia'
                 WHERE id_kontrakan = :unit_id
                   AND id_user_pemilik = :owner_id
                   AND status_unit = 'disewa'"
            );
            $releaseUnit->execute([
                'unit_id' => (int) $request['id_kontrakan'],
                'owner_id' => $idPemilik,
            ]);
            if ($releaseUnit->rowCount() !== 1) {
                return $this->gagal('Status unit tidak sesuai dengan kontrak aktif.');
            }

            $updateRequest = $this->db->prepare(
                "UPDATE pengakhiran_sewa
                 SET status_pengakhiran = 'disetujui',
                     catatan_pemilik = :note
                 WHERE id_pengakhiran = :request_id
                   AND status_pengakhiran = 'pending'"
            );
            $updateRequest->execute([
                'note' => $catatan,
                'request_id' => $idPengakhiran,
            ]);
            if ($updateRequest->rowCount() !== 1) {
                return $this->gagal('Status pengajuan berubah. Muat ulang halaman lalu coba lagi.');
            }

            $this->db->commit();
            return ['status' => true, 'pesan' => 'Pengakhiran sewa disetujui.'];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log($error->getMessage());
            return ['status' => false, 'pesan' => 'Pengakhiran sewa belum berhasil diproses.'];
        }
    }

    public function tolakPengakhiran(int $idPengakhiran, int $idPemilik, string $catatan): array
    {
        $query = $this->db->prepare(
            "UPDATE pengakhiran_sewa p
             JOIN sewa s ON s.id_kontrak_sewa = p.id_kontrak_sewa
             JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
             SET p.status_pengakhiran = 'ditolak',
                 p.catatan_pemilik = :note
             WHERE p.id_pengakhiran = :request_id
               AND k.id_user_pemilik = :owner_id
               AND p.status_pengakhiran = 'pending'"
        );
        $query->execute([
            'note' => $catatan,
            'request_id' => $idPengakhiran,
            'owner_id' => $idPemilik,
        ]);

        return $query->rowCount() === 1
            ? ['status' => true, 'pesan' => 'Pengajuan pengakhiran ditolak.']
            : ['status' => false, 'pesan' => 'Pengajuan tidak ditemukan atau sudah diproses.'];
    }

    // Tanggal keluar harus awal periode tagihan atau tepat pada akhir kontrak.
    private function isBillingBoundary(int $idKontrak, string $tanggal, string $tanggalBerakhir): bool
    {
        if ($tanggal === $tanggalBerakhir) {
            return true;
        }

        $query = $this->db->prepare(
            'SELECT EXISTS (
                SELECT 1 FROM tagihan
                WHERE id_kontrak_sewa = :contract_id
                  AND periode_mulai = :exit_date
            )'
        );
        $query->execute([
            'contract_id' => $idKontrak,
            'exit_date' => $tanggal,
        ]);

        return (bool) $query->fetchColumn();
    }

    private function tagihanMemilikiRiwayat(int $idTagihan): bool
    {
        $query = $this->db->prepare(
            'SELECT EXISTS (
                SELECT 1 FROM alokasi_pembayaran WHERE id_tagihan = :allocation_bill_id
            ) OR EXISTS (
                SELECT 1 FROM riwayat_tunggakan WHERE id_tagihan = :history_bill_id
            )'
        );
        $query->execute([
            'allocation_bill_id' => $idTagihan,
            'history_bill_id' => $idTagihan,
        ]);

        return (bool) $query->fetchColumn();
    }

    private function tanggalValid(string $tanggal): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);

        return $date !== false && $date->format('Y-m-d') === $tanggal;
    }

    private function gagal(string $pesan): array
    {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }

        return ['status' => false, 'pesan' => $pesan];
    }

    public function deletePengakhiran(int $id): bool
    {
        return $this->delete($id);
    }
}
