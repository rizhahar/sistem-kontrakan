<?php
// [PEMWEB] Endpoint POST penyewa untuk membuat pengajuan sewa baru atau membatalkan pengajuan.
session_start();

// [PEMWEB] Pengajuan dan pembatalan hanya diproses melalui POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Endpoint ini hanya menerima POST.');
}

// [PEMWEB] Pastikan penyewa sudah login sebelum mengubah pengajuan.
if (empty($_SESSION['user']['id_user'])) {
    header('Location: ../index.php?page=login');
    exit;
}

if (($_SESSION['user']['role'] ?? '') !== 'penyewa') {
    http_response_code(403);
    exit('Akses ditolak.');
}

// [PEMWEB] Periksa token CSRF sebelum meneruskan form pengajuan.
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

// [PBO] Controller menjalankan pembuatan/pembatalan pengajuan beserta aturan domainnya.
try {
    require_once __DIR__ . '/../../Config/Koneksi.php';
    require_once __DIR__ . '/../../Controller/Pengajuansewacontroller.php';

    $pdo = (new database())->connect();
    $applicationController = new Pengajuansewacontroller($pdo);
    $applicationIdRaw = $_POST['id_pengajuan'] ?? null;
    $applicationId = is_scalar($applicationIdRaw)
        ? filter_var($applicationIdRaw, FILTER_VALIDATE_INT)
        : false;
    $applicationId = $applicationId === false ? 0 : $applicationId;

    if ($action === 'create_application') {
        $applicationData = [
            'id_kontrakan' => is_scalar($_POST['id_kontrakan'] ?? null)
                ? (string) $_POST['id_kontrakan']
                : '',
            'jenis_pengajuan' => is_string($_POST['jenis_pengajuan'] ?? null)
                ? $_POST['jenis_pengajuan']
                : '',
            'tanggal_mulai' => is_string($_POST['tanggal_mulai'] ?? null)
                ? $_POST['tanggal_mulai']
                : '',
            'durasi' => is_scalar($_POST['durasi'] ?? null)
                ? (string) $_POST['durasi']
                : '',
        ];
        $result = $applicationController->bPengajuan($applicationData);
    } elseif ($action === 'cancel_application') {
        $result = $applicationController->batalkan($applicationId);
    } else {
        $result = ['status' => false, 'pesan' => 'Aksi pengajuan tidak dikenal.'];
    }
} catch (Throwable $error) {
    error_log($error->getMessage());
    $result = ['status' => false, 'pesan' => 'Pengajuan belum berhasil diproses. Silakan coba lagi.'];
}

// [PEMWEB] Simpan hasil sebagai flash message untuk ditampilkan sesudah redirect.
$_SESSION['application_flash'] = (string) ($result['pesan'] ?? 'Pengajuan belum berhasil diproses.');
$_SESSION['application_flash_type'] = !empty($result['status']) ? 'success' : 'error';

// [PEMWEB] Saat validasi gagal, simpan input agar form create dapat diisi ulang; selain itu arahkan ke daftar.
if ($action === 'create_application' && empty($result['status'])) {
    $_SESSION['application_form_values'] = [
        'unit_id' => is_scalar($_POST['id_kontrakan'] ?? null) ? (string) $_POST['id_kontrakan'] : '',
        'start_date' => is_string($_POST['tanggal_mulai'] ?? null) ? $_POST['tanggal_mulai'] : '',
        'duration' => is_scalar($_POST['durasi'] ?? null) ? (string) $_POST['durasi'] : '6',
    ];
    header('Location: dashboard.php?tab=apply');
} elseif ($action === 'create_application' || $action === 'cancel_application') {
    unset($_SESSION['application_form_values']);
    header('Location: dashboard.php?tab=applications');
} else {
    header('Location: dashboard.php?tab=applications');
}

exit;
