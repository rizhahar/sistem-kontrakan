<?php
// [PEMWEB] Topbar menampilkan tombol sidebar responsif dan identitas akun penyewa.
/** @var callable $e */
/** @var string $initial */
/** @var string $userName */
?>
<!-- Topbar penyewa menyatukan kontrol sidebar dan identitas akun penyewa. -->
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
    <div class="topbar-note"><span class="online-dot"></span> Portal penyewa</div>
    <a class="user-chip" href="?tab=profile">
        <span class="avatar"><?= $e($initial) ?></span>
        <span class="user-chip-copy">
            <strong><?= $e($userName) ?></strong>
            <small>Penyewa</small>
        </span>
        <span class="user-chevron">⌄</span>
    </a>
</header>
