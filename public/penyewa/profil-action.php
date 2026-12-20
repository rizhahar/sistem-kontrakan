<?php
// [PEMWEB] Endpoint POST penyewa untuk memperbarui profil atau menghapus akun.
session_start();

// [PEMWEB] Perubahan profil hanya diterima melalui POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Endpoint ini hanya menerima POST.');
}

// [PEMWEB] Pastikan akun penyewa masih login sebelum memproses perubahan.
if (empty($_SESSION['user']['id_user'])) {
    header('Location: ../index.php?page=login');
    exit;
}

if (($_SESSION['user']['role'] ?? '') !== 'penyewa') {
    http_response_code(403);
    exit('Akses ditolak.');
}

// [PEMWEB] Validasi token CSRF untuk mencegah request perubahan lintas situs.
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

// [PBO] Controller memproses pembaruan profil dan penghapusan akun.
try {
    require_once __DIR__ . '/../../Config/Koneksi.php';
    require_once __DIR__ . '/../../Controller/Usercontroller.php';

    $pdo = (new database())->connect();
    $userController = new Usercontroller($pdo);
    $result = match ($action) {
        'update_profile' => $userController->updateProfile($_POST),
        'delete_account' => $userController->deleteAccount(
            is_string($_POST['password'] ?? null) ? $_POST['password'] : ''
        ),
        default => ['status' => false, 'pesan' => 'Aksi profil tidak dikenal.'],
    };
} catch (Throwable $error) {
    error_log($error->getMessage());
    $result = ['status' => false, 'pesan' => 'Profil belum berhasil diproses. Silakan coba lagi.'];
}

// [PEMWEB] Jika akun terhapus, arahkan ke login dan jangan menulis flash session lama.
if ($action === 'delete_account' && !empty($result['status'])) {
    header('Location: ../index.php?page=login');
    exit;
}

// [PEMWEB] Simpan hasil untuk ditampilkan setelah kembali ke tab profil.
$_SESSION['profile_flash'] = (string) ($result['pesan'] ?? 'Profil belum berhasil diproses.');
$_SESSION['profile_flash_type'] = !empty($result['status']) ? 'success' : 'error';
header('Location: dashboard.php?tab=profile');
exit;
