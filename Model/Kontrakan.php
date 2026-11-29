
<?php

require_once __DIR__ . '/Base_model.php';

class Kontrakan extends Base_model
{
    protected string $table = 'kontrakan';
    protected string $primary_key = 'id_kontrakan';


    // Menambahkan kontrakan
    public function createKontrakan(array $data): bool
    {
        return $this->insert($data);
    }


    //update kontrakan
    public function updateKontrakan(int $id, array $data): bool
    {
        $allowed = ['nama_unit', 'alamat', 'harga', 'deskripsi'];
        $data = array_intersect_key($data, array_flip($allowed));

        if(empty($data)){
            return false;
        }

        $setKolom = [];
        foreach (array_keys($data) as $kolom){
            $setKolom[] = "{$kolom} = :{$kolom}";
        }

        $setString = implode(', ', $setKolom);

        $sql = "UPDATE {$this->table} SET {$setString} WHERE id_kontrakan = :id";

        $data['id'] = $id;
        $stmt = $this->db->prepare($sql);

        return $stmt->execute($data);
    }

    public function getByPemilik(int $idPemilik): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE id_user = :id_pemilik";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_pemilik' => $idPemilik]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil kontrakan berdasarkan status
    public function getByStatus(string $status): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE status_unit = :status";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['status' => $status]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mencari kontrakan berdasarkan nama
    public function searchByName(string $nama): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE nama_unit LIKE :nama";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'nama' => "%{$nama}%"
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil kontrakan berdasarkan rentang harga
    public function getByHarga(float $min, float $max): array {

        $sql = "SELECT * FROM {$this->table}
                WHERE harga_sewa BETWEEN :min AND :max";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'min' => $min,
            'max' => $max
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Mengubah status kontrakan
    public function updateStatus(int $id, string $status): bool {

        $sql = "UPDATE {$this->table}
                SET status_unit = :status
                WHERE {$this->primary_key} = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'status' => $status,
            'id' => $id
        ]);
    }

    // Mengecek apakah unit kontrakan ini sedang disewa aktif oleh penyewa tertentu
    public function isDitempatiPenyewa(int $idKontrakan, int $idPenyewa): bool
    {
        $sql = "SELECT 1 FROM sewa 
                WHERE id_kontrakan = :id_kontrakan 
                AND id_user_penyewa = :id_penyewa 
                AND status_sewa = 'aktif' LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id_kontrakan' => $idKontrakan,
            'id_penyewa'   => $idPenyewa
        ]);

        return $stmt->fetchColumn() !== false;
    }


    // Menghapus kontrakan
    public function deleteKontrakan(int $id): bool
    {
        return $this->delete($id);
    }
}
