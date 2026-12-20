<?php
// [PEMWEB] Halaman GET dashboard penyewa: validasi session, muat data akun, lalu render view.
session_start();

// [PEMWEB] Pastikan session pengguna tersedia sebelum memproses dashboard.
if (empty($_SESSION['user'])) {
    header('Location: ../index.php?page=login');
    exit;
}

// [PEMWEB] Batasi route dashboard ini untuk peran penyewa.
if (($_SESSION['user']['role'] ?? '') !== 'penyewa') {
    http_response_code(403);
    exit('Akses ditolak. Halaman ini hanya untuk penyewa.');
}

// [PEMWEB] Sediakan token CSRF untuk form POST dashboard.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// [PEMWEB][PBO] Siapkan koneksi database dan controller yang memasok data dashboard penyewa.
require_once __DIR__ . '/../../Config/Koneksi.php';
$pdo = (new database())->connect();
require_once __DIR__ . '/../../Controller/Pengajuansewacontroller.php';
require_once __DIR__ . '/../../Controller/Kontrakancontroller.php';
require_once __DIR__ . '/../../Controller/Sewacontroller.php';
require_once __DIR__ . '/../../Controller/Notifikasicontroller.php';
require_once __DIR__ . '/../../Controller/Usercontroller.php';

require_once __DIR__ . '/../../Controller/Tagihancontroller.php';
require_once __DIR__ . '/../../Controller/Riwayattunggakancontroller.php';
require_once __DIR__ . '/../../Controller/Pengakhiransewacontroller.php';
$applicationController = new Pengajuansewacontroller($pdo);
$unitController = new Kontrakancontroller($pdo);
$leaseController = new Sewacontroller($pdo);
$terminationController = new Pengakhiransewacontroller($pdo);
$notificationController = new Notifikasicontroller($pdo);
$userController = new Usercontroller($pdo);

// Data tagihan dashboard dimuat melalui controller dengan koneksi yang sama.
$billController = new Tagihancontroller($pdo);
$overdueController = new Riwayattunggakancontroller($pdo);
$profileData = $userController->detail() ?: $_SESSION['user'];
$userId = (int) ($_SESSION['user']['id_user'] ?? 0);
$tabList = [
    'overview' => 'Ringkasan',
    'units' => 'Unit kontrakan',
    'apply' => 'Ajukan sewa',
    'applications' => 'Pengajuan saya',
    'contracts' => 'Kontrak sewa',
    'payments' => 'Tagihan & pembayaran',
    'notifications' => 'Notifikasi',
    'profile' => 'Profil',
];
// [PEMWEB] Tab berasal dari GET; nilai di luar daftar kembali ke ringkasan.
$tab = (string) ($_GET['tab'] ?? 'overview');
if (!isset($tabList[$tab])) {
    $tab = 'overview';
}

// [PEMWEB] Escape teks sebelum dirender agar nilai data tidak menjadi markup HTML.
$e = function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
// [PEMWEB] Ambil pesan sekali-pakai dari session untuk ditampilkan setelah redirect POST.
$csrfToken = $e($_SESSION['csrf_token']);
$userName = (string) ($_SESSION['user']['nama'] ?? 'Penyewa');
$tenantData = [
    'units' => [],
    'available_units' => [],
    'applications' => [],
    'contracts' => [],
    'termination_requests' => [],
    'bills' => [],
    'overdue_history' => [],
    'transactions' => [],
    'notifications' => [],
    'stats' => ['active_contracts' => 0, 'unpaid_count' => 0, 'outstanding' => 0],
];
$loadError = false;
$hasActiveContract = false;
$unitFilter = ['keyword' => '', 'status' => '', 'harga_min' => null, 'harga_max' => null, 'urutan' => 'terbaru'];
$savedApplicationFormValues = $_SESSION['application_form_values'] ?? [];
unset($_SESSION['application_form_values']);
$formValues = [
    'unit_id' => (string) ($_GET['unit_id'] ?? $savedApplicationFormValues['unit_id'] ?? ''),
    'start_date' => (string) ($savedApplicationFormValues['start_date'] ?? date('Y-m-d')),
    'duration' => (string) ($savedApplicationFormValues['duration'] ?? '6'),
];
$applicationMessage = (string) ($_SESSION['application_flash'] ?? '');
$applicationMessageType = (string) ($_SESSION['application_flash_type'] ?? 'success');
$profileMessage = (string) ($_SESSION['profile_flash'] ?? '');
$profileMessageType = (string) ($_SESSION['profile_flash_type'] ?? 'success');
$paymentMessage = (string) ($_SESSION['payment_flash'] ?? '');
$paymentMessageType = (string) ($_SESSION['payment_flash_type'] ?? 'success');
$notificationMessage = (string) ($_SESSION['notification_flash'] ?? '');
$notificationMessageType = (string) ($_SESSION['notification_flash_type'] ?? 'success');
unset($_SESSION['application_flash'], $_SESSION['application_flash_type']);
unset($_SESSION['profile_flash'], $_SESSION['profile_flash_type']);
unset($_SESSION['payment_flash'], $_SESSION['payment_flash_type']);
unset($_SESSION['notification_flash'], $_SESSION['notification_flash_type']);



