<?php

require_once __DIR__ . '/../Model/User.php';
require_once __DIR__ . '/../Model/AuthTrait.php';

/** [PEMWEB] Menangani baca/perubahan profil dan penghapusan akun milik pengguna aktif. */
class Usercontroller
{
    use AuthTrait;

    private User $user;

    public function __construct(?PDO $pdo = null)
    {
        $this->startSession();
        $this->user = new User($pdo);
    }

    // Ambil profil akun yang sedang login tanpa membocorkan password.
    public function detail(): array|false
    {
        if (!$this->isLogin()) {
            return false;
        }

        $profile = $this->user->getById($this->currentUserId());
        if ($profile !== false) {
            unset($profile['pw']);
        }

        return $profile;
    }

    // Ubah profil milik akun yang sedang login, bukan ID dari form.
    public function updateProfile(array $data): array
    {
        if (!$this->isLogin()) {
            return ['status' => false, 'pesan' => 'Silakan login ulang.'];
        }

        $profile = [
            'nama' => is_string($data['nama'] ?? null) ? trim($data['nama']) : '',
            'email' => is_string($data['email'] ?? null) ? trim($data['email']) : '',
            'no_hp' => is_string($data['no_hp'] ?? null) ? trim($data['no_hp']) : '',
        ];

        if (!$this->user->updateProfile($this->currentUserId(), $profile)) {
            return [
                'status' => false,
                'pesan' => 'Profil tidak berubah. Periksa data dan pastikan email belum digunakan.',
            ];
        }

        // Sinkronkan session agar nama di dashboard langsung ikut berubah.
        $_SESSION['user'] = array_merge($_SESSION['user'], $profile);

        return ['status' => true, 'pesan' => 'Profil berhasil diperbarui.'];
    }

    // Hapus akun sendiri setelah password dan kewajiban sewa diverifikasi.
    // [PEMWEB] Konfirmasi password dan kewajiban sewa dilakukan sebelum penghapusan akun sendiri.
    public function deleteAccount(string $password): array
    {
        if (!$this->isLogin()) {
            return ['status' => false, 'pesan' => 'Silakan login ulang.'];
        }

        $userId = $this->currentUserId();
        $sessionUser = $this->getUserSession();
        $role = (string) ($sessionUser['role'] ?? '');
        $email = (string) ($sessionUser['email'] ?? '');

        if (!in_array($role, ['pemilik', 'penyewa'], true)) {
            return ['status' => false, 'pesan' => 'Jenis akun tidak dapat dihapus melalui fitur ini.'];
        }

        if ($password === '') {
            return ['status' => false, 'pesan' => 'Masukkan password untuk mengonfirmasi penghapusan akun.'];
        }

        $account = $this->user->findByEmail($email);
        if ($account === null || !$account->verifyPassword($password)) {
            return ['status' => false, 'pesan' => 'Password tidak sesuai.'];
        }

        try {
            if ($this->user->tunggakanAtauSewa($userId, $role)) {
                return [
                    'status' => false,
                    'pesan' => 'Akun tidak dapat dihapus selama masih ada kontrak aktif atau tagihan belum dibayar.',
                ];
            }

            if (!$this->user->deleteUser($userId)) {
                return ['status' => false, 'pesan' => 'Akun tidak berhasil dihapus.'];
            }
        } catch (PDOException $error) {
            error_log($error->getMessage());
            return [
                'status' => false,
                'pesan' => 'Akun masih terkait dengan data lain dan tidak dapat dihapus.',
            ];
        }

        $_SESSION = [
            'auth_success_message' => 'Akun berhasil dihapus.',
        ];
        session_regenerate_id(true);

        return ['status' => true, 'pesan' => 'Akun berhasil dihapus.'];
    }
}
