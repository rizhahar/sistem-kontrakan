<?php
// [PEMWEB] Topbar menampilkan tombol sidebar responsif dan identitas akun pemilik.
/** @var callable $e */
/** @var string $initial */
/** @var string $userName */
?>
<!-- Topbar pemilik menyatukan kontrol sidebar dan identitas akun pemilik. -->
<header class="topbar">
    <button
        class="sidebar-toggle"
        type="button"
        data-sidebar-toggle
        aria-controls="dashboard-sidebar"
        aria-expanded="true"
        aria-label="Tutup navigasi"
    >
        <span aria-hidden="true"></span>
        <span aria-hidden="true"></span>
        <span aria-hidden="true"></span>
    </button>
    <div class="mobile-brand">
        <span class="brand-mark">K</span>
        <strong>Kontrakan<span class="brand-accent">Ku</span></strong>
    </div>
    <div class="topbar-note"><span class="online-dot"></span> Area pemilik</div>
    <a class="user-chip" href="?tab=profile">
        <span class="avatar"><?= $e($initial) ?></span>
        <span class="user-chip-copy">
            <strong><?= $e($userName) ?></strong>
            <small>Pemilik</small>
        </span>
        <span class="user-chevron">⌄</span>
    </a>
</header>
