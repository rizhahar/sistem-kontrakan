<?php

require_once __DIR__ . './Base_model.php';

class User extends Base_model
{
    protected string $table = 'users';
    protected string $primary_key = 'id_user';

    //mengambil berdasarkan email
    public function getByEmail(string $email): array|false
    {
        $query = ("SELECT * FROM {$this->table} WHERE email = :email LIMIT 1");

        $stmt = $this->db->prepare($query);
        $stmt->execute(['email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    //mengambil data pemilik
    public function getPemilik(): array|false
    {
        $query = "SELECT id_user, nama, email, no_hp, role FROM {$this->table} WHERE role = 'pemilik' LIMIT 1 ";

        $stmt = $this->db->prepare($query);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    //menampilkan daftar seluruh penyewa beserta unit kontrakan dan 
    public function getDaftarPenyewaDenganUnit(): array
    {
        $query = "SELECT u.id_user, u.nama, u.email, u.no_hp, k.id_kontrakan, k.nama_unit AS unit_ditempati, s.id_kontrak_sewa,
                    CASE WHEN s.id_kontrak_sewa IS NOT NULL THEN 'aktif ELSE 'tidak aktif' END AS status_penyewa
                    FROM {$this->table} u LEFT JOIN sewa s ON s.id_kontrakan = k.id_kontrakan
                    WHERE u.role = 'penyewa' ORDER BY u.id_user DESC";

        $stmt = $this->db->prepare($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    //fungsi untuk registrasi penyewa
    public function registerPenyewa(array $data): int|false
    {
        return $this->insert([
            'nama' => $data['nama'],
            'email' => $data['email'],
            'no_hp' => $data['no_hp'],
            'pw' => password_hash($data['pw'], PASSWORD_DEFAULT),
            'role' => 'penyewa',
        ]);
    }

    //update profile user
    public function updateProfile(int $idUser, array $data): bool
    {
        return $this->update($idUser, [
            'nama' => $data['nama'],
            'email' => $data['email'],
            'no_hp' => $data['no_hp']
        ]);
    }

    //update pw user
    public function updatePassword(int $idUser, string $passwordBaru): bool
    {
        return $this->update($idUser, [
            'pw' => password_hash($passwordBaru, PASSWORD_DEFAULT)
        ]);
    }

    //fungsi untuk mengecek penyewa memiliki kontrak aktif atau punya tunggakan
    public function masihPunyaTunggakanAtauKontrak(int $idUser): bool
    {
        //mengecek apakah user status kontrak aktif atau tidak
        $queryKontrak = "SELECT COUNT(*) FROM sewa
                            WHERE id_user_penyewa = :id_user AND status_kontrak = 'aktif'";

        $stmt1 = $this->db->prepare($queryKontrak);
        $stmt1->execute(['id_user' => $idUser]);
        if ((int) $stmt1->fetchColumn() > 0){
            return true;
        }

        //mengecek apakah penyewa memiliki tunggakan
        $queryTagihan = "SELECT COUNT(*) FROM tagihan t INNER JOIN sewa s ON t.id_kontrak_sewa = s.id_kontrak_sewa
                            WHERE s.id_user_penyewa = :id_user AND t.status_tagihan IN ('belum bayar', 'menunggak')";

        $stmt2 = $this->db->prepare($queryTagihan);
        $stmt2->execute(['id_user' => $idUser]);

        return (int) $stmt2->fetchColumn() > 0;
    }

    public function deleteUser(int $idUser): bool
    {
        return $this->delete($idUser);
    }
}