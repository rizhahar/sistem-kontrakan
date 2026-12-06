<?php
session_start();

// Session dibuat saat pengguna berhasil login.
if (empty($_SESSION['user'])) {
    header('Location: ../index.php?page=login');
    exit;
}

// Batasi halaman ini hanya untuk akun penyewa.
if (($_SESSION['user']['role'] ?? '') !== 'penyewa') {
    http_response_code(403);
    exit('Akses ditolak. Halaman ini hanya untuk penyewa.');
}

// Token keamanan untuk form, misalnya form logout.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Siapkan koneksi database dan ID penyewa yang sedang login.
require_once __DIR__ . '/../../Config/Koneksi.php';
$pdo = (new database())->connect();
require_once __DIR__ . '/../../Controller/Pengajuansewacontroller.php';
require_once __DIR__ . '/../../Controller/Notifikasicontroller.php';
require_once __DIR__ . '/../../Controller/Usercontroller.php';
require_once __DIR__ . '/../../Controller/Transaksicontroller.php';
$applicationController = new Pengajuansewacontroller($pdo);
$notificationController = new Notifikasicontroller($pdo);
$userController = new Usercontroller($pdo);
// Controller pembayaran menerima koneksi yang sama dengan halaman dashboard.
$transactionController = new Transaksicontroller($pdo);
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
// Tentukan tab dari URL dan kembali ke ringkasan jika tab tidak valid.
$tab = (string) ($_GET['tab'] ?? 'overview');
if (!isset($tabList[$tab])) {
    $tab = 'overview';
}

// Amankan teks sebelum dimasukkan ke HTML.
$e = function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$csrfToken = $e($_SESSION['csrf_token']);
$userName = (string) ($_SESSION['user']['nama'] ?? 'Penyewa');
$tenantData = [
    'units' => [],
    'available_units' => [],
    'applications' => [],
    'contracts' => [],
    'bills' => [],
    'transactions' => [],
    'notifications' => [],
    'stats' => ['active_contracts' => 0, 'unpaid_count' => 0, 'outstanding' => 0],
];
$loadError = false;
$hasActiveContract = false;
$formValues = [
    'unit_id' => (string) ($_GET['unit_id'] ?? ''),
    'start_date' => date('Y-m-d'),
    'duration' => '6',
];
$applicationMessage = (string) ($_SESSION['application_flash'] ?? '');
$applicationMessageType = (string) ($_SESSION['application_flash_type'] ?? 'success');
$profileMessage = (string) ($_SESSION['profile_flash'] ?? '');
$profileMessageType = (string) ($_SESSION['profile_flash_type'] ?? 'success');
$paymentMessage = (string) ($_SESSION['payment_flash'] ?? '');
$paymentMessageType = (string) ($_SESSION['payment_flash_type'] ?? 'success');
unset($_SESSION['application_flash'], $_SESSION['application_flash_type']);
unset($_SESSION['profile_flash'], $_SESSION['profile_flash_type']);
unset($_SESSION['payment_flash'], $_SESSION['payment_flash_type']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($postedToken) || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
        http_response_code(403);
        $applicationMessage = 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.';
        $applicationMessageType = 'error';
    } else {
        try {
            $action = (string) ($_POST['action'] ?? '');
            $result = match ($action) {
                'create_application' => $applicationController->bPengajuan($_POST),
                'cancel_application' => $applicationController->batalkan((int) ($_POST['id_pengajuan'] ?? 0)),
                'update_profile' => $userController->updateProfile($_POST),
                // Kirim ID tagihan, data form, dan file bukti ke controller pembayaran.
                'pay_bill' => $transactionController->bayar(
                    (int) ($_POST['id_tagihan'] ?? 0),
                    $_POST,
                    $_FILES['bukti'] ?? null
                ),
                default => ['status' => false, 'pesan' => 'Aksi tidak dikenal.'],
            };
            $applicationMessage = $result['pesan'];
            $applicationMessageType = $result['status'] ? 'success' : 'error';

            if ($action === 'update_profile') {
                $_SESSION['profile_flash'] = $applicationMessage;
                $_SESSION['profile_flash_type'] = $applicationMessageType;
                header('Location: dashboard.php?tab=profile');
                exit;
            }

            // Simpan pesan sementara lalu redirect agar refresh tidak mengirim ulang form.
            if ($action === 'pay_bill') {
                $_SESSION['payment_flash'] = $applicationMessage;
                $_SESSION['payment_flash_type'] = $applicationMessageType;
                header('Location: dashboard.php?tab=payments');
                exit;
            }

            if ($result['status']) {
                $_SESSION['application_flash'] = $applicationMessage;
                $_SESSION['application_flash_type'] = $applicationMessageType;
                header('Location: dashboard.php?tab=applications');
                exit;
            }

            $formValues['unit_id'] = trim((string) ($_POST['id_kontrakan'] ?? ''));
            $formValues['start_date'] = trim((string) ($_POST['tanggal_mulai'] ?? $formValues['start_date']));
            $formValues['duration'] = trim((string) ($_POST['durasi'] ?? $formValues['duration']));
        } catch (Throwable $error) {
            error_log($error->getMessage());
            $applicationMessage = 'Pengajuan belum berhasil diproses. Silakan coba lagi.';
            $applicationMessageType = 'error';
        }
    }
}

