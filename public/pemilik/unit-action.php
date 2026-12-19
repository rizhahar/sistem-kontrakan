<?php
// [PEMWEB] Endpoint POST pemilik untuk mengubah status ketersediaan unit.
session_start();

// [PEMWEB] Perubahan status unit hanya diterima melalui POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Endpoint ini hanya menerima POST.');
}

// [PEMWEB] Pastikan akun yang mengubah status adalah pemilik yang sudah login.
if (empty($_SESSION['user']['id_user'])) {
    header('Location: ../index.php?page=login');
    exit;
}

if (($_SESSION['user']['role'] ?? '') !== 'pemilik') {
    http_response_code(403);
    exit('Akses ditolak.');
}

// [PEMWEB] Validasi token CSRF sebelum memproses perubahan status.
$sessionToken = $_SESSION['csrf_token'] ?? '';
$postedToken = $_POST['csrf_token'] ?? '';
if (!is_string($sessionToken) || !is_string($postedToken)
    || $sessionToken === '' || !hash_equals($sessionToken, $postedToken)
) {
    http_response_code(403);
    exit('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
}

$action = $_POST['action'] ?? '';
if (!is_string($action) || $action !== 'unit_status') {
    $result = ['status' => false, 'pesan' => 'Aksi unit tidak dikenal.'];
} else {
    // [PBO] Controller memvalidasi kepemilikan unit dan aturan perubahan status.
    try {
        require_once __DIR__ . '/../../Config/Koneksi.php';
        require_once __DIR__ . '/../../Controller/Kontrakancontroller.php';

        $pdo = (new database())->connect();
        $unitController = new Kontrakancontroller($pdo);
        $unitIdRaw = $_POST['unit_id'] ?? null;
        $unitId = is_scalar($unitIdRaw) ? filter_var($unitIdRaw, FILTER_VALIDATE_INT) : false;
        $unitId = $unitId === false ? 0 : $unitId;
        $status = $_POST['status_unit'] ?? '';
        $updated = $unitController->changeStatus(
            $unitId,
            is_string($status) ? $status : ''
        );
        $result = $updated
            ? ['status' => true, 'pesan' => 'Status unit berhasil diperbarui.']
            : ['status' => false, 'pesan' => 'Status unit tidak dapat diubah. Unit yang sedang disewa dikelola melalui kontrak.'];
    } catch (Throwable $error) {
        error_log($error->getMessage());
        $result = ['status' => false, 'pesan' => 'Status unit belum berhasil diperbarui. Silakan coba lagi.'];
    }
}

// [PEMWEB] Simpan hasil sebagai flash message lalu kembali ke tab unit.
$_SESSION['owner_unit_flash'] = (string) ($result['pesan'] ?? 'Status unit belum berhasil diperbarui.');
$_SESSION['owner_unit_flash_type'] = !empty($result['status']) ? 'success' : 'error';
header('Location: dashboard.php?tab=units');
exit;
