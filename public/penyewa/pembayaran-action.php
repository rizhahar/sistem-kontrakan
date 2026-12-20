<?php
// [PEMWEB] Endpoint POST penyewa untuk mengirim pembayaran tagihan beserta bukti unggahan.
session_start();

// [PEMWEB] Pengajuan pembayaran hanya diproses dari form POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Endpoint ini hanya menerima POST.');
}

// [PEMWEB] Pastikan pengguna yang membayar adalah penyewa yang sudah login.
if (empty($_SESSION['user']['id_user'])) {
    header('Location: ../index.php?page=login');
    exit;
}

if (($_SESSION['user']['role'] ?? '') !== 'penyewa') {
    http_response_code(403);
    exit('Akses ditolak.');
}

// [PEMWEB] Validasi token CSRF sebelum membaca data pembayaran dan file unggahan.
$sessionToken = $_SESSION['csrf_token'] ?? '';
$postedToken = $_POST['csrf_token'] ?? '';
if (!is_string($sessionToken) || !is_string($postedToken)
    || $sessionToken === '' || !hash_equals($sessionToken, $postedToken)
) {
    http_response_code(403);
    exit('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
}

$action = $_POST['action'] ?? '';
if (!is_string($action) || $action !== 'pay_bill') {
    $result = ['status' => false, 'pesan' => 'Aksi pembayaran tidak dikenal.'];
} else {
    try {
        // [PBO] Controller memvalidasi tagihan dan memproses data pembayaran beserta bukti.
        require_once __DIR__ . '/../../Config/Koneksi.php';
        require_once __DIR__ . '/../../Controller/Transaksicontroller.php';

        $pdo = (new database())->connect();
        $transactionController = new Transaksicontroller($pdo);
        $billIdRaw = $_POST['id_tagihan'] ?? null;
        $billId = is_scalar($billIdRaw) ? filter_var($billIdRaw, FILTER_VALIDATE_INT) : false;
        $billId = $billId === false ? 0 : $billId;
        $paymentData = [
            'nominal' => is_scalar($_POST['nominal'] ?? null) ? (string) $_POST['nominal'] : '',
            'metode_pembayaran' => is_string($_POST['metode_pembayaran'] ?? null)
                ? $_POST['metode_pembayaran']
                : '',
            'tanggal_bayar' => is_string($_POST['tanggal_bayar'] ?? null)
                ? $_POST['tanggal_bayar']
                : '',
        ];
        // [PEMWEB] Ambil metadata bukti dari request upload; validasi dan penyimpanan ditangani controller.
        $proof = is_array($_FILES['bukti'] ?? null) ? $_FILES['bukti'] : null;
        $result = $transactionController->bayar($billId, $paymentData, $proof);
    } catch (Throwable $error) {
        error_log($error->getMessage());
        $result = ['status' => false, 'pesan' => 'Pembayaran belum berhasil diproses. Silakan coba lagi.'];
    }
}

// [PEMWEB] Simpan hasil pembayaran lalu tampilkan riwayat transaksi terbaru.
$_SESSION['payment_flash'] = (string) ($result['pesan'] ?? 'Pembayaran belum berhasil diproses.');
$_SESSION['payment_flash_type'] = !empty($result['status']) ? 'success' : 'error';
header('Location: dashboard.php?tab=payments&payment_section=history');
exit;
