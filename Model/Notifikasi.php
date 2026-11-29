
<?php

require_once __DIR__ . '/Base_model.php';

class Notifikasi extends Base_model
{
    protected string $table = 'notifikasi';
    protected string $primary_key = 'id_notifikasi';

    // Membuat notifikasi
    public function createNotifikasi(array $data): bool
    {
        return $this->insert($data);
    }

    // Mengambil semua notifikasi berdasarkan user
    public function getByUser(int $idUser): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_user = :id
                ORDER BY id_notifikasi DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idUser]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil notifikasi yang belum dibaca
    public function getUnread(int $idUser): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_user = :id
                AND status_baca = 'belum_dibaca'
                ORDER BY id_notifikasi DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idUser]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Menghitung notifikasi yang belum dibaca
    public function countUnread(int $idUser): int
    {
        $sql = "SELECT COUNT(*) FROM {$this->table}
                WHERE id_user = :id
                AND status_baca = 'belum_dibaca'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idUser]);

        return (int) $stmt->fetchColumn();
    }

    // Mengubah status notifikasi menjadi dibaca
    public function markAsRead(int $id): bool
    {
        $sql = "UPDATE {$this->table}
                SET status_baca = 'dibaca'
                WHERE {$this->primary_key} = :id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    // Menghapus notifikasi
    public function deleteNotifikasi(int $id): bool
    {
        return $this->delete($id);
    }
}