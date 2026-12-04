<?php

class AuthPageController
{
    private const DASHBOARD_BY_ROLE = [
        'pemilik' => 'pemilik/dashboard.php',
        'penyewa' => 'penyewa/dashboard.php',
    ];

    public function show(string $page): void
    {
        if (!in_array($page, ['login', 'registrasi'], true)) {
            http_response_code(404);
            exit('Halaman tidak ditemukan.');
        }

        $role = $_SESSION['user']['role'] ?? '';
        if (isset(self::DASHBOARD_BY_ROLE[$role])) {
            header('Location: ' . self::DASHBOARD_BY_ROLE[$role]);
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
                    header('Location: ' . self::DASHBOARD_BY_ROLE[$role]);
                    exit;
                }

                $errors[] = 'Role akun tidak dikenali.';
                return;
            }

            $berhasil = $auth->register($_POST);
            $errors = $auth->getErrors();
            if ($berhasil) {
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
