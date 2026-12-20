<?php
// [PEMWEB][PBO] Endpoint logout: validasi POST dan CSRF sebelum controller mengakhiri session.
require_once __DIR__ . '/../Controller/Authcontroller.php';
$auth = new Authcontroller(); // Session dimulai oleh controller tanpa membuka koneksi database.

// [PEMWEB] Logout hanya boleh dipanggil melalui POST dengan token session yang cocok.
if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')
) {
    http_response_code(403);
    exit('Permintaan logout tidak valid.');
}

// Pemusnahan session dan cookie dikerjakan oleh Authcontroller::logout().
if (!$auth->logout()) {
    http_response_code(500);
    exit('Sesi tidak dapat diakhiri.');
}

// [PEMWEB] Setelah session berakhir, arahkan pengguna kembali ke halaman login.
header('Location: index.php?page=login');
exit;
