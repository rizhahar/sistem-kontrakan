<?php

require_once __DIR__ . '/Base_model.php';

class Notifikasi extends Base_model
{
    protected string $table = 'notifikasi';
    protected string $primary_key = 'id_notifikasi';

    // Ambil notifikasi yang ditujukan ke user sesuai role-nya.
    public function getForUser(int $idUser, string $role): array
    {
        $kolomId = match ($role) {
            'pemilik' => 'id_user_pemilik',
            'penyewa' => 'id_user_penyewa',
            default => null,
        };

        if ($kolomId === null) {
            return [];
        }

        $query = $this->db->prepare(
            "SELECT id_notifikasi, judul, pesan, status_baca, tanggal_dibuat
             FROM {$this->table}
             WHERE {$kolomId} = :id_user
             ORDER BY id_notifikasi DESC"
        );
        $query->execute(['id_user' => $idUser]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
}
