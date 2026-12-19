<?php
// [PEMWEB] Kerangka portal penyewa memilih partial tab dan menyatukan navigasi serta feedback.
/** @var array<string, string> $tabList */
/** @var string $tab */
/** @var callable $e */
/** @var string $csrfToken */
/** @var string $userName */
/** @var array<string, mixed> $tenantData */
/** @var bool $loadError */
/** @var bool $hasActiveContract */

/** @var array<string, string> $formValues */
/** @var string $applicationMessage */
/** @var string $applicationMessageType */
/** @var string $paymentMessage */
/** @var string $paymentMessageType */

// Fungsi kecil untuk menampilkan nominal dan tanggal dengan rapi.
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
// Tentukan warna label berdasarkan status yang dikirim controller.
$statusClass = function ($status): string {
    $status = strtolower((string) $status);
    if (in_array(
        $status,
        ['aktif', 'lunas', 'disetujui', 'terverifikasi', 'dibaca'],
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
    'overview' => ['Dashboard penyewa', 'Ringkasan informasi sewa dan aktivitas akunmu.'],
    'units' => ['Unit kontrakan', 'Lihat unit-unit yang dikelola pada kontrakan ini.'],
    'apply' => ['Ajukan sewa', 'Isi formulir untuk mengajukan sewa unit kontrakan.'],
    'applications' => ['Pengajuan saya', 'Pantau status permohonan sewa yang tercatat di sistem ini.'],
    'contracts' => ['Kontrak sewa', 'Lihat detail masa sewa dan informasi kontrakmu.'],
    'payments' => ['Tagihan & pembayaran', 'Pantau tagihan dan riwayat pembayaran kontrakanmu.'],
    'notifications' => ['Notifikasi', 'Informasi terbaru dari pengelolaan kontrakan.'],
    'profile' => ['Profil penyewa', 'Informasi akun penyewa yang terdaftar di sistem.'],
];
[$pageTitle, $pageSubtitle] = $tabDescriptions[$tab];
$initial = strtoupper(substr($userName, 0, 1));
$unreadNotificationCount = count(array_filter(
    $tenantData['notifications'],
    static fn (array $notification): bool => ($notification['status_baca'] ?? '') === 'belum_dibaca'
));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Dashboard penyewa KontrakanKu.">
    <title><?= $e($pageTitle) ?> - KontrakanKu</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/theme.css">
</head>
<body>
<div class="dashboard-shell">
    <?php
    // Sidebar dipisah agar markup navigasi dan aksi akun mudah dicari.
    require __DIR__ . '/components/dashboard/navigation/sidebar-penyewa.php';
    ?>

    <main class="dashboard-main">
        <?php
        // Topbar berisi kontrol navigasi responsif dan identitas akun penyewa.
        require __DIR__ . '/components/dashboard/topbar/penyewa.php';
        ?>

        <div class="page-content">
            <div class="page-heading">
                <div>
                    <span class="eyebrow">PORTAL PENYEWA</span>
                    <h1><?= $e($pageTitle) ?></h1>
                    <p><?= $e($pageSubtitle) ?></p>
                </div>
                <span class="prototype-label"><span></span> Versi prototipe</span>
            </div>
            <?php
            // Feedback dipisah agar aturan tampil pesan tidak bercampur dengan markup layout.
            require __DIR__ . '/components/dashboard/feedback/penyewa.php';
            ?>

            <!-- [PEMWEB] Konten portal berubah sesuai tab yang diminta penyewa. -->
            <?php if ($tab === 'overview'): ?>
                <?php require __DIR__ . '/partials-penyewa/overview.php'; ?>
            <?php elseif ($tab === 'units'): ?>
                <?php require __DIR__ . '/partials-penyewa/units.php'; ?>
            <?php elseif ($tab === 'apply'): ?>
                <?php require __DIR__ . '/partials-penyewa/apply.php'; ?>
            <?php elseif ($tab === 'applications'): ?>
                <?php require __DIR__ . '/partials-penyewa/applications.php'; ?>
            <?php elseif ($tab === 'contracts'): ?>
                <?php require __DIR__ . '/partials-penyewa/contracts.php'; ?>
            <?php elseif ($tab === 'payments'): ?>
                <?php require __DIR__ . '/partials-penyewa/payments.php'; ?>
            <?php elseif ($tab === 'notifications'): ?>
                <?php require __DIR__ . '/partials-penyewa/notifications.php'; ?>
            <?php else: ?>
                <?php require __DIR__ . '/partials-penyewa/profile.php'; ?>
            <?php endif; ?>

            <footer class="dashboard-footer">
                <span>© <?= date('Y') ?> KontrakanKu</span>
                <span>Portal penyewa · Prototipe awal</span>
            </footer>
        </div>
    </main>
</div>
<script src="../assets/js/dashboard.js" defer></script>
</body>
</html>
