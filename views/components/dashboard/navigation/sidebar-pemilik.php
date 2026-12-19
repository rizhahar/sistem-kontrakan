<?php
// [PEMWEB] Sidebar merender menu pemilik, badge aktivitas, tautan beranda, dan aksi keluar.
/** @var array<string, string> $tabList */
/** @var string $tab */
/** @var callable $e */
/** @var string $csrfToken */
/** @var int $unreadNotificationCount */
/** @var array<string, mixed> $dashboardData */

// Sidebar pemilik menjaga navigasi, badge pengajuan, dan tombol keluar dalam satu komponen.
$navIcons = [
    'overview' => '⌂',
    'units' => '▦',
    'applications' => '↗',
    'tenants' => '♙',
    'contracts' => '▤',
    'finance' => 'Rp',
    'notifications' => '♧',
    'profile' => '○',
];
?>
<aside class="sidebar" id="dashboard-sidebar">
    <a class="brand" href="../index.php" aria-label="KontrakanKu, beranda">
        <span class="brand-mark">K</span>
        <span>Kontrakan<span class="brand-accent">Ku</span></span>
    </a>
    <div class="side-caption">MENU PEMILIK</div>
    <nav class="side-nav" aria-label="Menu pemilik">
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
                <?php if ($key === 'applications' && $dashboardData['stats']['pending'] > 0): ?>
                    <span class="nav-count"><?= (int) $dashboardData['stats']['pending'] ?></span>
                <?php elseif ($key === 'notifications' && $unreadNotificationCount > 0): ?>
                    <span class="nav-count"><?= (int) $unreadNotificationCount ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
        <div class="sidebar-help">
            <span class="help-icon">?</span>
            <strong>Butuh bantuan?</strong>
            <span>Ini tampilan awal untuk ditinjau.</span>
        </div>
        <a class="side-link" href="../index.php">
            <span class="nav-icon">↩</span>
            <span>Kembali ke beranda</span>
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
