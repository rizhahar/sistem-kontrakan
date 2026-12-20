<?php

require_once __DIR__ . '/Base_model.php';
require_once __DIR__ . '/Tagihan.php';
require_once __DIR__ . '/Notifikasi.php';

/** [PBO][PEMWEB] Model pengajuan sewa dan transisi atomik menuju kontrak/tagihan. */
class PengajuanSewa extends Base_model
{
    protected string $table = 'pengajuan_sewa';
    protected string $primary_key = 'id_pengajuan';

    // [PEMWEB] Kunci unit yang masih tersedia lalu simpan pengajuan dan notifikasi secara atomik.
    public function createPengajuan(array $data): bool
    {
        $this->db->beginTransaction();

        try {
            $unitQuery = $this->db->prepare(
                "SELECT id_user_pemilik, nama_unit
                 FROM kontrakan
                 WHERE id_kontrakan = :unit_id AND status_unit = 'tersedia'
                 FOR UPDATE"
            );
            $unitQuery->execute(['unit_id' => (int) ($data['id_kontrakan'] ?? 0)]);
            $unit = $unitQuery->fetch(PDO::FETCH_ASSOC);
            if (!$unit || !$this->insert($data)) {
                $this->db->rollBack();
                return false;
            }

            $idPengajuan = (int) $this->db->lastInsertId();
            $notifikasi = new Notifikasi($this->db);
            if (!$notifikasi->buatUntukPengguna(
                (int) $unit['id_user_pemilik'],
                'pemilik',
                'Pengajuan sewa baru',
                'Ada pengajuan sewa baru untuk unit ' . $unit['nama_unit'] . '.',
                'pengajuan_' . $idPengajuan . '_diajukan'
            )) {
                throw new RuntimeException('Notifikasi pengajuan gagal dibuat.');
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

        return $this->normalisasiDaftar($query->fetchAll(PDO::FETCH_ASSOC));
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

        return $this->normalisasiDaftar($query->fetchAll(PDO::FETCH_ASSOC));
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
             WHERE id_user_penyewa = :tenant_id
               AND status_pengajuan IN ('pending', 'menunggu', 'menunggu_konfirmasi')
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

        $detail = $query->fetch(PDO::FETCH_ASSOC);

        return $detail === false ? false : $this->normalisasiStatus($detail);
    }

    // [PEMWEB] Kunci pengajuan dan unit; kontrak, jadwal tagihan, status, serta notifikasi ikut satu transaksi.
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
                   AND p.status_pengajuan IN ('pending', 'menunggu', 'menunggu_konfirmasi')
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
                "SELECT id_kontrakan, harga_sewa, status_unit, nama_unit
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

            $start = $startDate->format('Y-m-d');
            // Hitung akhir kontrak dengan aturan tanggal yang sama seperti jadwal tagihan bulanan.
            $end = $this->tambahBulan($startDate, $duration)->format('Y-m-d');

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

            // Buat tagihan per bulan kalender; periode awal dan akhir yang tidak penuh dihitung prorata.
            $tagihan = new Tagihan($this->db);
            $jadwalTagihan = $this->buatJadwalTagihan(
                $startDate,
                $this->tambahBulan($startDate, $duration),
                (float) $unit['harga_sewa']
            );
            foreach ($jadwalTagihan as $urutan => $periode) {
                $tagihanDibuat = $tagihan->buatTagihan([
                    'id_kontrak_sewa' => $contractId,
                    'periode_mulai' => $periode['mulai'],
                    'periode_akhir' => $periode['akhir'],
                    'tanggal_jatuh_tempo' => $periode['jatuh_tempo'],
                    'total_tagihan' => $periode['nominal'],
                    'status_tagihan' => 'belum_bayar',
                ]);

                if (!$tagihanDibuat) {
                    // Exception membatalkan transaksi sehingga kontrak dan tagihan sebelumnya ikut di-rollback.
                    throw new RuntimeException('Tagihan ke-' . ($urutan + 1) . ' gagal dibuat.');
                }
            }

            $applicationUpdate = $this->db->prepare(
                "UPDATE pengajuan_sewa
                 SET status_pengajuan = 'disetujui', alasan_penolakan = NULL
                 WHERE id_pengajuan = :application_id
                   AND status_pengajuan IN ('pending', 'menunggu', 'menunggu_konfirmasi')"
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

            $notifikasi = new Notifikasi($this->db);
            if (!$notifikasi->buatUntukPengguna(
                (int) $application['id_user_penyewa'],
                'penyewa',
                'Pengajuan sewa disetujui',
                'Pengajuan sewa unit ' . $unit['nama_unit'] . ' disetujui. Kontrak dan jadwal tagihan telah dibuat.',
                'pengajuan_' . $idPengajuan . '_disetujui'
            )) {
                throw new RuntimeException('Notifikasi persetujuan pengajuan gagal dibuat.');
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

    // [PEMWEB] Tolak hanya pengajuan pending milik unit pemilik ini dan catat notifikasi sebelum commit.
    public function tolakPending(int $idPengajuan, int $idPemilik, string $alasan): bool
    {
        $this->db->beginTransaction();

        try {
            $detailQuery = $this->db->prepare(
                "SELECT p.id_user_penyewa, k.nama_unit
                 FROM pengajuan_sewa p
                 JOIN kontrakan k ON k.id_kontrakan = p.id_kontrakan
                 WHERE p.id_pengajuan = :application_id
                   AND k.id_user_pemilik = :owner_id
                   AND p.status_pengajuan IN ('pending', 'menunggu', 'menunggu_konfirmasi')
                 FOR UPDATE"
            );
            $detailQuery->execute(['application_id' => $idPengajuan, 'owner_id' => $idPemilik]);
            $detail = $detailQuery->fetch(PDO::FETCH_ASSOC);
            if (!$detail) {
                $this->db->rollBack();
                return false;
            }

            $query = $this->db->prepare(
                "UPDATE pengajuan_sewa
                 SET status_pengajuan = 'ditolak', alasan_penolakan = :reason
                 WHERE id_pengajuan = :application_id
                   AND status_pengajuan IN ('pending', 'menunggu', 'menunggu_konfirmasi')"
            );
            $query->execute(['reason' => $alasan, 'application_id' => $idPengajuan]);
            if ($query->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $notifikasi = new Notifikasi($this->db);
            if (!$notifikasi->buatUntukPengguna(
                (int) $detail['id_user_penyewa'],
                'penyewa',
                'Pengajuan sewa ditolak',
                'Pengajuan sewa unit ' . $detail['nama_unit'] . ' ditolak. Alasan: ' . $alasan,
                'pengajuan_' . $idPengajuan . '_ditolak'
            )) {
                throw new RuntimeException('Notifikasi penolakan pengajuan gagal dibuat.');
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

    // [PEMWEB] Hapus hanya pengajuan pending penyewa ini; notifikasi pembatalan ikut transaksi.
    public function batalkanPending(int $idPengajuan, int $idPenyewa): bool
    {
        $this->db->beginTransaction();

        try {
            $detailQuery = $this->db->prepare(
                "SELECT k.id_user_pemilik, k.nama_unit
                 FROM pengajuan_sewa p
                 JOIN kontrakan k ON k.id_kontrakan = p.id_kontrakan
                 WHERE p.id_pengajuan = :application_id
                   AND p.id_user_penyewa = :tenant_id
                   AND p.status_pengajuan IN ('pending', 'menunggu', 'menunggu_konfirmasi')
                 FOR UPDATE"
            );
            $detailQuery->execute(['application_id' => $idPengajuan, 'tenant_id' => $idPenyewa]);
            $detail = $detailQuery->fetch(PDO::FETCH_ASSOC);
            if (!$detail) {
                $this->db->rollBack();
                return false;
            }

            $notifikasi = new Notifikasi($this->db);
            if (!$notifikasi->buatUntukPengguna(
                (int) $detail['id_user_pemilik'],
                'pemilik',
                'Pengajuan sewa dibatalkan',
                'Pengajuan sewa untuk unit ' . $detail['nama_unit'] . ' dibatalkan oleh penyewa.',
                'pengajuan_' . $idPengajuan . '_dibatalkan'
            )) {
                throw new RuntimeException('Notifikasi pembatalan pengajuan gagal dibuat.');
            }

            $query = $this->db->prepare(
                "DELETE FROM pengajuan_sewa
                 WHERE id_pengajuan = :application_id
                   AND id_user_penyewa = :tenant_id
                   AND status_pengajuan IN ('pending', 'menunggu', 'menunggu_konfirmasi')"
            );
            $query->execute(['application_id' => $idPengajuan, 'tenant_id' => $idPenyewa]);
            if ($query->rowCount() !== 1) {
                throw new RuntimeException('Pengajuan tidak dapat dibatalkan.');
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

    /** @param array<string, mixed> $pengajuan */
    private function normalisasiStatus(array $pengajuan): array
    {
        if (in_array(
            $pengajuan['status_pengajuan'] ?? null,
            ['menunggu', 'menunggu_konfirmasi'],
            true
        )) {
            $pengajuan['status_pengajuan'] = 'pending';
        }

        return $pengajuan;
    }

    /** @param array<int, array<string, mixed>> $daftar */
    private function normalisasiDaftar(array $daftar): array
    {
        foreach ($daftar as &$pengajuan) {
            $pengajuan = $this->normalisasiStatus($pengajuan);
        }
        unset($pengajuan);

        return $daftar;
    }

    // Bagi masa kontrak ke periode kalender dan prorata hari pada bulan yang tidak penuh.
    private function buatJadwalTagihan(
        DateTimeImmutable $tanggalMulai,
        DateTimeImmutable $tanggalBerakhir,
        float $hargaBulanan
    ): array {
        $jadwal = [];
        $periodeMulai = $tanggalMulai;

        while ($periodeMulai < $tanggalBerakhir) {
            $awalBulanBerikutnya = $periodeMulai->modify('first day of next month');
            $periodeBerikutnya = $awalBulanBerikutnya < $tanggalBerakhir
                ? $awalBulanBerikutnya
                : $tanggalBerakhir;
            $jumlahHari = (int) $periodeMulai->diff($periodeBerikutnya)->days;
            $jumlahHariDalamBulan = (int) $periodeMulai->format('t');
            $periodeAkhir = $periodeBerikutnya->modify('-1 day');
            $hariJatuhTempo = min((int) $tanggalMulai->format('d'), $jumlahHariDalamBulan);
            $tanggalJatuhTempo = $periodeMulai->setDate(
                (int) $periodeMulai->format('Y'),
                (int) $periodeMulai->format('m'),
                $hariJatuhTempo
            );

            $jadwal[] = [
                'mulai' => $periodeMulai->format('Y-m-d'),
                'akhir' => $periodeAkhir->format('Y-m-d'),
                'jatuh_tempo' => $tanggalJatuhTempo->format('Y-m-d'),
                'nominal' => round($hargaBulanan * $jumlahHari / $jumlahHariDalamBulan, 2),
            ];

            $periodeMulai = $periodeBerikutnya;
        }

        return $jadwal;
    }

    // Hitung dari tanggal awal agar akhir kontrak tetap di hari yang sama atau hari terakhir bulan.
    private function tambahBulan(DateTimeImmutable $tanggalAwal, int $jumlahBulan): DateTimeImmutable
    {
        $bulanTujuan = $tanggalAwal->modify('first day of this month');
        if ($jumlahBulan > 0) {
            $bulanTujuan = $bulanTujuan->modify('+' . $jumlahBulan . ' months');
        }

        $hari = min((int) $tanggalAwal->format('d'), (int) $bulanTujuan->format('t'));

        return $bulanTujuan->setDate(
            (int) $bulanTujuan->format('Y'),
            (int) $bulanTujuan->format('m'),
            $hari
        );
    }
}
