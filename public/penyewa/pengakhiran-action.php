<?php
// [PEMWEB] Endpoint POST penyewa untuk mengajukan pengakhiran kontrak sewa.
session_start();

// [PEMWEB] Permintaan pengakhiran hanya diterima melalui POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Endpoint ini hanya menerima POST.');
}

// [PEMWEB] Pastikan penyewa sudah login sebelum mengajukan pengakhiran.
if (empty($_SESSION['user']['id_user'])) {
    header('Location: ../index.php?page=login');
    exit;
}

if (($_SESSION['user']['role'] ?? '') !== 'penyewa') {
    http_response_code(403);
    exit('Akses ditolak.');
}

// [PEMWEB] Validasi token CSRF sebelum memproses form pengakhiran.
$sessionToken = $_SESSION['csrf_token'] ?? '';
$postedToken = $_POST['csrf_token'] ?? '';
if (!is_string($sessionToken) || !is_string($postedToken)
    || $sessionToken === '' || !hash_equals($sessionToken, $postedToken)
) {
    http_response_code(403);
    exit('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
}

$action = $_POST['action'] ?? '';
if (!is_string($action) || $action !== 'request_termination') {
    $result = ['status' => false, 'pesan' => 'Aksi pengakhiran tidak dikenal.'];
} else {
    // [PBO] Controller menerapkan aturan domain dan menyimpan pengajuan pengakhiran.
    try {
        require_once __DIR__ . '/../../Config/Koneksi.php';
        require_once __DIR__ . '/../../Controller/Pengakhiransewacontroller.php';

        $pdo = (new database())->connect();
        $terminationController = new Pengakhiransewacontroller($pdo);
        $contractId = filter_var($_POST['id_kontrak_sewa'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $requestData = [
            'tanggal_rencana_keluar' => is_string($_POST['tanggal_rencana_keluar'] ?? null)
                ? $_POST['tanggal_rencana_keluar']
                : '',
            'alasan' => is_string($_POST['alasan'] ?? null)
                ? $_POST['alasan']
                : '',
        ];
        $result = $terminationController->ajukan($contractId, $requestData);
    } catch (Throwable $error) {
        error_log($error->getMessage());
        $result = ['status' => false, 'pesan' => 'Pengajuan pengakhiran belum berhasil diproses. Silakan coba lagi.'];
    }
}

// [PEMWEB] Simpan pesan hasil lalu redirect ke daftar kontrak penyewa.
$_SESSION['application_flash'] = (string) ($result['pesan'] ?? 'Pengajuan pengakhiran belum berhasil diproses.');
$_SESSION['application_flash_type'] = !empty($result['status']) ? 'success' : 'error';
header('Location: dashboard.php?tab=contracts');
exit;
