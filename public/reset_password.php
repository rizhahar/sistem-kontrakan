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

$token = is_string($_POST['token'] ?? null) ? trim($_POST['token'])
    : (is_string($_GET['token'] ?? null) ? trim($_GET['token']) : '');

$valid = $auth->cekTokenReset($token);
$pesan = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($postedToken) || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
        http_response_code(403);
        $pesan = ['status' => false, 'pesan' => 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.'];
    } else {
        $passwordBaru = (string) ($_POST['password_baru'] ?? '');
        $konfirmasi   = (string) ($_POST['konfirmasi'] ?? '');
        $pesan = $auth->prosesResetPassword($token, $passwordBaru, $konfirmasi);
        if (!empty($pesan['status'])) {
            $valid = false; // token sudah dipakai, sembunyikan form
        }
    }
}

require __DIR__ . '/../views/reset_password.php';
