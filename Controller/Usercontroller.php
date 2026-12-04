<?php

require_once __DIR__ . '/../Model/User.php';
require_once __DIR__ . '/../Model/AuthTrait.php';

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
}
