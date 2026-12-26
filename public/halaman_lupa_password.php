<?php
session_start();

require_once __DIR__ . '/../Config/Koneksi.php';
require_once __DIR__ . '/../Controller/Authcontroller.php';

$pdo  = (new database())->connect();
$auth = new Authcontroller($pdo);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$pesan = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($postedToken) || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
        http_response_code(403);
        $pesan = ['status' => false, 'pesan' => 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.'];
    } else {
        $email = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
        $pesan = $auth->requestResetPassword($email);
    }
}

require __DIR__ . '/../views/halaman_lupa_password.php';
