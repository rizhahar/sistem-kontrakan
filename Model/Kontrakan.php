<?php

require_once __DIR__ . './Base_model.php';

class Kontrakan extends Base_model
{
    protected string $table = 'kontrakan';
    protected string $primary_key = 'id_kontrakan';

    //untuk dasboard pemilik menampilkan semua unit kontrakan serta nama penyewa aktif
    public function getAllWithPenyewa(): array
    {
        $query = "SELECT k.*, u.nama AS nama_penyewa_aktif, s.id_kontrak_sewa
                    FROM {$this->table} k LEFT JOIN sewa s ON k.id_kontrakan = s.id_kontrakan AND s.status_sewa = 'aktif
                    LEFT JOIN users u ON s.id_user_penyewa = u.id_user ORDER BY k.id_kontrakan DESC";

        $stmt = $this->db->prepare($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    //daftar seluruh unit kontrakan yang tersedia untuk penyewa
    public function getUnitTersedia(): array
    {
        $query = "SELECT id_kontrakan, id_user_pemilik, nama_unit, alamat, deskrip, harga_sewa, fasilitas, status_unit
                    FROM {$this->table} WHERE status_unit = 'tersedia' ORDER BY harga_sewa ASC";

        $stmt = $this->db->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    //mencari unit kontrakan berdasarkan kata kunci (nama unit, alamat, fasilitas, atau deskrip)
    public function searchUnit(string $keyword, bool $tersedia = true): array
    {
        $query = "SELECT * FROM {$this->table} WHERE (nama_unit LIKE :kw OR alamat LIKE :kw OR deskrip LIKE :kw)";

        if($tersedia){
            $query .="AND status_unit = 'tersedia'";
        }
        $query .="ORDER BY id_kontrakan DESC";

        $stmt = $this->db->prepare($query);
        $stmt->execute(['kw' => '%'. $keyword .'%']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    //menambahkan unit baru
    public function createUnit(array $data): int|false
    {
        return $this->insert([
            'id_user_pemilik' => $data['id_user_pemilik'],
            'nama_unit'       => $data['nama_unit'],
            'alamat'          => $data['alamat'],
            'deskrip'         => $data['deskrip'],
            'harga_sewa'      => $data['harga_sewa'],
            'fasilitas'       => $data['fasilitas'],
            'status_unit'     => $data['status_unit'] ?? 'tersedia',
        ]);
    }

    //untuk rubah data kontrakan
    public function updateUnit(int $idKontrakan, array $data): bool
    {
        return $this->update($idKontrakan, [
            'nama_unit'   => $data['nama_unit'],
            'alamat'      => $data['alamat'],
            'deskrip'     => $data['deskrip'],
            'harga_sewa'  => $data['harga_sewa'],
            'fasilitas'   => $data['fasilitas'],
            'status_unit' => $data['status_unit'],
        ]);
    }

    //untuk rubah status unit kontrakan
    public function updateStatusUnit(int $idKontrakan, string $statusUnit): bool
    {
        return $this->update($idKontrakan, ['status_unit' => $statusUnit]);
    }

    // Mencegah hapus unit yang sedang terikat kontrak aktif atau riwayat pengajuan
    public function bisaDihapus(int $idKontrakan): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM sewa WHERE id_kontrakan = :id AND status_kontrak = 'aktif'");
        $stmt->execute(['id' => $idKontrakan]);
        return (int) $stmt->fetchColumn() === 0;
    }
}