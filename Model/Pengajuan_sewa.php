<?php

require_once __DIR__ . '/Base_model.php';
require_once __DIR__ . '/Tagihan.php';

class PengajuanSewa extends Base_model
{
    protected string $table = 'pengajuan_sewa';
    protected string $primary_key = 'id_pengajuan';

    public function createPengajuan(array $data): bool
    {
        return $this->insert($data);
    }

    public function getByPenyewa(int $idPenyewa): array
    {
        $query = $this->db->prepare(
            "SELECT p.*, k.nama_unit, k.alamat, k.harga_sewa
             FROM pengajuan_sewa p
             JOIN kontrakan k ON k.id_kontrakan = p.id_kontrakan
             WHERE p.id_user_penyewa = :tenant_id
             ORDER BY p.id_pengajuan DESC"
        );
        $query->execute(['tenant_id' => $idPenyewa]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByPemilik(int $idPemilik): array
    {
        $query = $this->db->prepare(
            "SELECT p.*, k.id_user_pemilik, k.nama_unit, k.alamat, k.harga_sewa,
                    u.nama AS nama_penyewa, u.email, u.no_hp
             FROM pengajuan_sewa p
             JOIN kontrakan k ON k.id_kontrakan = p.id_kontrakan
             JOIN users u ON u.id_user = p.id_user_penyewa
             WHERE k.id_user_pemilik = :owner_id
             ORDER BY p.id_pengajuan DESC"
        );
        $query->execute(['owner_id' => $idPemilik]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function unitTersedia(int $idKontrakan): bool
    {
        $query = $this->db->prepare(
            "SELECT 1 FROM kontrakan
             WHERE id_kontrakan = :unit_id AND status_unit = 'tersedia'
             LIMIT 1"
        );
        $query->execute(['unit_id' => $idKontrakan]);

        return $query->fetchColumn() !== false;
    }

    public function pengajuanPending(int $idPenyewa): bool
    {
        $query = $this->db->prepare(
            "SELECT 1 FROM pengajuan_sewa
             WHERE id_user_penyewa = :tenant_id AND status_pengajuan = 'pending'
             LIMIT 1"
        );
        $query->execute(['tenant_id' => $idPenyewa]);

        return $query->fetchColumn() !== false;
    }

    public function getSewaAktifPenyewa(int $idPenyewa): array|false
    {
        $query = $this->db->prepare(
            "SELECT * FROM sewa
             WHERE id_user_penyewa = :tenant_id
               AND status_kontrak IN ('aktif', 'pengajuan_berhenti')
             LIMIT 1"
        );
        $query->execute(['tenant_id' => $idPenyewa]);

        return $query->fetch(PDO::FETCH_ASSOC);
    }

    public function getDetailById(int $idPengajuan): array|false
    {
        $query = $this->db->prepare(
            "SELECT p.*, u.nama AS nama_penyewa, u.email AS email_penyewa,
                    u.no_hp AS no_hp_penyewa, k.id_user_pemilik, k.nama_unit,
                    k.alamat AS alamat_unit, k.harga_sewa, k.status_unit
             FROM pengajuan_sewa p
             JOIN users u ON u.id_user = p.id_user_penyewa
             JOIN kontrakan k ON k.id_kontrakan = p.id_kontrakan
             WHERE p.id_pengajuan = :application_id
             LIMIT 1"
        );
        $query->execute(['application_id' => $idPengajuan]);

        return $query->fetch(PDO::FETCH_ASSOC);
    }

    public function setujuiSewaBaru(int $idPengajuan, int $idPemilik): bool
    {
        try {
            $this->db->beginTransaction();

            $applicationQuery = $this->db->prepare(
                "SELECT p.*
                 FROM pengajuan_sewa p
                 JOIN kontrakan k ON k.id_kontrakan = p.id_kontrakan
                 WHERE p.id_pengajuan = :application_id
                   AND k.id_user_pemilik = :owner_id
                   AND p.status_pengajuan = 'pending'
                 FOR UPDATE"
            );
            $applicationQuery->execute([
                'application_id' => $idPengajuan,
                'owner_id' => $idPemilik,
            ]);
            $application = $applicationQuery->fetch(PDO::FETCH_ASSOC);

            if (!$application || $application['jenis_pengajuan'] !== 'sewa baru') {
                $this->db->rollBack();
                return false;
            }

            $unitQuery = $this->db->prepare(
                "SELECT id_kontrakan, harga_sewa, status_unit
                 FROM kontrakan
                 WHERE id_kontrakan = :unit_id AND id_user_pemilik = :owner_id
                 FOR UPDATE"
            );
            $unitQuery->execute([
                'unit_id' => (int) $application['id_kontrakan'],
                'owner_id' => $idPemilik,
            ]);
            $unit = $unitQuery->fetch(PDO::FETCH_ASSOC);

            if (!$unit || $unit['status_unit'] !== 'tersedia'
                || $this->getSewaAktifPenyewa((int) $application['id_user_penyewa'])
            ) {
                $this->db->rollBack();
                return false;
            }

            $startDate = DateTimeImmutable::createFromFormat('!Y-m-d', $application['tanggal_mulai']);
            $duration = (int) $application['durasi'];
            if ($startDate === false || $duration < 1 || $duration > 60) {
                $this->db->rollBack();
                return false;
            }

            $endDate = $startDate->modify('+' . $duration . ' months');
            $firstPeriodEnd = $startDate->modify('+1 month')->modify('-1 day');
            $start = $startDate->format('Y-m-d');
            $end = $endDate->format('Y-m-d');

            $contractQuery = $this->db->prepare(
                "INSERT INTO sewa (
                    id_pengajuan, id_kontrakan, id_user_penyewa, tanggal_mulai,
                    tanggal_berakhir, harga_sewa, metode_tagihan_awal,
                    jadwal_tagihan, tanggal_jatuh_tempo, status_kontrak
                 ) VALUES (
                    :application_id, :unit_id, :tenant_id, :start_date,
                    :end_date, :rent_price, 'bayar_di_awal',
                    'bulanan', :due_date, 'aktif'
                 )"
            );
            $contractQuery->execute([
                'application_id' => $idPengajuan,
                'unit_id' => (int) $application['id_kontrakan'],
                'tenant_id' => (int) $application['id_user_penyewa'],
                'start_date' => $start,
                'end_date' => $end,
                'rent_price' => $unit['harga_sewa'],
                'due_date' => $start,
            ]);
            $contractId = (int) $this->db->lastInsertId();

            // Model tagihan menyimpan tagihan pertama pada koneksi dan transaksi yang sama.
            $tagihan = new Tagihan($this->db);
            $tagihanDibuat = $tagihan->buatTagihan([
                'id_kontrak_sewa' => $contractId,
                'periode_mulai' => $start,
                'periode_akhir' => $firstPeriodEnd->format('Y-m-d'),
                'tanggal_jatuh_tempo' => $start,
                'total_tagihan' => $unit['harga_sewa'],
                'status_tagihan' => 'belum_bayar',
            ]);
            if (!$tagihanDibuat) {
                throw new RuntimeException('Tagihan pertama gagal dibuat.');
            }

            $applicationUpdate = $this->db->prepare(
                "UPDATE pengajuan_sewa
                 SET status_pengajuan = 'disetujui', alasan_penolakan = NULL
                 WHERE id_pengajuan = :application_id AND status_pengajuan = 'pending'"
            );
            $applicationUpdate->execute(['application_id' => $idPengajuan]);
            if ($applicationUpdate->rowCount() !== 1) {
                throw new RuntimeException('Status pengajuan sudah berubah.');
            }

            $unitUpdate = $this->db->prepare(
                "UPDATE kontrakan SET status_unit = 'disewa'
                 WHERE id_kontrakan = :unit_id AND status_unit = 'tersedia'"
            );
            $unitUpdate->execute(['unit_id' => (int) $application['id_kontrakan']]);
            if ($unitUpdate->rowCount() !== 1) {
                throw new RuntimeException('Status unit sudah berubah.');
            }

            $this->db->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log($error->getMessage());
            return false;
        }
    }

    public function tolakPending(int $idPengajuan, int $idPemilik, string $alasan): bool
    {
        $query = $this->db->prepare(
            "UPDATE pengajuan_sewa p
             JOIN kontrakan k ON k.id_kontrakan = p.id_kontrakan
             SET p.status_pengajuan = 'ditolak', p.alasan_penolakan = :reason
             WHERE p.id_pengajuan = :application_id
               AND k.id_user_pemilik = :owner_id
               AND p.status_pengajuan = 'pending'"
        );
        $query->execute([
            'reason' => $alasan,
            'application_id' => $idPengajuan,
            'owner_id' => $idPemilik,
        ]);

        return $query->rowCount() === 1;
    }

    public function batalkanPending(int $idPengajuan, int $idPenyewa): bool
    {
        $query = $this->db->prepare(
            "DELETE FROM pengajuan_sewa
             WHERE id_pengajuan = :application_id
               AND id_user_penyewa = :tenant_id
               AND status_pengajuan = 'pending'"
        );
        $query->execute([
            'application_id' => $idPengajuan,
            'tenant_id' => $idPenyewa,
        ]);

        return $query->rowCount() === 1;
    }
}
