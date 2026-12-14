<?php
session_start();

// Ambil data akun dari session setelah pengguna berhasil login.
if (empty($_SESSION['user'])) {
    header('Location: ../index.php?page=login');
    exit;
}

// Halaman ini khusus untuk pemilik, bukan untuk penyewa.
if (($_SESSION['user']['role'] ?? '') !== 'pemilik') {
    http_response_code(403);
    exit('Akses ditolak. Halaman ini hanya untuk pemilik.');
}

// Token ini dipakai untuk memeriksa form yang mengubah data.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Hubungkan halaman dengan database dan ambil ID pemilik yang login.
require_once __DIR__ . '/../../Config/Koneksi.php';
$pdo = (new database())->connect();
require_once __DIR__ . '/../../Controller/Pengajuansewacontroller.php';
require_once __DIR__ . '/../../Controller/Kontrakancontroller.php';
require_once __DIR__ . '/../../Controller/Sewacontroller.php';
require_once __DIR__ . '/../../Controller/Notifikasicontroller.php';
require_once __DIR__ . '/../../Controller/Usercontroller.php';
require_once __DIR__ . '/../../Controller/Transaksicontroller.php';
require_once __DIR__ . '/../../Controller/Tagihancontroller.php';
require_once __DIR__ . '/../../Controller/Riwayattunggakancontroller.php';
$applicationController = new Pengajuansewacontroller($pdo);
$unitController = new Kontrakancontroller($pdo);
$leaseController = new Sewacontroller($pdo);
$notificationController = new Notifikasicontroller($pdo);
$userController = new Usercontroller($pdo);
// Controller ini memproses keputusan pemilik atas bukti yang dikirim penyewa.
$transactionController = new Transaksicontroller($pdo);
// Data tagihan dashboard dimuat melalui controller dengan koneksi yang sama.
$billController = new Tagihancontroller($pdo);
$overdueController = new Riwayattunggakancontroller($pdo);
$profileData = $userController->detail() ?: $_SESSION['user'];
$userId = (int) ($_SESSION['user']['id_user'] ?? 0);
$tabList = [
    'overview' => 'Ringkasan',
    'units' => 'Kontrakan saya',
    'applications' => 'Pengajuan sewa',
    'tenants' => 'Data penyewa',
    'contracts' => 'Kontrak sewa',
    'finance' => 'Tagihan & pembayaran',
    'notifications' => 'Notifikasi',
    'profile' => 'Profil',
];
// Pilih tab dari URL. Jika tab tidak dikenal, tampilkan ringkasan.
$tab = (string) ($_GET['tab'] ?? 'overview');
if (!isset($tabList[$tab])) {
    $tab = 'overview';
}