try {
    // Helper untuk menjalankan query dan mengambil semua baris hasilnya.
    $fetchAll = static function (PDO $pdo, string $sql, array $params): array {
        $query = $pdo->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    };
    $tenantParam = ['tenant_id' => $userId];

    // Tampilkan unit-unit yang dikelola pada kontrakan ini.
    $tenantData['units'] = $fetchAll(
        $pdo,
        'SELECT id_kontrakan, nama_unit, alamat, deskrip,
                harga_sewa, fasilitas, status_unit
         FROM kontrakan
         ORDER BY id_kontrakan DESC',
        []
    );

    // Ambil hak pengajuan, kontrak aktif, dan unit tersedia melalui backend.
    $applicationFormData = $applicationController->formData();
    $tenantData['available_units'] = $applicationFormData['available_units'];
    $hasActiveContract = $applicationFormData['has_active_contract'];

    // Pengajuan sewa dimuat melalui controller/model agar kepemilikan data tervalidasi.
    $tenantData['applications'] = $applicationController->indexPenyewa();
    // Kontrak dan informasi pemilik untuk penyewa ini.
    $tenantData['contracts'] = $fetchAll(
        $pdo,
        'SELECT s.id_kontrak_sewa, s.tanggal_mulai, s.tanggal_berakhir,
                s.harga_sewa, s.jadwal_tagihan, s.tanggal_jatuh_tempo,
                s.status_kontrak, k.nama_unit, k.alamat,
                u.nama AS nama_pemilik, u.no_hp AS hp_pemilik
         FROM sewa s
         JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
         LEFT JOIN users u ON u.id_user = k.id_user_pemilik
         WHERE s.id_user_penyewa = :tenant_id
         ORDER BY s.id_kontrak_sewa DESC',
        $tenantParam
    );
    // Tagihan penyewa beserta jumlah terverifikasi dan penanda pengajuan pending.
    $tenantData['bills'] = $fetchAll(
        $pdo,
        'SELECT t.id_tagihan, t.periode_mulai, t.periode_akhir,
                t.tanggal_jatuh_tempo, t.total_tagihan, t.status_tagihan,
                k.nama_unit, COALESCE(p.total_terbayar, 0) AS total_terbayar,
                COALESCE(p.ada_pending, 0) AS ada_pending
         FROM tagihan t
         JOIN sewa s ON s.id_kontrak_sewa = t.id_kontrak_sewa
         JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
         LEFT JOIN (
             -- Ringkas alokasi per tagihan: pembayaran sah dan yang menunggu verifikasi.
             SELECT a.id_tagihan,
                    SUM(CASE WHEN tr.status_transaksi = \'terverifikasi\' THEN a.nominal_alokasi ELSE 0 END) AS total_terbayar,
                    MAX(CASE WHEN tr.status_transaksi = \'menunggu_verifikasi\' THEN 1 ELSE 0 END) AS ada_pending
             FROM alokasi_pembayaran a
             JOIN transaksi tr ON tr.id_transaksi = a.id_transaksi
             GROUP BY a.id_tagihan
         ) p ON p.id_tagihan = t.id_tagihan
         WHERE s.id_user_penyewa = :tenant_id
         ORDER BY t.tanggal_jatuh_tempo DESC',
        $tenantParam
    );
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
    // Controller membatasi daftar notifikasi ke penyewa yang sedang login.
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
    // Catat detail untuk pengembang, lalu tampilkan pesan umum kepada pengguna.
    error_log($exception->getMessage());
    $loadError = true;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $applicationMessage = 'Pengajuan belum berhasil disimpan. Silakan coba lagi.';
        $applicationMessageType = 'error';
    }
}


// Tampilkan halaman dengan data yang sudah diambil dari database.
require __DIR__ . '/../../views/dashboard-penyewa.php';
