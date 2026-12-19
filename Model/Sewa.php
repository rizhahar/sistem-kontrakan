
<?php

require_once __DIR__ . '/Base_model.php';
require_once __DIR__ . '/Tagihan.php';

/** [PBO][PEMWEB] Model kontrak sewa, query relasi, dan pembaruan durasi/tagihan. */
class Sewa extends Base_model
{
    protected string $table = 'sewa';
    protected string $primary_key = 'id_kontrak_sewa';

    // Menambahkan data sewa
    public function createSewa(array $data): bool
    {
        return $this->insert($data);
    }

    // Mengambil semua data sewa berdasarkan penyewa
    public function getByPenyewa(int $idPenyewa): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_user_penyewa = :id
                ORDER BY id_kontrak_sewa DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idPenyewa]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil data sewa berdasarkan kontrakan
    public function getByKontrakan(int $idKontrakan): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_kontrakan = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idKontrakan]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil data sewa berdasarkan pengajuan
    public function getByPengajuan(int $idPengajuan): array|false
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_pengajuan = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idPengajuan]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Mengambil data sewa berdasarkan status
    public function getByStatus(string $status): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE status_kontrak = :status";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['status' => $status]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil kontrak yang masih aktif
    public function getKontrakAktif(int $idPenyewa): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_user_penyewa = :id
                AND status_kontrak = 'aktif'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idPenyewa]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Daftar kontrak untuk pemilik dibatasi ke unit miliknya.
    public function getAllForPemilik(int $idPemilik): array
    {
        $query = $this->db->prepare(
            'SELECT s.*, k.nama_unit, k.alamat AS alamat_unit,
                    u.nama AS nama_penyewa
             FROM sewa s
             JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
             LEFT JOIN users u ON u.id_user = s.id_user_penyewa
             WHERE k.id_user_pemilik = :owner_id
             ORDER BY s.id_kontrak_sewa DESC'
        );
        $query->execute(['owner_id' => $idPemilik]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Kontrak aktif penyewa beserta ringkasan unit.
    public function getKontrakAktifByPenyewa(int $idPenyewa): array
    {
        $query = $this->db->prepare(
            "SELECT s.*, k.nama_unit, k.alamat AS alamat_unit
             FROM sewa s
             JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
             WHERE s.id_user_penyewa = :tenant_id
               AND s.status_kontrak = 'aktif'
             ORDER BY s.id_kontrak_sewa DESC"
        );
        $query->execute(['tenant_id' => $idPenyewa]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Riwayat kontrak penyewa beserta informasi unit dan kontak pemilik.
    public function getAllPenyewa(int $idPenyewa): array
    {
        $query = $this->db->prepare(
            'SELECT s.*, k.nama_unit, k.alamat,
                    pemilik.nama AS nama_pemilik,
                    pemilik.no_hp AS hp_pemilik
             FROM sewa s
             JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
             LEFT JOIN users pemilik ON pemilik.id_user = k.id_user_pemilik
             WHERE s.id_user_penyewa = :tenant_id
             ORDER BY s.id_kontrak_sewa DESC'
        );
        $query->execute(['tenant_id' => $idPenyewa]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Detail kontrak hanya dipanggil setelah controller memeriksa hak akses.
    public function getDetailKontrakan(int $idKontrak): array|false
    {
        $query = $this->db->prepare(
            'SELECT s.*, k.nama_unit, k.alamat AS alamat_unit,
                    k.deskrip, k.fasilitas,
                    pemilik.nama AS nama_pemilik,
                    pemilik.no_hp AS no_hp_pemilik,
                    penyewa.nama AS nama_penyewa
             FROM sewa s
             JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
             LEFT JOIN users pemilik ON pemilik.id_user = k.id_user_pemilik
             LEFT JOIN users penyewa ON penyewa.id_user = s.id_user_penyewa
             WHERE s.id_kontrak_sewa = :contract_id
             LIMIT 1'
        );
        $query->execute(['contract_id' => $idKontrak]);

        return $query->fetch(PDO::FETCH_ASSOC);
    }

    // Mengubah status kontrak
    public function updateStatus(int $id, string $status): bool
    {
        $sql = "UPDATE {$this->table}
                SET status_kontrak = :status
                WHERE {$this->primary_key} = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'status' => $status,
            'id' => $id
        ]);
    }

    // Perpanjangan kontrak dan tagihan tambahannya disimpan dalam satu transaksi.
    // [PEMWEB] Kunci kontrak, buat periode tagihan tambahan, dan ubah tanggal akhir secara atomik.
    public function perpanjangKontrak(
        int $idKontrak,
        int $idPemilik,
        int $jumlahBulan,
        string $tanggalBerakhirSaatIni
    ): bool {
        if ($idKontrak < 1 || $idPemilik < 1 || $jumlahBulan < 1 || $jumlahBulan > 60
            || !$this->tanggalValid($tanggalBerakhirSaatIni)
        ) {
            return false;
        }

        try {
            $this->db->beginTransaction();
            $contractQuery = $this->db->prepare(
                'SELECT s.*, k.id_user_pemilik
                 FROM sewa s
                 JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
                 WHERE s.id_kontrak_sewa = :contract_id
                   AND k.id_user_pemilik = :owner_id
                 FOR UPDATE'
            );
            $contractQuery->execute([
                'contract_id' => $idKontrak,
                'owner_id' => $idPemilik,
            ]);
            $contract = $contractQuery->fetch(PDO::FETCH_ASSOC);

            if (!$contract || $contract['status_kontrak'] !== 'aktif'
                || $contract['tanggal_berakhir'] !== $tanggalBerakhirSaatIni
            ) {
                $this->db->rollBack();
                return false;
            }

            $pendingTermination = $this->db->prepare(
                "SELECT EXISTS (
                    SELECT 1 FROM pengakhiran_sewa
                    WHERE id_kontrak_sewa = :contract_id
                      AND status_pengakhiran = 'pending'
                )"
            );
            $pendingTermination->execute(['contract_id' => $idKontrak]);
            if ((bool) $pendingTermination->fetchColumn()) {
                $this->db->rollBack();
                return false;
            }

            $tanggalMulai = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                (string) $contract['tanggal_mulai']
            );
            $tanggalBerakhirLama = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                (string) $contract['tanggal_berakhir']
            );
            if ($tanggalMulai === false || $tanggalBerakhirLama === false) {
                $this->db->rollBack();
                return false;
            }

            $tanggalBerakhirBaru = $this->tambahBulan(
                            $tanggalBerakhirLama,
                            $jumlahBulan,
                            (int) $tanggalMulai->format('d')
                        );
            $dateBaru = $tanggalBerakhirBaru->format('Y-m-d');
            $tagihan = new Tagihan($this->db);
            foreach ($tagihan->getByKontrak($idKontrak) as $bill) {
                if ($bill['periode_mulai'] < $dateBaru
                    && $bill['periode_akhir'] >= $contract['tanggal_berakhir']
                ) {
                    $this->db->rollBack();
                    return false;
                }
            }

            foreach ($this->buatJadwalPerpanjangan(
                $tanggalBerakhirLama,
                $tanggalBerakhirBaru,
                $tanggalMulai,
                (float) $contract['harga_sewa']
            ) as $period) {
                if (!$tagihan->buatTagihan([
                    'id_kontrak_sewa' => $idKontrak,
                    'periode_mulai' => $period['mulai'],
                    'periode_akhir' => $period['akhir'],
                    'tanggal_jatuh_tempo' => $period['jatuh_tempo'],
                    'total_tagihan' => $period['nominal'],
                    'status_tagihan' => 'belum_bayar',
                ])) {
                    throw new RuntimeException('Tagihan perpanjangan gagal dibuat.');
                }
            }

            $updateContract = $this->db->prepare(
                "UPDATE sewa
                 SET tanggal_berakhir = :end_date
                 WHERE id_kontrak_sewa = :contract_id
                   AND status_kontrak = 'aktif'"
            );
            $updateContract->execute([
                'end_date' => $dateBaru,
                'contract_id' => $idKontrak,
            ]);
            if ($updateContract->rowCount() !== 1) {
                throw new RuntimeException('Tanggal kontrak gagal diperbarui.');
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

    // Pecah durasi tambahan pada batas bulan; bulan yang tidak penuh dihitung prorata.
    private function buatJadwalPerpanjangan(
        DateTimeImmutable $tanggalMulai,
        DateTimeImmutable $tanggalBerakhir,
        DateTimeImmutable $tanggalAcuan,
        float $hargaBulanan
    ): array {
        $jadwal = [];
        $periodeMulai = $tanggalMulai;
        $hariJatuhTempo = (int) $tanggalAcuan->format('d');

        while ($periodeMulai < $tanggalBerakhir) {
            $awalBulanBerikutnya = $periodeMulai->modify('first day of next month');
            $periodeBerikutnya = $awalBulanBerikutnya < $tanggalBerakhir
                ? $awalBulanBerikutnya
                : $tanggalBerakhir;
            $jumlahHari = (int) $periodeMulai->diff($periodeBerikutnya)->days;
            $jumlahHariDalamBulan = (int) $periodeMulai->format('t');
            $tanggalJatuhTempo = $periodeMulai->setDate(
                (int) $periodeMulai->format('Y'),
                (int) $periodeMulai->format('m'),
                min($hariJatuhTempo, $jumlahHariDalamBulan)
            );

            $jadwal[] = [
                'mulai' => $periodeMulai->format('Y-m-d'),
                'akhir' => $periodeBerikutnya->modify('-1 day')->format('Y-m-d'),
                'jatuh_tempo' => $tanggalJatuhTempo->format('Y-m-d'),
                'nominal' => round($hargaBulanan * $jumlahHari / $jumlahHariDalamBulan, 2),
            ];
            $periodeMulai = $periodeBerikutnya;
        }

        return $jadwal;
    }

    private function tambahBulan(
        DateTimeImmutable $tanggalAkhirLama,
        int $jumlahBulan,
        int $hariAcuan
    ): DateTimeImmutable {
        $bulanTujuan = $tanggalAkhirLama->modify('first day of this month')->modify('+' . $jumlahBulan . ' months');
        $hari = min($hariAcuan, (int) $bulanTujuan->format('t'));

        return $bulanTujuan->setDate(
            (int) $bulanTujuan->format('Y'),
            (int) $bulanTujuan->format('m'),
            $hari
        );
    }

    private function tanggalValid(string $tanggal): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);

        return $date !== false && $date->format('Y-m-d') === $tanggal;
    }

    // Menghapus data sewa
    public function deleteSewa(int $id): bool
    {
        return $this->delete($id);
    }
}