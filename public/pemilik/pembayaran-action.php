<?php
// [PEMWEB] Endpoint POST pemilik untuk verifikasi transaksi atau pencatatan pembayaran tunai.
session_start();

// [PEMWEB] Perubahan pembayaran hanya dapat dikirim melalui POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Endpoint ini hanya menerima POST.');
}

// [PEMWEB] Pastikan pengguna yang meminta aksi adalah pemilik yang sudah login.
if (empty($_SESSION['user']['id_user'])) {
    header('Location: ../index.php?page=login');
    exit;
}

if (($_SESSION['user']['role'] ?? '') !== 'pemilik') {
    http_response_code(403);
    exit('Akses ditolak.');
}

// [PEMWEB] Tolak request jika token CSRF form tidak cocok dengan session.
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

// [PBO] Controller menjalankan verifikasi transaksi atau pencatatan pembayaran tunai.
try {
    require_once __DIR__ . '/../../Config/Koneksi.php';
    require_once __DIR__ . '/../../Controller/Transaksicontroller.php';

    $pdo = (new database())->connect();
    $transactionController = new Transaksicontroller($pdo);
    $transactionIdRaw = $_POST['id_transaksi'] ?? null;
    $billIdRaw = $_POST['id_tagihan'] ?? null;
    $transactionId = is_scalar($transactionIdRaw)
        ? filter_var($transactionIdRaw, FILTER_VALIDATE_INT)
        : false;
    $billId = is_scalar($billIdRaw)
        ? filter_var($billIdRaw, FILTER_VALIDATE_INT)
        : false;
    $transactionId = $transactionId === false ? 0 : $transactionId;
    $billId = $billId === false ? 0 : $billId;
    $decision = $_POST['keputusan'] ?? '';
    $paymentData = [
        'nominal' => is_scalar($_POST['nominal'] ?? null) ? (string) $_POST['nominal'] : '',
        'tanggal_bayar' => is_scalar($_POST['tanggal_bayar'] ?? null)
            ? (string) $_POST['tanggal_bayar']
            : '',
    ];

    $result = match ($action) {
        'verify_payment' => $transactionController->verifikasi(
            $transactionId,
            is_string($decision) ? $decision : ''
        ),
        'record_cash' => $transactionController->catatTunai($billId, $paymentData),
        default => ['status' => false, 'pesan' => 'Aksi pembayaran tidak dikenal.'],
    };
} catch (Throwable $error) {
    error_log($error->getMessage());
    $result = ['status' => false, 'pesan' => 'Pembayaran belum berhasil diproses. Silakan coba lagi.'];
}

// [PEMWEB] Simpan hasil dan kembali ke subtab asal setelah tindakan pembayaran.
$_SESSION['owner_payment_flash'] = (string) ($result['pesan'] ?? 'Pembayaran belum berhasil diproses.');
$_SESSION['owner_payment_flash_type'] = !empty($result['status']) ? 'success' : 'error';
$financeSection = $_POST['finance_section'] ?? 'bills';
if (!is_string($financeSection) || !in_array($financeSection, ['bills', 'transactions'], true)) {
    $financeSection = 'bills';
}
header('Location: dashboard.php?tab=finance&finance_section=' . rawurlencode($financeSection));
exit;
