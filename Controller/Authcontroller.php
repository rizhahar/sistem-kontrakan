<?php

require_once __DIR__ . '/../Model/User.php';
require_once __DIR__ . '/../Model/AuthTrait.php';
require_once __DIR__ . '/../Helper/Mailer.php';

/** [PEMWEB] Mengatur validasi registrasi, autentikasi, session, dan logout melalui model User. */
class Authcontroller
{
    use AuthTrait;

    private ?User $user = null;
    private ?PDO $pdo;
    private array $errors = [];

    public function __construct(?PDO $pdo = null)
    {
        $this->startSession();
        $this->pdo = $pdo;
        if ($pdo !== null) {
            $this->user = new User($pdo);
        }
    }

    // Model user dibuat saat dibutuhkan agar logout tidak bergantung pada database.
    private function userModel(): User
    {
        return $this->user ??= new User($this->pdo);
    }

    // [PEMWEB] Validasi input dan kebijakan password sebelum membuat akun penyewa melalui model.
    public function register(array $data): bool
    {
        $this->errors = [];
        $nama = trim((string) ($data['nama'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $noHp = trim((string) ($data['no_hp'] ?? ''));
        $password = (string) ($data['pw'] ?? '');
        $konfirmasi = (string) ($data['konfirmasi_pw'] ?? '');

        if ($nama === '' || $email === '' || $noHp === '' || $password === '') {
            $this->errors[] = 'Semua kolom wajib diisi.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = 'Format email tidak valid.';
        }
        if (strlen($nama) > 100 || strlen($email) > 100 || strlen($noHp) > 15) {
            $this->errors[] = 'Nama, email, atau nomor HP melebihi batas karakter.';
        }
        if ($password !== '') {
            if (strlen($password) < 8
                || !preg_match('/[a-z]/', $password)
                || !preg_match('/[A-Z]/', $password)
                || !preg_match('/[0-9]/', $password)
                || !preg_match('/[^A-Za-z0-9]/', $password)
                || preg_match('/\s/u', $password)
            ) {
                $this->errors[] = 'Password harus minimal 8 karakter, terdiri dari huruf besar-kecil, angka, simbol, dan tanpa spasi.';
            }
        }
        if ($password !== $konfirmasi) {
            $this->errors[] = 'Konfirmasi password tidak sama.';
        }
        if ($this->errors) {
            return false;
        }

        if ($this->userModel()->findByEmail($email) !== null) {
            $this->errors[] = 'Email sudah terdaftar.';
            return false;
        }

        // Registrasi publik hanya membuat akun penyewa.
        $this->userModel()->createUser([
            'nama' => $nama,
            'email' => $email,
            'no_hp' => $noHp,
            'pw' => $password,
            'role' => 'penyewa',
        ]);

        return true;
    }

    // Khusus halaman reset password lokal untuk akun demo.
    public function resetPasswordUntukTesting(array $data): array
    {
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['new_pw'] ?? '');
        $confirmation = (string) ($data['confirm_pw'] ?? '');
        $errors = [];

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if ($password === '' || $password !== $confirmation) {
            $errors[] = 'Password baru dan konfirmasi harus sama.';
        }
        // [PEMWEB] Samakan validasi server dengan registrasi agar pola browser tidak bisa dilewati.
        if (strlen($password) < 8
            || strlen($password) > 255
            || !preg_match('/[a-z]/', $password)
            || !preg_match('/[A-Z]/', $password)
            || !preg_match('/[0-9]/', $password)
            || !preg_match('/[^A-Za-z0-9]/', $password)
            || preg_match('/\\s/u', $password)
        ) {
            $errors[] = 'Password harus minimal 8 karakter, terdiri dari huruf besar-kecil, angka, simbol, dan tanpa spasi.';
        }

        if ($errors) {
            return ['errors' => $errors, 'message' => ''];
        }

        $user = $this->userModel()->findByEmail($email);
        if ($user === null) {
            return ['errors' => ['Akun dengan email tersebut tidak ditemukan.'], 'message' => ''];
        }

        $user->updatePassword($password);
        return ['errors' => [], 'message' => 'Password berhasil direset. Silakan login.'];
    }

    // [PEMWEB] Verifikasi kredensial, batasi role yang diterima, lalu buat session baru.
    public function login(string $email, string $pw): bool
    {
        $this->errors = [];
        $email = trim($email);

        if ($email === '' || $pw === '') {
            $this->errors[] = 'Email dan password wajib diisi.';
            return false;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = 'Format email tidak valid.';
            return false;
        }

        $user = $this->userModel()->findByEmail($email);
        if ($user === null || !$user->verifyPassword($pw)) {
            $this->errors[] = 'Email atau password salah.';
            return false;
        }

        $sessionUser = $user->toSessionData();
        if (!in_array($sessionUser['role'] ?? '', ['pemilik', 'penyewa'], true)) {
            $this->errors[] = 'Role akun tidak dikenali.';
            return false;
        }

        $this->createSession($sessionUser);
        return true;
    }

    public function logout(): bool
    {
        // Hapus cookie session juga supaya browser tidak mengirim ID session lama.
        if (session_status() === PHP_SESSION_ACTIVE && ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        return $this->destroySession();
    }

    public function checkRole(string $role): bool
    {
        return $this->hasRole($role);
    }

    public function currentUser(): array
    {
        // Hanya kembalikan session dengan role yang memang didukung aplikasi.
        if (!$this->checkRole('pemilik') && !$this->checkRole('penyewa')) {
            return [];
        }

        return $this->getUserSession();
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    // 1. Memproses permintaan lupa password (kirim link ke email)
    public function requestResetPassword(string $email): array
    {
        $email = trim($email);

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['status' => false, 'pesan' => 'Masukkan alamat email yang valid.'];
        }

        $user = $this->user->findByEmail($email);
        if ($user === null) {
            return ['status' => false, 'pesan' => 'Email tidak terdaftar di sistem.'];
        }

        // Buat token acak aman & berlaku 15 menit.
        // Gunakan waktu MySQL supaya perbandingan dengan NOW() konsisten
        // meski timezone PHP berbeda dengan database.
        $token   = bin2hex(random_bytes(32));
        $expired = $this->pdo->query('SELECT DATE_ADD(NOW(), INTERVAL 15 MINUTE)')->fetchColumn();

        if (!$this->user->simpanResetToken($email, $token, $expired)) {
            return ['status' => false, 'pesan' => 'Gagal menyimpan token reset password.'];
        }

        // Otomatis menyesuaikan protokol (https/http), domain, dan path aplikasi.
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $domain   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        $linkReset = "{$protocol}://{$domain}{$basePath}/reset_password.php?token=" . urlencode($token);

        if (Mailer::kirimLinkReset($email, $user->getNama(), $linkReset)) {
            return ['status' => true, 'pesan' => 'Link reset password telah dikirim ke email Anda. Silakan cek kotak masuk atau folder spam.'];
        }

        return ['status' => false, 'pesan' => 'Gagal mengirim email reset. Periksa konfigurasi SMTP hosting.'];
    }

    // 2. Memverifikasi token masih valid atau tidak (dipakai di reset_password.php)
    public function cekTokenReset(string $token): array|false
    {
        $token = trim($token);
        if (empty($token)) {
            return false;
        }

        return $this->user->getByResetToken($token);
    }

    // 3. Memproses penyimpanan password baru
    public function prosesResetPassword(string $token, string $passwordBaru, string $konfirmasi): array
    {
        if ($passwordBaru !== $konfirmasi) {
            return ['status' => false, 'pesan' => 'Konfirmasi password tidak cocok.'];
        }

        // Samakan aturan password dengan registrasi.
        if (strlen($passwordBaru) < 8
            || strlen($passwordBaru) > 255
            || !preg_match('/[a-z]/', $passwordBaru)
            || !preg_match('/[A-Z]/', $passwordBaru)
            || !preg_match('/[0-9]/', $passwordBaru)
            || !preg_match('/[^A-Za-z0-9]/', $passwordBaru)
            || preg_match('/\s/u', $passwordBaru)
        ) {
            return ['status' => false, 'pesan' => 'Password harus minimal 8 karakter, terdiri dari huruf besar-kecil, angka, simbol, dan tanpa spasi.'];
        }

        $user = $this->user->getByResetToken($token);
        if (!$user) {
            return ['status' => false, 'pesan' => 'Link reset tidak valid atau sudah kedaluwarsa.'];
        }

        if ($this->user->resetPasswordDenganToken((int) $user['id_user'], $passwordBaru)) {
            return ['status' => true, 'pesan' => 'Password berhasil diubah. Silakan login dengan password baru Anda.'];
        }

        return ['status' => false, 'pesan' => 'Gagal memperbarui password.'];
    }
}