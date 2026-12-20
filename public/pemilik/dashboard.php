<?php
// [PEMWEB] Halaman GET dashboard pemilik: validasi session, muat data tiap tab, lalu render view.
session_start();

// [PEMWEB] Pastikan pemilik sudah login sebelum dashboard diproses.
if (empty($_SESSION['user'])) {
    header('Location: ../index.php?page=login');
    exit;
}

// [PEMWEB] Batasi route dashboard ini untuk peran pemilik.
if (($_SESSION['user']['role'] ?? '') !== 'pemilik') {
    http_response_code(403);
    exit('Akses ditolak. Halaman ini hanya untuk pemilik.');
}

// [PEMWEB] Sediakan token CSRF untuk form POST yang mengubah data.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// [PEMWEB][PBO] Siapkan koneksi dan controller/model yang memasok data dashboard pemilik.
require_once __DIR__ . '/../../Config/Koneksi.php';
$pdo = (new database())->connect();
require_once __DIR__ . '/../../Controller/Pengajuansewacontroller.php';
require_once __DIR__ . '/../../Controller/Kontrakancontroller.php';
require_once __DIR__ . '/../../Model/AlgoritmaFilter.php';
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
    'units' => 'Kontrakan saya',
    'applications' => 'Pengajuan sewa',
    'tenants' => 'Data penyewa',
    'contracts' => 'Kontrak sewa',
    'finance' => 'Tagihan & pembayaran',
    'notifications' => 'Notifikasi',
    'profile' => 'Profil',
];
// [PEMWEB][DAA] Konfigurasi whitelist GET menjadi opsi form sekaligus batas filter/urutan.
$tabelFilter = [
    'applications' => [
        'kolom_cari' => ['nama_penyewa', 'email', 'no_hp', 'nama_unit'],
        'status_kolom' => 'status_pengajuan',
        'status_opsi' => ['pending', 'disetujui', 'ditolak'],
        'status_label' => ['pending' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'],
        'id' => 'id_pengajuan',
        'urutan' => [
            'terbaru' => ['field' => 'id_pengajuan', 'arah' => 'desc', 'label' => 'Terbaru'],
            'nama' => ['field' => 'nama_penyewa', 'arah' => 'asc', 'label' => 'Nama penyewa'],
            'unit' => ['field' => 'nama_unit', 'arah' => 'asc', 'label' => 'Nama unit'],
            'status' => ['field' => 'status_pengajuan', 'arah' => 'asc', 'label' => 'Status'],
        ],
    ],
    'tenants' => [
        'kolom_cari' => ['nama', 'email', 'no_hp', 'nama_unit'],
        'status_kolom' => 'status_kontrak',
        'status_opsi' => ['aktif', 'pengajuan_berhenti'],
        'status_label' => ['aktif' => 'Aktif', 'pengajuan_berhenti' => 'Pengajuan berhenti'],
        'id' => 'id_user',
        'urutan' => [
            'terbaru' => ['field' => 'id_user', 'arah' => 'desc', 'label' => 'Terbaru'],
            'nama' => ['field' => 'nama', 'arah' => 'asc', 'label' => 'Nama penyewa'],
            'unit' => ['field' => 'nama_unit', 'arah' => 'asc', 'label' => 'Nama unit'],
            'status' => ['field' => 'status_kontrak', 'arah' => 'asc', 'label' => 'Status'],
        ],
    ],
    'contracts' => [
        'kolom_cari' => ['nama_penyewa', 'nama_unit', 'status_kontrak', 'jadwal_tagihan'],
        'status_kolom' => 'status_kontrak',
        'status_opsi' => ['aktif', 'pengajuan_berhenti', 'selesai'],
        'status_label' => ['aktif' => 'Aktif', 'pengajuan_berhenti' => 'Pengajuan berhenti', 'selesai' => 'Selesai'],
        'id' => 'id_kontrak_sewa',
        'urutan' => [
            'terbaru' => ['field' => 'id_kontrak_sewa', 'arah' => 'desc', 'label' => 'Terbaru'],
            'nama' => ['field' => 'nama_penyewa', 'arah' => 'asc', 'label' => 'Nama penyewa'],
            'unit' => ['field' => 'nama_unit', 'arah' => 'asc', 'label' => 'Nama unit'],
            'mulai' => ['field' => 'tanggal_mulai', 'arah' => 'desc', 'label' => 'Mulai sewa'],
            'harga' => ['field' => 'harga_sewa', 'arah' => 'desc', 'label' => 'Harga tertinggi'],
            'status' => ['field' => 'status_kontrak', 'arah' => 'asc', 'label' => 'Status'],
        ],
    ],
    'bills' => [
        'kolom_cari' => ['nama_penyewa', 'nama_unit', 'status_tagihan'],
        'status_kolom' => 'status_tagihan',
        'status_opsi' => ['belum_bayar', 'menunggak', 'lunas'],
        'status_label' => ['belum_bayar' => 'Belum bayar', 'menunggak' => 'Menunggak', 'lunas' => 'Lunas'],
        'id' => 'id_tagihan',
        'urutan' => [
            'terbaru' => ['field' => 'id_tagihan', 'arah' => 'desc', 'label' => 'Terbaru'],
            'jatuh_tempo' => ['field' => 'tanggal_jatuh_tempo', 'arah' => 'desc', 'label' => 'Jatuh tempo'],
            'nama' => ['field' => 'nama_penyewa', 'arah' => 'asc', 'label' => 'Nama penyewa'],
            'jumlah' => ['field' => 'total_tagihan', 'arah' => 'desc', 'label' => 'Jumlah tertinggi'],
            'status' => ['field' => 'status_tagihan', 'arah' => 'asc', 'label' => 'Status'],
        ],
    ],
    'overdue_history' => [
        'kolom_cari' => ['nama_penyewa', 'nama_unit', 'jenis_tindakan', 'catatan'],
        'status_kolom' => 'status_tagihan',
        'status_opsi' => ['belum_bayar', 'menunggak', 'lunas'],
        'status_label' => ['belum_bayar' => 'Belum bayar', 'menunggak' => 'Menunggak', 'lunas' => 'Lunas'],
        'id' => 'id_tunggakan',
        'urutan' => [
            'terbaru' => ['field' => 'id_tunggakan', 'arah' => 'desc', 'label' => 'Terbaru'],
            'tanggal' => ['field' => 'tanggal_tindakan', 'arah' => 'desc', 'label' => 'Tanggal tindakan'],
            'nama' => ['field' => 'nama_penyewa', 'arah' => 'asc', 'label' => 'Nama penyewa'],
            'unit' => ['field' => 'nama_unit', 'arah' => 'asc', 'label' => 'Nama unit'],
            'status' => ['field' => 'status_tagihan', 'arah' => 'asc', 'label' => 'Status'],
        ],
    ],
    'transactions' => [
        'kolom_cari' => ['nama_penyewa', 'metode_pembayaran', 'status_transaksi'],
        'status_kolom' => 'status_transaksi',
        'status_opsi' => ['menunggu_verifikasi', 'terverifikasi', 'ditolak'],
        'status_label' => ['menunggu_verifikasi' => 'Menunggu verifikasi', 'terverifikasi' => 'Terverifikasi', 'ditolak' => 'Ditolak'],
        'id' => 'id_transaksi',
        'urutan' => [
            'terbaru' => ['field' => 'id_transaksi', 'arah' => 'desc', 'label' => 'Terbaru'],
            'tanggal' => ['field' => 'tanggal_bayar', 'arah' => 'desc', 'label' => 'Tanggal bayar'],
            'nama' => ['field' => 'nama_penyewa', 'arah' => 'asc', 'label' => 'Nama penyewa'],
            'nominal' => ['field' => 'nominal', 'arah' => 'desc', 'label' => 'Nominal tertinggi'],
            'status' => ['field' => 'status_transaksi', 'arah' => 'asc', 'label' => 'Status'],
        ],
    ],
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


$dashboardData = [
    'units' => [],
    'applications' => [],
    'tenants' => [],
    'contracts' => [],
    'termination_requests' => [],
    'bills' => [],
    'overdue_history' => [],
    'transactions' => [],
    'notifications' => [],
    'stats' => ['units' => 0, 'available' => 0, 'pending' => 0, 'outstanding' => 0],
];
$loadError = false;
$unitFilter = ['keyword' => '', 'status' => '', 'harga_min' => null, 'harga_max' => null, 'urutan' => 'terbaru'];
$filterState = [];
// [PEMWEB][DAA] Normalisasi semua filter dari query string sebelum data dirender.
foreach ($tabelFilter as $kunci => $konfigurasi) {
    $filterState[$kunci] = AlgoritmaFilter::normalisasi($_GET, $konfigurasi, $kunci);
}

try {
    // [PBO] Helper PDO mengeksekusi query terparameterisasi untuk ringkasan dan daftar dashboard.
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

    // [DAA] Jalur unit: dashboard → controller → model → Introsort.
    $unitFilter = $unitController->normalizeFilter($_GET);
    $dashboardData['units'] = $unitController->cari($unitFilter);
    // Pengajuan sewa yang masuk untuk unit milik akun ini.
    $dashboardData['applications'] = $applicationController->indexPemilik();
    // [PEMWEB] Daftar hanya memuat kontrak aktif atau yang menunggu pengakhiran.
    // Kontrak berstatus selesai tetap tersedia pada tab riwayat kontrak.
    $dashboardData['tenants'] = $fetchAll(
        $pdo,
        'SELECT DISTINCT u.id_user, u.nama, u.email, u.no_hp,
                s.status_kontrak, k.nama_unit
         FROM sewa s
         JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
         JOIN users u ON u.id_user = s.id_user_penyewa
         WHERE k.id_user_pemilik = :owner_id
           AND s.status_kontrak IN (\'aktif\', \'pengajuan_berhenti\')
         ORDER BY u.nama',
        $ownerParam
    );
    // Kontrak sewa dimuat melalui controller yang membatasi data ke pemilik login.
    $dashboardData['contracts'] = $leaseController->index();
    // Riwayat pengajuan pengakhiran hanya untuk unit milik pemilik login.
    $dashboardData['termination_requests'] = $terminationController->index();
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
    // [PEMWEB][DAA] Jalur tabel: GET → AlgoritmaFilter → Introsort → tampilan dashboard.
    foreach ($tabelFilter as $kunci => $konfigurasi) {
        $dashboardData[$kunci] = AlgoritmaFilter::terapkan(
            $dashboardData[$kunci],
            $konfigurasi,
            $filterState[$kunci]
        );
    }

    // [PBO] Controller membatasi notifikasi ke pemilik yang sedang login.
    $dashboardData['notifications'] = $notificationController->index();
} catch (PDOException $exception) {
    // [PEMWEB] Simpan detail error di log; dashboard tetap merender pesan umum, bukan detail internal.
    error_log($exception->getMessage());
    $loadError = true;
}


// [PEMWEB] Render view dengan data yang sudah disiapkan untuk tab dashboard.
require __DIR__ . '/../../views/dashboard-pemilik.php';
