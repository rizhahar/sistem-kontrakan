<?php
// [PEMWEB] Kerangka dashboard pemilik memilih partial berdasarkan tab dan menampilkan feedback.
/** @var array<string, string> $tabList */
/** @var string $tab */
/** @var callable $e */
/** @var string $csrfToken */
/** @var string $userName */
/** @var array<string, mixed> $dashboardData */
/** @var bool $loadError */
/** @var string $unitMessage */
/** @var string $unitMessageType */
/** @var string $paymentMessage */
/** @var string $paymentMessageType */

// Fungsi kecil ini hanya untuk merapikan angka dan tanggal di halaman.
$money = function ($amount): string {
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
};
$date = function ($value): string {
    if (!$value) {
        return '—';
    }

    $timestamp = strtotime((string) $value);
    return $timestamp ? date('d M Y', $timestamp) : '—';
};
// Tentukan warna label berdasarkan status dari database.
$statusClass = function ($status): string {
    $status = strtolower((string) $status);
    if (in_array(
        $status,
        ['aktif', 'tersedia', 'lunas', 'disetujui', 'terverifikasi', 'dibaca'],
        true
    )) {
        return 'status-success';
    }
    if (in_array(
        $status,
        [
            'pending',
            'menunggu',
            'menunggu_verifikasi',
            'menunggu_konfirmasi',
            'belum_bayar',
            'belum_dibaca',
            'pengajuan_berhenti',
        ],
        true
    )) {
        return 'status-warning';
    }
    if (in_array($status, ['menunggak', 'ditolak'], true)) {
        return 'status-danger';
    }
    return 'status-neutral';
};

$tabDescriptions = [
    'overview' => ['Dashboard pemilik', 'Pantau unit, pengajuan, dan pemasukan kontrakanmu.'],
    'units' => ['Kontrakan saya', 'Kelola daftar unit dan ketersediaan kontrakan.'],
    'applications' => ['Pengajuan sewa', 'Tinjau calon penyewa dan permohonan masuk.'],
    'tenants' => ['Data penyewa', 'Lihat penyewa yang sedang dan pernah tinggal di unitmu.'],
    'contracts' => ['Kontrak sewa', 'Pantau periode sewa dan status kontrak aktif.'],
    'finance' => ['Tagihan & pembayaran', 'Pantau tagihan dan riwayat transaksi penyewa.'],
    'notifications' => ['Notifikasi', 'Informasi terbaru terkait aktivitas kontrakanmu.'],
    'profile' => ['Profil pemilik', 'Informasi akun yang digunakan untuk mengelola kontrakan.'],
];
[$pageTitle, $pageSubtitle] = $tabDescriptions[$tab];
$initial = strtoupper(substr($userName, 0, 1));
$unreadNotificationCount = count(array_filter(
    $dashboardData['notifications'],
    static fn (array $notification): bool => ($notification['status_baca'] ?? '') === 'belum_dibaca'
));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Dashboard pemilik KontrakanKu.">
    <title><?= $e($pageTitle) ?> - KontrakanKu</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/theme.css">
</head>
<body>
<div class="dashboard-shell">
    <?php
    // Sidebar dipisah agar markup navigasi dan aksi akun mudah dicari.
    require __DIR__ . '/components/dashboard/navigation/sidebar-pemilik.php';
    ?>

    <main class="dashboard-main">
        <?php
        // Topbar berisi kontrol navigasi responsif dan identitas akun pemilik.
        require __DIR__ . '/components/dashboard/topbar/pemilik.php';
        ?>

        <div class="page-content">
            <div class="page-heading">
                <div>
                    <span class="eyebrow">RUANG KERJA PEMILIK</span>
                    <h1><?= $e($pageTitle) ?></h1>
                    <p><?= $e($pageSubtitle) ?></p>
                </div>
                <span class="prototype-label"><span></span> Versi prototipe</span>
            </div>

            <?php
            // Feedback dipisah agar aturan tampil pesan tidak bercampur dengan markup layout.
            require __DIR__ . '/components/dashboard/feedback/pemilik.php';
            ?>

            <!-- [PEMWEB] Konten utama berganti sesuai tab yang dipilih pada navigasi pemilik. -->
            <?php if ($tab === 'overview'): ?>
                <?php require __DIR__ . '/partials-pemilik/overview.php'; ?>
            <?php elseif ($tab === 'units'): ?>
                <?php require __DIR__ . '/partials-pemilik/units.php'; ?>
            <?php elseif ($tab === 'applications'): ?>
                <?php require __DIR__ . '/partials-pemilik/applications.php'; ?>
            <?php elseif ($tab === 'tenants'): ?>
                <?php require __DIR__ . '/partials-pemilik/tenants.php'; ?>
            <?php elseif ($tab === 'contracts'): ?>
                <?php require __DIR__ . '/partials-pemilik/contracts.php'; ?>
            <?php elseif ($tab === 'finance'): ?>
                <?php require __DIR__ . '/partials-pemilik/finance.php'; ?>
            <?php elseif ($tab === 'notifications'): ?>
                <?php require __DIR__ . '/partials-pemilik/notifications.php'; ?>
            <?php else: ?>
                <?php require __DIR__ . '/partials-pemilik/profile.php'; ?>
            <?php endif; ?>

            <footer class="dashboard-footer">
                <span>© <?= date('Y') ?> KontrakanKu</span>
                <span>Dashboard pemilik · Prototipe awal</span>
            </footer>
        </div>
    </main>
</div>

<script src="../assets/js/dashboard.js" defer></script>
</body>
</html>
