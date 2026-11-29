
<?php

require_once __DIR__ . '/Base_model.php';

class PengajuanSewa extends Base_model
{
    protected string $table = 'pengajuan_sewa';
    protected string $primary_key = 'id_pengajuan';


    //membuat pengajuan sewa
    public function createPengajuan(array $data): bool
    {
        return $this->insert($data);
    }


    //mengambil daftar riwayat pengajuan milik penyewa tertentu beserta detail unit kontrakannya
    public function getByPenyewa(int $idPenyewa): array
    {
        $sql = "SELECT p.*, k.nama_unit, k.alamat, k.harga_sewa
                FROM {$this->table} p
                INNER JOIN kontrakan k ON p.id_kontrakan = k.id_kontrakan
                WHERE p.id_user_penyewa = :id_penyewa
                ORDER BY p.id_pengajuan DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_penyewa' => $idPenyewa]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    //mengambil pengajuan berdasarkan kontrakan
    public function getByKontrakan(int $id): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_kontrakan = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    //mengambil pengajuan berdasarkan status
    public function getByStatus(string $status): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE status_pengajuan = :status";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['status' => $status]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    //mengubah status pengajuan
    public function updateStatus(int $id, string $status): bool {

        $sql = "UPDATE {$this->table}
                SET status_pengajuan = :status
                WHERE {$this->primary_key} = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'status' => $status,
            'id' => $id
        ]);
    }

    //menolak pengajuan beserta alasannya
    public function tolakPengajuan(int $id, string $alasan): bool {

        $sql = "UPDATE {$this->table}
                SET status_pengajuan = :status,
                    alasan_penolakan = :alasan
                WHERE {$this->primary_key} = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'status' => 'ditolak',
            'alasan' => $alasan,
            'id' => $id
        ]);
    }

    //mengambil data sewa aktif penyewa
    public function getSewaAktifPenyewa(int $idPenyewa): array|false
    {
        $sql = "SELECT * FROM sewa 
                WHERE id_user_penyewa = :id_penyewa 
                AND status_kontrak = 'aktif' LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_penyewa' => $idPenyewa]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    //mengecek penyewa masih memiliki pengajuan yang belum diputuskan
    public function pengajuanPending(int $id): bool
    {
        $sql = "SELECT 1 FROM {$this->table}
                WHERE id_user_penyewa = :id_penyewa
                AND status_pengajuan = 'pending' LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_penyewa' => $id]);

        return $stmt->fetchColumn() !== false;
    }

    //mengambil detail lengkap 1 pengajuan beserta data penyewa dan unit kontrakan
    public function getDetailById(int $idPengajuan): array|false
    {
        $sql = "SELECT p.*,
                    u.nama AS nama_penyewa,
                    u.email AS email_penyewa,
                    u.no_hp AS no_hp_penyewa,
                    k.id_user_pemilik,
                    k.nama_unit,
                    k.alamat AS alamat_unit,
                    k.harga_sewa,
                    k.status_unit
                FROM {$this->table} p
                INNER JOIN users u ON p.id_user_penyewa = u.id_user
                INNER JOIN kontrakan k ON p.id_kontrakan = k.id_kontrakan
                WHERE p.id_pengajuan = :id_pengajuan
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_pengajuan' => $idPengajuan]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    //proses setujui pengajuan
    public function prosesSetujuiPengajuan(array $pengajuan, array $unit, array $opsiTagihan): bool
    {
        try {
            $this->db->beginTransaction();

            $idPengajuan = (int) $pengajuan['id_pengajuan'];
            $idPenyewa   = (int) $pengajuan['id_user_penyewa'];
            $idUnitBaru  = (int) $pengajuan['id_kontrakan'];
            $tglMulai    = $pengajuan['tanggal_mulai'];
            $durasiBulan = (int) $pengajuan['durasi'];

            // Hitung tanggal berakhir berdasarkan durasi bulan
            $tglBerakhir = date('Y-m-d', strtotime("+{$durasiBulan} months", strtotime($tglMulai)));

            // A. Jika pindah unit: tutup kontrak lama & kosongkan unit lama
            if ($pengajuan['jenis_pengajuan'] === 'pindah_unit') {
                $sewaLama = $this->getSewaAktifPenyewa($idPenyewa);

                if ($sewaLama) {
                    $stmtTutupSewa = $this->db->prepare(
                        "UPDATE sewa 
                        SET status_kontrak = 'selesai', tanggal_berakhir = :tgl_berakhir 
                        WHERE id_kontrak_sewa = :id_kontrak_sewa"
                    );
                    $stmtTutupSewa->execute([
                        'tgl_berakhir'    => $tglMulai,
                        'id_kontrak_sewa' => $sewaLama['id_kontrak_sewa']
                    ]);

                    $stmtUnitLama = $this->db->prepare(
                        "UPDATE kontrakan SET status_unit = 'tersedia' WHERE id_kontrakan = :id_unit_lama"
                    );
                    $stmtUnitLama->execute(['id_unit_lama' => $sewaLama['id_kontrakan']]);
                }
            }

            // B. Update status pengajuan menjadi 'disetujui'
            $stmtPengajuan = $this->db->prepare(
                "UPDATE {$this->table} SET status_pengajuan = 'disetujui' WHERE id_pengajuan = :id"
            );
            $stmtPengajuan->execute(['id' => $idPengajuan]);

            // C. Insert kontrak baru ke tabel 'sewa'
            $stmtSewaBaru = $this->db->prepare(
                "INSERT INTO sewa (
                    id_pengajuan, id_kontrakan, id_user_penyewa, 
                    tanggal_mulai, tanggal_berakhir, harga_sewa, 
                    metode_tagihan_awal, jadwal_tagihan, tanggal_jatuh_tempo, status_kontrak
                ) VALUES (
                    :id_pengajuan, :id_kontrakan, :id_user_penyewa, 
                    :tanggal_mulai, :tanggal_berakhir, :harga_sewa, 
                    :metode_tagihan_awal, :jadwal_tagihan, :tanggal_jatuh_tempo, 'aktif'
                )"
            );
            $stmtSewaBaru->execute([
                'id_pengajuan'        => $idPengajuan,
                'id_kontrakan'        => $idUnitBaru,
                'id_user_penyewa'     => $idPenyewa,
                'tanggal_mulai'       => $tglMulai,
                'tanggal_berakhir'    => $tglBerakhir,
                'harga_sewa'          => $unit['harga_sewa'],
                'metode_tagihan_awal' => $opsiTagihan['metode_tagihan_awal'],
                'jadwal_tagihan'      => $opsiTagihan['jadwal_tagihan'],
                'tanggal_jatuh_tempo' => $opsiTagihan['tanggal_jatuh_tempo'],
            ]);

            // D. Update status kontrakan tujuan menjadi 'terisi'
            $stmtUnitBaru = $this->db->prepare(
                "UPDATE kontrakan SET status_unit = 'terisi' WHERE id_kontrakan = :id_unit_baru"
            );
            $stmtUnitBaru->execute(['id_unit_baru' => $idUnitBaru]);

            $this->db->commit();
            return true;

        } catch (PDOException $e) {
            $this->db->rollBack();
            return false;
        }
    }


    // Menghapus pengajuan
    public function deletePengajuan(int $idPengajuan): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE id_pengajuan = :id_pengajuan";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id_pengajuan' => $idPengajuan]);
    }
}