<?php
// [PEMWEB] Sidebar merender menu portal penyewa, badge notifikasi, beranda, dan aksi keluar.
/** @var array<string, string> $tabList */
/** @var string $tab */
/** @var callable $e */
/** @var string $csrfToken */
/** @var int $unreadNotificationCount */
/** @var array<string, mixed> $tenantData */

// Pilih pemilik kontrak aktif; jika tidak ada, gunakan kontrak paling baru.
$ownerContact = null;
foreach ($tenantData['contracts'] as $contract) {
    if ($ownerContact === null) {
        $ownerContact = $contract;
    }
    if (($contract['status_kontrak'] ?? '') === 'aktif') {
        $ownerContact = $contract;
        break;
    }
}
$ownerPhoneDisplay = trim((string) ($ownerContact['hp_pemilik'] ?? ''));
$ownerPhone = preg_replace('/\\D+/', '', $ownerPhoneDisplay) ?? '';
if (str_starts_with($ownerPhone, '0')) {
    $ownerPhone = '62' . substr($ownerPhone, 1);
} elseif (str_starts_with($ownerPhone, '8')) {
    $ownerPhone = '62' . $ownerPhone;
} elseif (!str_starts_with($ownerPhone, '62')) {
    $ownerPhone = '';
}
if (strlen($ownerPhone) < 10 || strlen($ownerPhone) > 15) {
    $ownerPhone = '';
}

// Sidebar penyewa memuat menu portal penyewa dan aksi keluar dari akun.
$navIcons = [
    'overview' => '⌂',
    'units' => '▦',
    'apply' => '+',
    'applications' => '↗',
    'contracts' => '▤',
    'payments' => 'Rp',
    'notifications' => '♧',
    'profile' => '○',
];
?>
<aside class="sidebar" id="dashboard-sidebar">
    <a class="brand" href="../index.php" aria-label="KontrakanKu, beranda">
        <span class="brand-mark">K</span>
        <span>Kontrakan<span class="brand-accent">Ku</span></span>
    </a>
    <div class="side-caption">MENU PENYEWA</div>
    <nav class="side-nav" aria-label="Menu penyewa">
        <?php foreach ($tabList as $key => $label): ?>
            <a
                class="side-link <?= $tab === $key ? 'is-active' : '' ?>"
                href="?tab=<?= $e($key) ?>"
                <?= $tab === $key ? 'aria-current="page"' : '' ?>
            >
                <span class="nav-icon" aria-hidden="true">
                    <?= $navIcons[$key] ?>
                </span>
                <span><?= $e($label) ?></span>
                <?php if ($key === 'notifications' && $unreadNotificationCount > 0): ?>
                    <span class="nav-count"><?= (int) $unreadNotificationCount ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
        <div class="sidebar-help">
            <span class="help-icon">?</span>
            <strong>Butuh bantuan?</strong>
            <?php if ($ownerContact !== null): ?>
                <span><?= $e($ownerContact['nama_pemilik'] ?: 'Pemilik kontrakan') ?></span>
                <?php if ($ownerPhoneDisplay !== ''): ?>
                    <span><?= $e($ownerPhoneDisplay) ?></span>
                <?php endif; ?>
                <?php if ($ownerPhone !== ''): ?>
                    <a
                        href="https://wa.me/<?= $e($ownerPhone) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >Hubungi via WhatsApp</a>
                <?php elseif ($ownerPhoneDisplay === ''): ?>
                    <span>Nomor kontak pemilik belum tersedia.</span>
                <?php else: ?>
                    <span>Nomor ini belum bisa dibuka melalui WhatsApp.</span>
                <?php endif; ?>
            <?php else: ?>
                <span>Kontak pemilik akan tersedia setelah kontrak sewa aktif.</span>
            <?php endif; ?>
        </div>
        <a class="side-link" href="../index.php">
            <span class="nav-icon">↩</span>
            <span>Beranda sistem</span>
        </a>
        <form method="post" action="../logout.php">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            <button class="side-link side-button" type="submit">
                <span class="nav-icon">⇥</span>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</aside>
<button class="sidebar-backdrop" type="button" data-sidebar-close aria-label="Tutup navigasi" hidden></button>
