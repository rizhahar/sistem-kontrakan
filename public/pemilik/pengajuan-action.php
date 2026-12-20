<?php
// [PEMWEB] Endpoint POST pemilik untuk menyetujui atau menolak pengajuan sewa.
session_start();

// [PEMWEB] Aksi pengajuan hanya diproses melalui POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Endpoint ini hanya menerima POST.');
}

// [PEMWEB] Wajibkan session pemilik yang terautentikasi.
if (empty($_SESSION['user']['id_user'])) {
    header('Location: ../index.php?page=login');
    exit;
}

if (($_SESSION['user']['role'] ?? '') !== 'pemilik') {
    http_response_code(403);
    exit('Akses ditolak.');
}

// [PEMWEB] Validasi token CSRF sebelum meneruskan keputusan pengajuan.
$sessionToken = $_SESSION['csrf_token'] ?? '';
$postedToken = $_POST['csrf_token'] ?? '';
if (!is_string($sessionToken) || !is_string($postedToken)
    || $sessionToken === '' || !hash_equals($sessionToken, $postedToken)
) {
    http_response_code(403);
    exit('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
}

$action = $_POST['action'] ?? '';
if (!is_string($action)) {
    $action = '';
}

// [PBO] Controller memeriksa dan menjalankan keputusan terhadap pengajuan sewa.
try {
    require_once __DIR__ . '/../../Config/Koneksi.php';
    require_once __DIR__ . '/../../Controller/Pengajuansewacontroller.php';

    $pdo = (new database())->connect();
    $applicationController = new Pengajuansewacontroller($pdo);
    $idRaw = $_POST['id_pengajuan'] ?? null;
    $applicationId = is_scalar($idRaw) ? filter_var($idRaw, FILTER_VALIDATE_INT) : false;
    $applicationId = $applicationId === false ? 0 : $applicationId;
    $reason = $_POST['alasan_penolakan'] ?? '';

    $result = match ($action) {
        'approve_application' => $applicationController->setujui($applicationId),
        'reject_application' => $applicationController->tolak(
            $applicationId,
            is_string($reason) ? $reason : ''
        ),
        default => ['status' => false, 'pesan' => 'Aksi pengajuan tidak dikenal.'],
    };
} catch (Throwable $error) {
    error_log($error->getMessage());
    $result = ['status' => false, 'pesan' => 'Pengajuan belum berhasil diproses. Silakan coba lagi.'];
}

// [PEMWEB] Simpan hasil sementara, lalu redirect ke daftar pengajuan.
$_SESSION['owner_application_flash'] = (string) ($result['pesan'] ?? 'Pengajuan belum berhasil diproses.');
$_SESSION['owner_application_flash_type'] = !empty($result['status']) ? 'success' : 'error';
header('Location: dashboard.php?tab=applications');
exit;
