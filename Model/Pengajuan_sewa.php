<?php

require_once __DIR__ . '/Base_model.php';

class Pengajuan extends Base_model
{
    protected string $table      = 'pengajuan_sewa';
    protected string $primary_key = 'id_pengajuan';

    //daftar pengajuan untuk Pemilik
    public function getAllForPemilik(): array
    {
        $sql = "SELECT 
                    p.*,
                    u.nama AS nama_penyewa,
                    u.email AS email_penyewa,
                    u.no_hp AS no_hp_penyewa,
                    k.nama_unit,
                    k.alamat AS alamat_unit,
                    k.harga_sewa,
                    k.status_unit
                FROM {$this->table} p
                INNER JOIN users u ON p.id_user_penyewa = u.id_user
                INNER JOIN kontrakan k ON p.id_kontrakan = k.id_kontrakan
                ORDER BY p.id_pengajuan DESC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    //daftar pengajuan milik satu Penyewa
    public function getByPenyewa(int $idPenyewa): array
    {
        $sql = "SELECT 
                    p.*,
                    u.nama AS nama_penyewa,
                    k.nama_unit,
                    k.alamat AS alamat_unit,
                    k.harga_sewa
                FROM {$this->table} p
                INNER JOIN users u ON p.id_user_penyewa = u.id_user
                INNER JOIN kontrakan k ON p.id_kontrakan = k.id_kontrakan
                WHERE p.id_user_penyewa = :id_penyewa
                ORDER BY p.id_pengajuan DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_penyewa' => $idPenyewa]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDetailById(int $idPengajuan): array|false
    {
        $sql = "SELECT 
                    p.*,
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

    public function masihAdaPending(int $idPenyewa): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM {$this->table} 
                WHERE id_user_penyewa = :id_penyewa AND status_pengajuan = 'pending'"
        );
        $stmt->execute(['id_penyewa' => $idPenyewa]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function getSewaAktifPenyewa(int $idPenyewa): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM sewa WHERE id_user_penyewa = :id_penyewa AND status_kontrak = 'aktif' LIMIT 1"
        );
        $stmt->execute(['id_penyewa' => $idPenyewa]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    //membuat pengajuan baru (jenis: sewa_baru | pindah_unit | perpanjangan)
    public function buatPengajuan(array $data): int|false
    {
        return $this->insert([
            'id_user_penyewa'   => $data['id_user_penyewa'],
            'id_kontrakan'      => $data['id_kontrakan'],
            'jenis_pengajuan'   => $data['jenis_pengajuan'],
            'tanggal_mulai'     => $data['tanggal_mulai'],
            'durasi'            => (int) $data['durasi'],
            'status_pengajuan'  => 'pending',
            'alasan_penolakan'  => null,
            'tanggal_pengajuan' => date('Y-m-d'),
        ]);
    }

    //menolak pengajuan dengan alasan
    public function tolakPengajuan(int $idPengajuan, string $alasan): bool
    {
        return $this->update($idPengajuan, [
            'status_pengajuan' => 'tolak',
            'alasan_penolakan' => $alasan,
        ]);
    }

    //menyetujui pengajuan ('terima') + Otomatis kelola kontrak 'sewa', status 'kontrakan', dan buat 'tagihan'
    public function prosesTerimaPengajuan(array $pengajuan, array $unit, array $opsiTagihan): bool
    {
        try {
            $this->db->beginTransaction();

            $idPengajuan = (int) $pengajuan['id_pengajuan'];
            $idPenyewa   = (int) $pengajuan['id_user_penyewa'];
            $idUnit      = (int) $pengajuan['id_kontrakan'];
            $jenis       = $pengajuan['jenis_pengajuan'];
            $tglMulai    = $pengajuan['tanggal_mulai'];
            $durasiBulan = (int) $pengajuan['durasi'];
            $hargaSewa   = (float) $unit['harga_sewa'];

            $tglBerakhir = date('Y-m-d', strtotime("+{$durasiBulan} months", strtotime($tglMulai)));
            $jatuhTempo  = $opsiTagihan['tanggal_jatuh_tempo'] ?? date('Y-m-d', strtotime('+7 days', strtotime($tglMulai)));

            //update status pengajuan menjadi 'terima'
            $stmtPeng = $this->db->prepare(
                "UPDATE {$this->table} SET status_pengajuan = 'terima' WHERE id_pengajuan = :id"
            );
            $stmtPeng->execute(['id' => $idPengajuan]);

            // proses berdasarkan jenis pengajuan
            if ($jenis === 'perpanjangan') {
                $sewaAktif = $this->getSewaAktifPenyewa($idPenyewa);
                if (!$sewaAktif) {
                    throw new RuntimeException('Kontrak aktif tidak ditemukan untuk diperpanjang.');
                }

                //perpanjang tanggal_berakhir dari tanggal_berakhir kontrak lama
                $baseTanggal      = $sewaAktif['tanggal_berakhir'];
                $tglBerakhirBaru  = date('Y-m-d', strtotime("+{$durasiBulan} months", strtotime($baseTanggal)));
                $idKontrakSewa    = (int) $sewaAktif['id_kontrak_sewa'];

                $stmtPerpanjang = $this->db->prepare(
                    "UPDATE sewa 
                        SET tanggal_berakhir = :tgl_berakhir,
                        tanggal_jatuh_tempo = :jatuh_tempo
                        WHERE id_kontrak_sewa = :id_kontrak"
                );
                $stmtPerpanjang->execute([
                    'tgl_berakhir' => $tglBerakhirBaru,
                    'jatuh_tempo'  => $jatuhTempo,
                    'id_kontrak'   => $idKontrakSewa,
                ]);

                $periodeMulaiTagihan = $baseTanggal;
                $periodeAkhirTagihan = $tglBerakhirBaru;

            } else {
                //jika pindah_unit: tutup kontrak lama & bebaskan unit lama
                if ($jenis === 'pindah_unit') {
                    $sewaLama = $this->getSewaAktifPenyewa($idPenyewa);
                    if ($sewaLama) {
                        $stmtTutup = $this->db->prepare(
                            "UPDATE sewa SET status_kontrak = 'selesai', tanggal_berakhir = :tgl 
                                WHERE id_kontrak_sewa = :id_kontrak"
                        );
                        $stmtTutup->execute([
                            'tgl'        => $tglMulai,
                            'id_kontrak' => $sewaLama['id_kontrak_sewa'],
                        ]);

                        $stmtBebas = $this->db->prepare(
                            "UPDATE kontrakan SET status_unit = 'tersedia' WHERE id_kontrakan = :id_unit"
                        );
                        $stmtBebas->execute(['id_unit' => $sewaLama['id_kontrakan']]);
                    }
                }

                //buat kontrak sewa baru (berlaku untuk sewa_baru & pindah_unit)
                $stmtSewa = $this->db->prepare(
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
                $stmtSewa->execute([
                    'id_pengajuan'        => $idPengajuan,
                    'id_kontrakan'        => $idUnit,
                    'id_user_penyewa'     => $idPenyewa,
                    'tanggal_mulai'       => $tglMulai,
                    'tanggal_berakhir'    => $tglBerakhir,
                    'harga_sewa'          => $hargaSewa,
                    'metode_tagihan_awal' => $opsiTagihan['metode_tagihan_awal'] ?? 'bulanan',
                    'jadwal_tagihan'      => $opsiTagihan['jadwal_tagihan'] ?? 'bulanan',
                    'tanggal_jatuh_tempo' => $jatuhTempo,
                ]);

                $idKontrakSewa = (int) $this->db->lastInsertId();

                //ubah status unit tujuan menjadi 'terisi'
                $stmtUnit = $this->db->prepare(
                    "UPDATE kontrakan SET status_unit = 'terisi' WHERE id_kontrakan = :id_unit"
                );
                $stmtUnit->execute(['id_unit' => $idUnit]);

                $periodeMulaiTagihan = $tglMulai;
                $periodeAkhirTagihan = ($opsiTagihan['metode_tagihan_awal'] ?? 'bulanan') === 'lunas_awal'
                    ? $tglBerakhir
                    : date('Y-m-d', strtotime('+1 month', strtotime($tglMulai)));
            }

            //otomatis membuat tagihan
            $totalTagihan = (($opsiTagihan['metode_tagihan_awal'] ?? 'bulanan') === 'lunas_awal')
                ? ($hargaSewa * $durasiBulan)
                : $hargaSewa;

            $stmtTagihan = $this->db->prepare(
                "INSERT INTO tagihan (
                    id_kontrak_sewa, periode_mulai, periode_akhir,
                    tanggal_jatuh_tempo, total_tagihan, status_tagihan
                ) VALUES (
                    :id_kontrak_sewa, :periode_mulai, :periode_akhir,
                    :tanggal_jatuh_tempo, :total_tagihan, 'belum_bayar'
                )"
            );
            $stmtTagihan->execute([
                'id_kontrak_sewa'     => $idKontrakSewa,
                'periode_mulai'       => $periodeMulaiTagihan,
                'periode_akhir'       => $periodeAkhirTagihan,
                'tanggal_jatuh_tempo' => $jatuhTempo,
                'total_tagihan'       => $totalTagihan,
            ]);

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