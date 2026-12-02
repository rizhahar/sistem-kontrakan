<?php

require_once __DIR__ . './Base_model.php';

class Sewa extends Base_model
{
    protected string $table = 'sewa';
    protected string $primary_key = 'id_kontrak_sewa';

    //daftar semua kontrak sewa untuk pemilik
    public function getAllForPemilik(): array
    {
        $query = "SELECT S.*, u.nama AS nama_penyewa, u.no_hp AS no_hp_penyewa, k.nama_unit, k.alamat AS alamat_unit, p.jenis_pengajuan, p.durasi,
                    FROM {$this->table} s INNER JOIN users u ON s.id_user_penyewa = u.id_user INNER JOIN kontrakan k ON s.id_kontrakan = k.id_kontrakan
                    INNER JOIN pengajuan_sewa p ON s.id_pengajuan = p.id_pengajuan ORDER BY s.id_kontrak_sewa DESC";

        $stmt = $this->db->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    //detail 1 kontrak sewa lengkap
    public function getDetailKontrakan(int $idKontrakSewa): array
    {
        $query = "SELECT s.*, u.nama AS nama_penyewa, u.email AS email_penyewa, u.no_hp AS no_hp_penyewa, k.nama_unit, k.alamat AS alamat_unit,
                    k.fasilitas, k.deskrip, p.jenis_pengajuan, p.durasi FROM {$this->table} s INNER JOIN users u ON id_user_penyewa = u.id_user
                    INNER JOIN kontrakan k ON s.id_kontrakan = k.id_kontrakan INNER JOIN pengajuan_sewa p ON s.id_pengajuan = p.id_pengajuan 
                    WHERE s.id_kontrak_sewa = :id LIMIT 1";

        $stmt = $this->db->prepare($query);
        $stmt->execute(['id' => $idKontrakSewa]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    //menampilkan menu kontrak milik penyewa sendiri
    public function getKontrakAktifByPenyewa(int $idPenyewa): array|false
    {
        $query = "SELECT s.*, k.nama_unit, k.alamat AS alamat_unit, k.fasilitas, k.deskrip, p.durasi
                    FROM {$this->table} s INNER JOIN kontrakan k ON s.id_kontrakan = k.id_kontrakan
                    INNER JOIN pengajuan_sewa p ON s.id_pengajuan = p.id_pengajuan WHERE s.id_user_penyewa = :id_penyewa
                    AND s.status_kontrak = 'aktif' ORDER BY s.id_kontrak_sewa DESC LIMIT 1";

        $stmt = $this->db->prepare($query);
        $stmt->execute(['id_penyewa' =>$idPenyewa]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    //riwayat semua kontrak sewa milik penyewa
    public function getAllPenyewa(int $idPenyewa): array
    {
        $query = "SELECT s.*, k.nama_unit, k.alamat AS alamat_unit, p.durasi FROM {$this->table} s 
                    INNER JOIN kontrakan k ON s.id_kontrakan = k.id_kontrakan
                    INNER JOIN pengajuan_sewa p ON s.id_pengajuan = p.id_pengajuan
                    WHERE s.id_user_penyewa = :id_penyewa
                    ORDER BY s.id_kontrak_sewa DESC";

        $stmt = $this->db->prepare($query);
        $stmt->execute(['id_penyewa' => $idPenyewa]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function perpanjangKontrak(int $idKontrakSewa, string $tanggalBerakhirBaru, string $tanggalJatuhTempoBaru): bool
    {
        return $this->update($idKontrakSewa, [
            'tanggal_berakhir' => $tanggalBerakhirBaru,
            'tanggal_jatuh_tempo' => $tanggalJatuhTempoBaru
        ]);
    }

    public function tutupKontrak(int $idKontrakSewa, string $tanggalBerakhir): bool
    {
        return $this->update($idKontrakSewa, [
            'tanggal_berakhir' => $tanggalBerakhir,
            'status_kontrak' => 'selesai'
        ]);
    }
}