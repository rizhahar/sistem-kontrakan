<?php
// [PEMWEB] Endpoint POST pemilik untuk menandai satu notifikasi sebagai sudah dibaca.
session_start();

// [PEMWEB] Endpoint perubahan status notifikasi hanya menerima POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Endpoint ini hanya menerima POST.');
}

// [PEMWEB] Pastikan pemilik sudah login sebelum mengubah status notifikasi.
if (empty($_SESSION['user']['id_user'])) {
    header('Location: ../index.php?page=login');
    exit;
}

if (($_SESSION['user']['role'] ?? '') !== 'pemilik') {
    http_response_code(403);
    exit('Akses ditolak.');
}

// [PEMWEB] Periksa token CSRF sebelum menjalankan aksi dari form.
$sessionToken = $_SESSION['csrf_token'] ?? '';
$postedToken = $_POST['csrf_token'] ?? '';
if (!is_string($sessionToken) || !is_string($postedToken)
    || $sessionToken === '' || !hash_equals($sessionToken, $postedToken)
) {
    http_response_code(403);
    exit('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
}

$action = $_POST['action'] ?? '';
if (!is_string($action) || $action !== 'mark_notification_read') {
    $result = ['status' => false, 'pesan' => 'Aksi notifikasi tidak dikenal.'];
} else {
    try {
        // [PBO] Controller memproses penandaan notifikasi dan membatasi data berdasarkan akun.
        require_once __DIR__ . '/../../Config/Koneksi.php';
        require_once __DIR__ . '/../../Controller/Notifikasicontroller.php';

        $pdo = (new database())->connect();
        $notificationController = new Notifikasicontroller($pdo);
        $notificationIdRaw = $_POST['id_notifikasi'] ?? null;
        $notificationId = is_scalar($notificationIdRaw)
            ? filter_var($notificationIdRaw, FILTER_VALIDATE_INT)
            : false;
        $notificationId = $notificationId === false ? 0 : $notificationId;
        $result = $notificationController->tandaiDibaca($notificationId);
    } catch (Throwable $error) {
        error_log($error->getMessage());
        $result = ['status' => false, 'pesan' => 'Notifikasi belum berhasil diperbarui. Silakan coba lagi.'];
    }
}

// [PEMWEB] Simpan hasil satu kali di session lalu kembali ke daftar notifikasi.
$_SESSION['owner_notification_flash'] = (string) ($result['pesan'] ?? 'Notifikasi belum berhasil diperbarui.');
$_SESSION['owner_notification_flash_type'] = !empty($result['status']) ? 'success' : 'error';
header('Location: dashboard.php?tab=notifications');
exit;
