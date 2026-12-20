<?php
// [PEMWEB] Endpoint POST pemilik untuk memperpanjang kontrak atau menyetujui/menolak pengakhiran.
session_start();

// [PEMWEB] Tolak metode selain POST untuk semua perubahan kontrak.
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

// [PEMWEB] Lindungi aksi perubahan kontrak dengan pemeriksaan token CSRF.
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

// [PBO] Controller menangani aturan perpanjangan kontrak dan keputusan pengakhiran.
try {
    require_once __DIR__ . '/../../Config/Koneksi.php';
    require_once __DIR__ . '/../../Controller/Sewacontroller.php';
    require_once __DIR__ . '/../../Controller/Pengakhiransewacontroller.php';

    $pdo = (new database())->connect();
    $leaseController = new Sewacontroller($pdo);
    $terminationController = new Pengakhiransewacontroller($pdo);

    $result = match ($action) {
        'extend_contract' => $leaseController->perpanjang(
            filter_var($_POST['id_kontrak_sewa'] ?? null, FILTER_VALIDATE_INT) ?: 0,
            filter_var($_POST['jumlah_bulan'] ?? null, FILTER_VALIDATE_INT) ?: 0,
            is_string($_POST['tanggal_berakhir_sebelumnya'] ?? null)
                ? $_POST['tanggal_berakhir_sebelumnya']
                : ''
        ),
        'approve_termination' => $terminationController->setujui(
            filter_var($_POST['id_pengakhiran'] ?? null, FILTER_VALIDATE_INT) ?: 0,
            is_string($_POST['catatan_pemilik'] ?? null)
                ? $_POST['catatan_pemilik']
                : ''
        ),
        'reject_termination' => $terminationController->tolak(
            filter_var($_POST['id_pengakhiran'] ?? null, FILTER_VALIDATE_INT) ?: 0,
            is_string($_POST['catatan_pemilik'] ?? null)
                ? $_POST['catatan_pemilik']
                : ''
        ),
        default => ['status' => false, 'pesan' => 'Aksi kontrak tidak dikenal.'],
    };
} catch (Throwable $error) {
    error_log($error->getMessage());
    $result = ['status' => false, 'pesan' => 'Aksi kontrak belum berhasil diproses. Silakan coba lagi.'];
}

// [PEMWEB] Simpan status aksi untuk ditampilkan setelah redirect ke daftar kontrak.
$_SESSION['owner_application_flash'] = (string) ($result['pesan'] ?? 'Aksi kontrak belum berhasil diproses.');
$_SESSION['owner_application_flash_type'] = !empty($result['status']) ? 'success' : 'error';
header('Location: dashboard.php?tab=contracts');
exit;