// Amankan teks sebelum ditampilkan ke HTML.
$e = function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$csrfToken = $e($_SESSION['csrf_token']);
$userName = (string) ($_SESSION['user']['nama'] ?? 'Pemilik');
$applicationMessage = (string) ($_SESSION['owner_application_flash'] ?? '');
$applicationMessageType = (string) ($_SESSION['owner_application_flash_type'] ?? 'success');
$unitMessage = (string) ($_SESSION['owner_unit_flash'] ?? '');
$unitMessageType = (string) ($_SESSION['owner_unit_flash_type'] ?? 'success');
$profileMessage = (string) ($_SESSION['owner_profile_flash'] ?? '');
$profileMessageType = (string) ($_SESSION['owner_profile_flash_type'] ?? 'success');
$paymentMessage = (string) ($_SESSION['owner_payment_flash'] ?? '');
$paymentMessageType = (string) ($_SESSION['owner_payment_flash_type'] ?? 'success');
$notificationMessage = (string) ($_SESSION['owner_notification_flash'] ?? '');
$notificationMessageType = (string) ($_SESSION['owner_notification_flash_type'] ?? 'success');
unset($_SESSION['owner_payment_flash'], $_SESSION['owner_payment_flash_type']);
unset($_SESSION['owner_application_flash'], $_SESSION['owner_application_flash_type']);
unset($_SESSION['owner_unit_flash'], $_SESSION['owner_unit_flash_type']);
unset($_SESSION['owner_profile_flash'], $_SESSION['owner_profile_flash_type']);
unset($_SESSION['owner_notification_flash'], $_SESSION['owner_notification_flash_type']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($postedToken) || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
        http_response_code(403);
        $applicationMessage = 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.';
        $applicationMessageType = 'error';
    } else {
        $applicationId = (int) ($_POST['id_pengajuan'] ?? 0);
        $applicationAction = (string) ($_POST['action'] ?? '');
        try {
            // Aksi form dashboard: ubah status unit atau putuskan pengajuan sewa.
            $result = match ($applicationAction) {
                'update_profile' => $userController->updateProfile($_POST),
                                'delete_account' => $userController->deleteAccount((string) ($_POST['password'] ?? '')),
                'unit_status' => $unitController->changeStatus(
                    (int) ($_POST['unit_id'] ?? 0),
                    (string) ($_POST['status_unit'] ?? '')
                )
                    ? ['status' => true, 'pesan' => 'Status unit berhasil diperbarui.']
                    : ['status' => false, 'pesan' => 'Status unit tidak dapat diubah. Unit yang sedang disewa dikelola melalui kontrak.'],
                'approve_application' => $applicationController->setujui($applicationId),
                'reject_application' => $applicationController->tolak(
                    $applicationId,
                    (string) ($_POST['alasan_penolakan'] ?? '')
                ),
                // Model akan memastikan transaksi benar-benar milik pemilik yang login.
                'verify_payment' => $transactionController->verifikasi(
                    (int) ($_POST['id_transaksi'] ?? 0),
                    (string) ($_POST['keputusan'] ?? '')
                ),
                // Catat tunai hanya lewat aksi pemilik, setelah uang diterima langsung.
                'record_cash' => $transactionController->catatTunai(
                    (int) ($_POST['id_tagihan'] ?? 0),
                    $_POST
                ),
                'mark_notification_read' => $notificationController->tandaiDibaca(
                    (int) ($_POST['id_notifikasi'] ?? 0)
                ),

                default => ['status' => false, 'pesan' => 'Aksi tidak dikenal.'],
            };
        } catch (Throwable $error) {
            error_log($error->getMessage());
            $result = ['status' => false, 'pesan' => 'Pengajuan belum berhasil diproses. Silakan coba lagi.'];
        }

        if ($applicationAction === 'delete_account' && $result['status']) {
            header('Location: ../index.php?page=login');
            exit;
        }

        if ($applicationAction === 'mark_notification_read') {
            $_SESSION['owner_notification_flash'] = $result['pesan'];
            $_SESSION['owner_notification_flash_type'] = $result['status'] ? 'success' : 'error';
            header('Location: dashboard.php?tab=notifications');
        // Setelah keputusan pembayaran diproses, kembali ke tab keuangan.
        } elseif (in_array($applicationAction, ['verify_payment', 'record_cash'], true)) {
            $_SESSION['owner_payment_flash'] = $result['pesan'];
            $_SESSION['owner_payment_flash_type'] = $result['status'] ? 'success' : 'error';
            header('Location: dashboard.php?tab=finance');
        } elseif (in_array($applicationAction, ['update_profile', 'delete_account'], true)) {
            $_SESSION['owner_profile_flash'] = $result['pesan'];
            $_SESSION['owner_profile_flash_type'] = $result['status'] ? 'success' : 'error';
            header('Location: dashboard.php?tab=profile');
        } elseif (str_starts_with($applicationAction, 'unit_')) {
            $_SESSION['owner_unit_flash'] = $result['pesan'];
            $_SESSION['owner_unit_flash_type'] = $result['status'] ? 'success' : 'error';
            header('Location: dashboard.php?tab=units');
        } else {
            $_SESSION['owner_application_flash'] = $result['pesan'];
            $_SESSION['owner_application_flash_type'] = $result['status'] ? 'success' : 'error';
            header('Location: dashboard.php?tab=applications');
        }
        exit;
    }
}
$dashboardData = [
    'units' => [],
    'applications' => [],
    'tenants' => [],
    'contracts' => [],
    'bills' => [],
    'overdue_history' => [],
    'transactions' => [],
    'notifications' => [],
    'stats' => ['units' => 0, 'available' => 0, 'pending' => 0, 'outstanding' => 0],
];
$loadError = false;

