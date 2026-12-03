<?php

require_once __DIR__ . '/Base_model.php';

class Notifikasi extends Base_model
{
    protected string $table      = 'notifikasi';
    protected string $primary_key = 'id_notifikasi';

    // Mengirim notifikasi baru (keterangan: 'untuk_pemilik' atau 'untuk_penyewa' / kategori modul)
    public function kirimNotifikasi(array $data): int|false
    {
        return $this->insert([
            'id_user_pemilik' => $data['id_user_pemilik'],
            'id_user_penyewa' => $data['id_user_penyewa'],
            'judul'           => $data['judul'],
            'pesan'           => $data['pesan'],
            'keterangan'      => $data['keterangan'],
            'status_baca'     => 'belum_dibaca',
            'tanggal_dibuat'  => date('Y-m-d'),
        ]);
    }

    // Daftar notifikasi untuk Pemilik
    public function getByPemilik(int $idPemilik): array
    {
        $sql = "SELECT n.*, u.nama AS nama_penyewa
                FROM {$this->table} n
                LEFT JOIN users u ON n.id_user_penyewa = u.id_user
                WHERE n.id_user_pemilik = :id_pemilik
                AND n.keterangan LIKE 'pemilik:%'
                ORDER BY n.id_notifikasi DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_pemilik' => $idPemilik]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Daftar notifikasi untuk Penyewa
    public function getByPenyewa(int $idPenyewa): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_user_penyewa = :id_penyewa
                AND keterangan LIKE 'penyewa:%'
                ORDER BY id_notifikasi DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_penyewa' => $idPenyewa]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function hitungBelumDibaca(int $idUser, string $role): int
    {
        $kolom = ($role === 'pemilik') ? 'id_user_pemilik' : 'id_user_penyewa';
        $prefix = ($role === 'pemilik') ? 'pemilik:%' : 'penyewa:%';

        $sql = "SELECT COUNT(*) FROM {$this->table}
                WHERE {$kolom} = :id_user 
                AND keterangan LIKE :prefix
                AND status_baca = 'belum_dibaca'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id_user' => $idUser,
            'prefix'  => $prefix,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function tandaiSudahDibaca(int $idNotifikasi): bool
    {
        return $this->update($idNotifikasi, ['status_baca' => 'sudah_dibaca']);
    }

    public function tandaiSemuaSudahDibaca(int $idUser, string $role): bool
    {
        $kolom  = ($role === 'pemilik') ? 'id_user_pemilik' : 'id_user_penyewa';
        $prefix = ($role === 'pemilik') ? 'pemilik:%' : 'penyewa:%';

        $sql = "UPDATE {$this->table}
                SET status_baca = 'sudah_dibaca'
                WHERE {$kolom} = :id_user AND keterangan LIKE :prefix";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id_user' => $idUser,
            'prefix'  => $prefix,
        ]);
    }
}