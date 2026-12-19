<?php
// [PEMWEB] Rute lokal untuk formulir reset password pengujian; jangan gunakan di server publik.
$remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remoteAddress, ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit('Halaman tidak ditemukan.');
}

// [PEMWEB] Session menyimpan token CSRF dan hasil validasi form.
session_start();

// [PBO] Proses penggantian password didelegasikan ke controller autentikasi.
require_once __DIR__ . '/../Controller/Authcontroller.php';
require_once __DIR__ . '/../Config/Koneksi.php';

$pdo = (new database())->connect();
$auth = new Authcontroller($pdo);
$errors = [];
$pesan = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// [PEMWEB] GET menampilkan form; POST memeriksa token lalu menjalankan reset pengujian.
$postedToken = $_POST['csrf_token'] ?? '';
$emailValue = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (
        empty($_SESSION['csrf_token']) ||
        !is_string($postedToken) ||
        !hash_equals($_SESSION['csrf_token'], $postedToken)
    ) {
        http_response_code(403);
        $errors[] = 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $hasil = $auth->resetPasswordUntukTesting($_POST);
        $errors = $hasil['errors'];
        $pesan = $hasil['message'] ?? '';
    }
}

// [PEMWEB] Escape token untuk form, lalu render halaman hasil/form reset.
$csrfToken = htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8');
require __DIR__ . '/../views/reset-password.php';
