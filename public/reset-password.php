<?php
// Halaman ini hanya untuk testing lokal. Jangan gunakan di server publik.
$remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remoteAddress, ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit('Halaman tidak ditemukan.');
}

session_start();

require_once __DIR__ . '/../Controller/Authcontroller.php';
require_once __DIR__ . '/../Config/Koneksi.php';

$pdo = (new database())->connect();
$auth = new Authcontroller($pdo);
$errors = [];
$pesan = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')
    ) {
        http_response_code(403);
        $errors[] = 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $hasil = $auth->resetPasswordUntukTesting($_POST);
        $errors = $hasil['errors'];
        $pesan = $hasil['message'] ?? '';
    }
}

$csrfToken = htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8');
require __DIR__ . '/../views/reset-password.php';