try {
    // Dua helper ini menjalankan query dengan parameter agar input tidak ditempel langsung ke SQL.
    $scalar = static function (PDO $pdo, string $sql, array $params): mixed {
        $query = $pdo->prepare($sql);
        $query->execute($params);
        return $query->fetchColumn();
    };
    $fetchAll = static function (PDO $pdo, string $sql, array $params): array {
        $query = $pdo->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    };
    $ownerParam = ['owner_id' => $userId];

    // Hitung jumlah unit, unit tersedia, pengajuan menunggu, dan tagihan tertunda.
    $dashboardData['stats']['units'] = (int) $scalar(
        $pdo,
        'SELECT COUNT(*) FROM kontrakan WHERE id_user_pemilik = :owner_id',
        $ownerParam
    );
    $dashboardData['stats']['available'] = (int) $scalar(
        $pdo,
        "SELECT COUNT(*) FROM kontrakan
         WHERE id_user_pemilik = :owner_id AND status_unit = 'tersedia'",
        $ownerParam
    );
    $dashboardData['stats']['pending'] = (int) $scalar(
        $pdo,
        "SELECT COUNT(*) FROM pengajuan_sewa p
         JOIN kontrakan k ON k.id_kontrakan = p.id_kontrakan
         WHERE k.id_user_pemilik = :owner_id
           AND p.status_pengajuan IN ('pending', 'menunggu', 'menunggu_konfirmasi')",
        $ownerParam
    );

    $dashboardData['stats']['outstanding'] = (float) $scalar(
        $pdo,
        "SELECT IFNULL(SUM(t.total_tagihan), 0)
         FROM tagihan t
         JOIN sewa s ON s.id_kontrak_sewa = t.id_kontrak_sewa
         JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
         WHERE k.id_user_pemilik = :owner_id
           AND t.status_tagihan IN ('menunggak', 'belum_bayar')",
        $ownerParam
    );

    // Daftar unit yang benar-benar dimiliki oleh akun ini.
    $dashboardData['units'] = $unitController->index();
    // Pengajuan sewa yang masuk untuk unit milik akun ini.
    $dashboardData['applications'] = $applicationController->indexPemilik();
    // Penyewa yang sudah memiliki kontrak pada unit milik akun ini.
    $dashboardData['tenants'] = $fetchAll(
        $pdo,
        'SELECT DISTINCT u.id_user, u.nama, u.email, u.no_hp,
                s.status_kontrak, k.nama_unit
         FROM sewa s
         JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
         JOIN users u ON u.id_user = s.id_user_penyewa
         WHERE k.id_user_pemilik = :owner_id
         ORDER BY u.nama',
        $ownerParam
    );
    // Kontrak sewa dimuat melalui controller yang membatasi data ke pemilik login.
    $dashboardData['contracts'] = $leaseController->index();
    // Controller memfilter tagihan ke unit milik pemilik yang sedang login.
    $dashboardData['bills'] = $billController->index();
    // Riwayat tindakan tunggakan hanya untuk unit milik pemilik yang login.
    $dashboardData['overdue_history'] = $overdueController->riwayatPemilik();
    // Riwayat pengajuan dan pembayaran yang ditujukan kepada pemilik ini.
    $dashboardData['transactions'] = $fetchAll(
        $pdo,
        'SELECT t.id_transaksi, t.tanggal_bayar, t.nominal,
                t.metode_pembayaran, t.status_transaksi, t.bukti_pembayaran,
                u.nama AS nama_penyewa, a.id_tagihan
         FROM transaksi t
         LEFT JOIN users u ON u.id_user = t.id_user_penyewa
         LEFT JOIN (
             SELECT id_transaksi, MIN(id_tagihan) AS id_tagihan
             FROM alokasi_pembayaran
             GROUP BY id_transaksi
         ) a ON a.id_transaksi = t.id_transaksi
         WHERE t.id_user_pemilik = :owner_id
         ORDER BY t.id_transaksi DESC',
        $ownerParam
    );
    // Controller membatasi daftar notifikasi ke pemilik yang sedang login.
    $dashboardData['notifications'] = $notificationController->index();
} catch (PDOException $exception) {
    // Simpan detail error ke log server, tetapi tampilkan pesan umum di halaman.
    error_log($exception->getMessage());
    $loadError = true;
}


// Kirim data yang sudah diambil ke file tampilan dashboard pemilik.
require __DIR__ . '/../../views/dashboard-pemilik.php';
