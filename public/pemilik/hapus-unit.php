<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Endpoint ini hanya menerima POST.');
}

if (empty($_SESSION['user']['id_user'])) {
    header('Location: ../index.php?page=login');
    exit;
}

if (($_SESSION['user']['role'] ?? '') !== 'pemilik') {
    http_response_code(403);
    exit('Akses ditolak.');
}

$sessionToken = $_SESSION['csrf_token'] ?? '';
$postedToken = $_POST['csrf_token'] ?? '';
if (!is_string($sessionToken) || !is_string($postedToken)
    || $sessionToken === '' || !hash_equals($sessionToken, $postedToken)
) {
    http_response_code(403);
    exit('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
}

$action = $_POST['action'] ?? '';
if (!is_string($action) || $action !== 'unit_delete') {
    $result = ['status' => false, 'pesan' => 'Aksi unit tidak dikenal.'];
} else {
    try {
        require_once __DIR__ . '/../../Config/Koneksi.php';
        require_once __DIR__ . '/../../Controller/Kontrakancontroller.php';

        $pdo = (new database())->connect();
        $unitController = new Kontrakancontroller($pdo);
        $unitId = filter_var($_POST['unit_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $result = $unitController->delete($unitId);
    } catch (Throwable $error) {
        error_log($error->getMessage());
        $result = ['status' => false, 'pesan' => 'Unit belum berhasil dihapus. Silakan coba lagi.'];
    }
}

$_SESSION['owner_unit_flash'] = (string) ($result['pesan'] ?? 'Unit belum berhasil diproses.');
$_SESSION['owner_unit_flash_type'] = !empty($result['status']) ? 'success' : 'error';
header('Location: dashboard.php?tab=units');
exit;
