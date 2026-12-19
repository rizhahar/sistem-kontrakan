<?php

/** [PEMWEB] Menangani tampilan, CSRF, submit login/registrasi, dan pengalihan berbasis role. */
class AuthPageController
{
    private const DASHBOARD_BY_ROLE = [
        'pemilik' => 'pemilik/dashboard.php',
        'penyewa' => 'penyewa/dashboard.php',
    ];

    // [PEMWEB] Validasi halaman, siapkan session/CSRF, proses POST, lalu render view yang sesuai.
    public function show(string $page): void
    {
        if (!in_array($page, ['login', 'registrasi'], true)) {
            http_response_code(404);
            exit('Halaman tidak ditemukan.');
        }

        // Simpan unit dari CTA beranda agar pilihan tetap terbawa saat daftar atau login.
        $requestedUnitId = filter_var($_GET['unit_id'] ?? false, FILTER_VALIDATE_INT);
        if ($requestedUnitId !== false && $requestedUnitId > 0) {
            $_SESSION['pending_application_unit_id'] = $requestedUnitId;
        }

        $role = $_SESSION['user']['role'] ?? '';
        if (isset(self::DASHBOARD_BY_ROLE[$role])) {
            header('Location: ' . $this->dashboardUrlForRole($role));
            exit;
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $csrfToken = $_SESSION['csrf_token'];
        $errors = [];
        $pesan = '';

        if ($page === 'login' && isset($_SESSION['auth_success_message'])) {
            $pesan = (string) $_SESSION['auth_success_message'];
            unset($_SESSION['auth_success_message']);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $postedToken = $_POST['csrf_token'] ?? '';
            if (!is_string($postedToken) || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
                http_response_code(403);
                $errors[] = 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.';
            } else {
                $this->handlePost($page, $errors);
            }
        }

        if ($page === 'login') {
            $isLocalDevelopment = in_array(
                $_SERVER['REMOTE_ADDR'] ?? '',
                ['127.0.0.1', '::1'],
                true
            );
            require __DIR__ . '/../views/login.php';
            return;
        }

        require __DIR__ . '/../views/registrasi.php';
    }

    // Penyewa kembali ke form unit pilihan; role lain tetap menuju dashboard masing-masing.
    private function dashboardUrlForRole(string $role): string
    {
        $dashboardUrl = self::DASHBOARD_BY_ROLE[$role];
        $unitId = filter_var(
            $_SESSION['pending_application_unit_id'] ?? false,
            FILTER_VALIDATE_INT
        );
        unset($_SESSION['pending_application_unit_id']);

        if ($role === 'penyewa' && $unitId !== false && $unitId > 0) {
            return $dashboardUrl . '?tab=apply&unit_id=' . $unitId;
        }

        return $dashboardUrl;
    }

    // [PEMWEB] Hubungkan form dengan Authcontroller; pesan aman ditampilkan, detail error dicatat di log.
    private function handlePost(string $page, array &$errors): void
    {
        try {
            require_once __DIR__ . '/Authcontroller.php';
            require_once __DIR__ . '/../Config/Koneksi.php';
            $pdo = (new database())->connect();
            $auth = new Authcontroller($pdo);

            if ($page === 'login') {
                $berhasil = $auth->login(
                    (string) ($_POST['email'] ?? ''),
                    (string) ($_POST['pw'] ?? '')
                );
                $errors = $auth->getErrors();

                if (!$berhasil) {
                    return;
                }

                $role = $auth->currentUser()['role'] ?? '';
                if (isset(self::DASHBOARD_BY_ROLE[$role])) {
                    header('Location: ' . $this->dashboardUrlForRole($role));
                    exit;
                }

                $errors[] = 'Role akun tidak dikenali.';
                return;
            }

            $berhasil = $auth->register($_POST);
            $errors = $auth->getErrors();
            if ($berhasil) {
                // ID unit tetap di session sampai pengguna menyelesaikan login.
                $_SESSION['auth_success_message'] = 'Registrasi berhasil. Silakan login.';
                header('Location: index.php?page=login');
                exit;
            }
        } catch (Throwable $error) {
            error_log($error->getMessage());
            $errors[] = 'Permintaan belum berhasil. Silakan coba lagi.';
        }
    }
}
