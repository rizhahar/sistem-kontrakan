<?php

require_once __DIR__ . '/Base_model.php';

/** [PBO][PEMWEB] Model akun dengan atribut privat, autentikasi password, dan operasi profil. */
class User extends Base_model
{
    protected string $table = 'users';
    protected string $primary_key = 'id_user';
    private ?int $id_user = null;
    private string $nama = '';
    private string $email = '';
    private string $no_hp = '';
    private string $storedPassword = '';
    private string $role = '';


    public function findByEmail(string $email): ?self
    {
        $query = $this->db->prepare(
            'SELECT id_user, nama, email, no_hp, pw, role
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $query->execute(['email' => $email]);
        $row = $query->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $user = new self($this->db);
        $user->id_user = (int) $row['id_user'];
        $user->nama = (string) ($row['nama'] ?? '');
        $user->email = (string) ($row['email'] ?? '');
        $user->no_hp = (string) ($row['no_hp'] ?? '');
        $user->storedPassword = (string) ($row['pw'] ?? '');
        $user->role = (string) ($row['role'] ?? '');

        return $user;
    }

    public function getByRole(string $role): array
    {
        $query = $this->db->prepare(
            'SELECT id_user, nama, email, no_hp, role
             FROM users
             WHERE role = :role
             ORDER BY nama'
        );
        $query->execute(['role' => $role]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateProfile(int $id, array $data): bool
    {
        $nama = trim((string) ($data['nama'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $noHp = trim((string) ($data['no_hp'] ?? ''));

        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($nama) > 100 || strlen($email) > 100 || strlen($noHp) > 15
        ) {
            return false;
        }

        $duplicate = $this->db->prepare(
            'SELECT 1 FROM users WHERE email = :email AND id_user <> :id_user LIMIT 1'
        );
        $duplicate->execute(['email' => $email, 'id_user' => $id]);
        if ($duplicate->fetchColumn()) {
            return false;
        }

        $query = $this->db->prepare(
            'UPDATE users SET nama = :nama, email = :email, no_hp = :no_hp
             WHERE id_user = :id_user'
        );
        $query->execute([
            'nama' => $nama,
            'email' => $email,
            'no_hp' => $noHp,
            'id_user' => $id,
        ]);

        return $query->rowCount() > 0 || $this->getById($id) !== false;
    }

    public function tunggakanAtauSewa(int $id, string $role): bool
    {
        if ($role === 'penyewa') {
            $query = $this->db->prepare(
                "SELECT
                    EXISTS (
                        SELECT 1 FROM sewa
                        WHERE id_user_penyewa = :tenant_contract_id
                          AND status_kontrak IN ('aktif', 'pengajuan_berhenti')
                    ) OR EXISTS (
                        SELECT 1 FROM tagihan t
                        JOIN sewa s ON s.id_kontrak_sewa = t.id_kontrak_sewa
                        WHERE s.id_user_penyewa = :tenant_bill_id
                          AND t.status_tagihan IN ('menunggak', 'belum_bayar')
                    )"
            );
            $query->execute([
                'tenant_contract_id' => $id,
                'tenant_bill_id' => $id,
            ]);
        } elseif ($role === 'pemilik') {
            $query = $this->db->prepare(
                "SELECT
                    EXISTS (
                        SELECT 1 FROM sewa s
                        JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
                        WHERE k.id_user_pemilik = :owner_contract_id
                          AND s.status_kontrak IN ('aktif', 'pengajuan_berhenti')
                    ) OR EXISTS (
                        SELECT 1 FROM tagihan t
                        JOIN sewa s ON s.id_kontrak_sewa = t.id_kontrak_sewa
                        JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
                        WHERE k.id_user_pemilik = :owner_bill_id
                          AND t.status_tagihan IN ('menunggak', 'belum_bayar')
                    )"
            );
            $query->execute([
                'owner_contract_id' => $id,
                'owner_bill_id' => $id,
            ]);
        } else {
            return true;
        }

        return (bool) $query->fetchColumn();
    }

    public function deleteUser(int $id): bool
    {
        $query = $this->db->prepare('DELETE FROM users WHERE id_user = :id_user');
        $query->execute(['id_user' => $id]);

        return $query->rowCount() === 1;
    }

    public function createUser(array $data): int
    {
        $query = $this->db->prepare(
            'INSERT INTO users (nama, email, no_hp, pw, role)
             VALUES (:nama, :email, :no_hp, :pw, :role)'
        );
        $query->execute([
            'nama' => $data['nama'],
            'email' => $data['email'],
            'no_hp' => $data['no_hp'],
            'pw' => password_hash((string) $data['pw'], PASSWORD_DEFAULT),
            'role' => $data['role'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    // [PEMWEB] Verifikasi hash modern dan migrasikan akun lama/algoritma usang setelah login sukses.
    public function verifyPassword(string $password): bool
    {
        $passwordInfo = password_get_info($this->storedPassword);
        $isHashed = !empty($passwordInfo['algo']);

        if ($isHashed) {
            if (!password_verify($password, $this->storedPassword)) {
                return false;
            }

            if (!password_needs_rehash($this->storedPassword, PASSWORD_DEFAULT)) {
                return true;
            }
        } elseif ($this->storedPassword === '' || !hash_equals($this->storedPassword, $password)) {
            return false;
        }

        // Upgrade password akun lama yang plaintext atau memakai algoritma lama.
        $this->updatePassword($password);
        return true;
    }

    // Hash password sebelum disimpan; field hash tetap privat dan tidak masuk data session.
    public function updatePassword(string $password): void
    {
        if ($this->id_user === null) {
            throw new RuntimeException('ID pengguna tidak tersedia untuk memperbarui password.');
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $query = $this->db->prepare(
            'UPDATE users SET pw = :password WHERE id_user = :id_user'
        );
        $query->execute([
            'password' => $passwordHash,
            'id_user' => $this->id_user,
        ]);
        $this->storedPassword = $passwordHash;
    }

    /** Data identitas minimum yang disimpan setelah login berhasil. */
    public function toSessionData(): array
    {
        return [
            'id_user' => $this->id_user,
            'nama' => $this->nama,
            'email' => $this->email,
            'no_hp' => $this->no_hp,
            'role' => $this->role,
        ];
    }

    /** Aksesor nama untuk keperluan email reset password. */
    public function getNama(): string
    {
        return $this->nama;
    }

    // Simpan token & batas waktu kedaluwarsa
    public function simpanResetToken(string $email, string $token, string $expired): bool
    {
        $sql = "UPDATE {$this->table} 
                SET reset_token = :token, reset_expired = :expired 
                WHERE email = :email";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'token'   => $token,
            'expired' => $expired,
            'email'   => $email,
        ]);
    }

    // Ambil user berdasarkan token yang masih berlaku (belum kedaluwarsa)
    public function getByResetToken(string $token): array|false
    {
        $sql = "SELECT * FROM {$this->table} 
                WHERE reset_token = :token 
                AND reset_expired > NOW() 
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['token' => $token]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Simpan password baru (hash) & kosongkan token agar link tidak bisa dipakai ulang
    public function resetPasswordDenganToken(int $idUser, string $passwordBaru): bool
    {
        $sql = "UPDATE {$this->table} 
                SET pw = :pw, reset_token = NULL, reset_expired = NULL 
                WHERE id_user = :id_user";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'pw'      => password_hash($passwordBaru, PASSWORD_DEFAULT),
            'id_user' => $idUser,
        ]);
    }
}