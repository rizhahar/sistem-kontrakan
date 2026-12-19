<?php
// [PEMWEB] Sidebar merender menu portal penyewa, badge notifikasi, beranda, dan aksi keluar.
/** @var array<string, string> $tabList */
/** @var string $tab */
/** @var callable $e */
/** @var string $csrfToken */
/** @var int $unreadNotificationCount */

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
            <span>Hubungi pemilik kontrakan untuk pertanyaan terkait sewa.</span>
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
