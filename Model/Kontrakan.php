<?php

require_once __DIR__ . '/Base_model.php';

class Kontrakan extends Base_model
{
    protected string $table = 'kontrakan';
    protected string $primary_key = 'id_kontrakan';

    // Insert unit baru; Base_model membangun INSERT dari field yang diberikan.
    public function createKontrakan(array $data): bool
    {
        return $this->insert($data);
    }

    // Ubah field yang diizinkan, dengan syarat unit milik pemilik aktif.
    public function updateKontrakan(int $id, int $idPemilik, array $data): bool
    {
        $allowed = ['nama_unit', 'alamat', 'deskrip', 'harga_sewa', 'fasilitas'];
        $data = array_intersect_key($data, array_flip($allowed));
        if ($data === []) {
            return false;
        }

        $assignments = [];
        foreach (array_keys($data) as $column) {
            $assignments[] = "{$column} = :{$column}";
        }

        $query = $this->db->prepare(
            'UPDATE kontrakan SET ' . implode(', ', $assignments) .
            ' WHERE id_kontrakan = :unit_id AND id_user_pemilik = :owner_id'
        );
        $data['unit_id'] = $id;
        $data['owner_id'] = $idPemilik;

        $query->execute($data);
        return $query->rowCount() === 1;
    }

    // Data ini dipakai untuk daftar unit di dashboard pemilik.
    public function getByPemilik(int $idPemilik): array
    {
        $query = $this->db->prepare(
            'SELECT * FROM kontrakan WHERE id_user_pemilik = :owner_id ORDER BY id_kontrakan DESC'
        );
        $query->execute(['owner_id' => $idPemilik]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByStatus(string $status): array
    {
        $query = $this->db->prepare(
            'SELECT * FROM kontrakan WHERE status_unit = :status ORDER BY nama_unit'
        );
        $query->execute(['status' => $status]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function searchByName(string $name): array
    {
        $query = $this->db->prepare(
            'SELECT * FROM kontrakan WHERE nama_unit LIKE :name ORDER BY nama_unit'
        );
        $query->execute(['name' => '%' . $name . '%']);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByHarga(float $min, float $max): array
    {
        $query = $this->db->prepare(
            'SELECT * FROM kontrakan WHERE harga_sewa BETWEEN :min AND :max ORDER BY harga_sewa'
        );
        $query->execute(['min' => $min, 'max' => $max]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Cegah status unit yang sudah disewa diubah manual dari dashboard.
    public function updateStatus(int $id, int $idPemilik, string $status): bool
    {
        $query = $this->db->prepare(
            "UPDATE kontrakan SET status_unit = :status
             WHERE id_kontrakan = :unit_id
               AND id_user_pemilik = :owner_id
               AND status_unit <> 'disewa'"
        );

        $query->execute([
            'status' => $status,
            'unit_id' => $id,
            'owner_id' => $idPemilik,
        ]);
        return $query->rowCount() === 1;
    }

    // Cek kontrak aktif yang memakai unit tertentu.
    public function isDitempatiPenyewa(int $idKontrakan, int $idPenyewa): bool
    {
        $query = $this->db->prepare(
            "SELECT 1 FROM sewa
             WHERE id_kontrakan = :unit_id
               AND id_user_penyewa = :tenant_id
               AND status_kontrak = 'aktif'
             LIMIT 1"
        );
        $query->execute(['unit_id' => $idKontrakan, 'tenant_id' => $idPenyewa]);

        return $query->fetchColumn() !== false;
    }

    public function deleteKontrakan(int $id): bool
    {
        return $this->delete($id);
    }
}