try {
    // [PBO] Helper PDO menjalankan query terparameterisasi untuk daftar transaksi.
    $fetchAll = static function (PDO $pdo, string $sql, array $params): array {
        $query = $pdo->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    };
    $tenantParam = ['tenant_id' => $userId];

    // [PEMWEB][DAA] Query GET unit mengalir dashboard → controller → model → Introsort.
    $unitFilter = $unitController->normalizeFilter($_GET);
    $tenantData['units'] = $unitController->cari($unitFilter);

    // Ambil hak pengajuan, kontrak aktif, dan unit tersedia melalui backend.
    $applicationFormData = $applicationController->formData();
    $tenantData['available_units'] = $applicationFormData['available_units'];
    $hasActiveContract = $applicationFormData['has_active_contract'];

    // Pengajuan sewa dimuat melalui controller/model agar kepemilikan data tervalidasi.
    $tenantData['applications'] = $applicationController->indexPenyewa();
    // Riwayat kontrak dimuat melalui controller untuk penyewa yang login.
    $tenantData['contracts'] = $leaseController->riwayat();
    // Pengajuan pengakhiran dibatasi ke kontrak penyewa yang sedang login.
    $tenantData['termination_requests'] = $terminationController->riwayat();
    // Controller memfilter tagihan dan menghitung pembayaran terverifikasi untuk penyewa login.
    $tenantData['bills'] = $billController->milikSaya();
    // Riwayat tunggakan hanya untuk tagihan milik penyewa yang login.
    $tenantData['overdue_history'] = $overdueController->riwayatSaya();
    // Riwayat pembayaran yang pernah dicatat oleh penyewa.
    $tenantData['transactions'] = $fetchAll(
        $pdo,
        'SELECT id_transaksi, tanggal_bayar, nominal, metode_pembayaran,
                status_transaksi, bukti_pembayaran
         FROM transaksi
         WHERE id_user_penyewa = :tenant_id
         ORDER BY id_transaksi DESC',
        $tenantParam
    );
    // [PBO] Controller membatasi daftar notifikasi ke penyewa yang sedang login.
    $tenantData['notifications'] = $notificationController->index();

    // Hitung ringkasan yang ditampilkan pada dashboard.
    foreach ($tenantData['contracts'] as $contract) {
        if (($contract['status_kontrak'] ?? '') === 'aktif') {
            $tenantData['stats']['active_contracts']++;
        }
    }
    // Tampilkan sisa tagihan, bukan total awal, pada ringkasan penyewa.
    foreach ($tenantData['bills'] as $bill) {
        if (($bill['status_tagihan'] ?? '') !== 'lunas') {
            $tenantData['stats']['unpaid_count']++;
            $tenantData['stats']['outstanding'] += max(
                0,
                (float) ($bill['total_tagihan'] ?? 0) - (float) ($bill['total_terbayar'] ?? 0)
            );
        }
    }
} catch (PDOException $exception) {
    // [PEMWEB] Catat detail error di log, lalu tampilkan pesan umum di dashboard.
    error_log($exception->getMessage());
    $loadError = true;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $applicationMessage = 'Pengajuan belum berhasil disimpan. Silakan coba lagi.';
        $applicationMessageType = 'error';
    }
}


// [PEMWEB] Render view dengan data yang sudah disiapkan untuk tab dashboard.
require __DIR__ . '/../../views/dashboard-penyewa.php';
