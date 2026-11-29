
<?php

require_once __DIR__ . '/Base_model.php';

class User extends Base_model
{
    protected string $table = 'users';
    protected string $primary_key = 'id_user';


    // Membuat akun user
    public function createUser(array $data): bool
    {
        if (!isset($data['pw'])) {
            return false;
        }

        $data['pw'] = password_hash($data['pw'], PASSWORD_DEFAULT);

        return $this->insert($data);
    }


    // Mencari user berdasarkan email
    public function getByEmail(string $email): array|false
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE email = :email LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Mengambil user berdasarkan role
    public function getByRole(string $role): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE role = :role";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['role' => $role]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengecek email
    public function emailExists(string $email): bool
    {
        $sql = "SELECT 1 FROM {$this->table}
                WHERE email = :email LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email]);

        return $stmt->fetchColumn() !== false;
    }


    // Memverifikasi password
    public function verifyPassword(string $password, string $hash): bool 
    {
        return password_verify($password, $hash);
    }


    // Memeriksa login user
    public function loginUser(string $email, string $password): array|false 
    {
        $user = $this->getByEmail($email);

        if (!$user) {
            return false;
        }

        if (!$this->verifyPassword($password, $user['pw'])) {
            return false;
        }

        // Menghilangkan password sebelum data dikembalikan
        unset($user['pw']);

        return $user;
    }

    
    // Mengubah password
    public function updatePassword(int $id, string $password): bool 
    {
        $password = password_hash($password, PASSWORD_DEFAULT);

        return $this->update($id, ['pw' => $password]);
    }

    // Mengubah profil user
    public function updateProfile(int $id, array $data): bool {

        // Password diubah melalui updatePassword()
        unset($data['pw']);

        return $this->update($id, $data);
    }

    //cek penyewa apakah punya tunggakan atau tidak
    public function tunggakanAtauSewa(int $id, string $role = 'penyewa'): bool
    {
        if ($role !== 'penyewa') {
            return false;
        }

        $sql = "SELECT 1 FROM sewa
                WHERE id_penyewa = :id
                AND status IN ('aktif', 'menunggak')
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetchColumn() !== false;
    }

    // Menghapus user
    public function deleteUser(int $id): bool
    {
        return $this->delete($id);
    }
}
