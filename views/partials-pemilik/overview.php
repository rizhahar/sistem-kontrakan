<?php
// [PEMWEB] Ringkasan pemilik menyajikan statistik, pengajuan terbaru, dan ketersediaan unit.
/** @var callable $e Disediakan oleh template dashboard pemilik. */
/** @var array<string, mixed> $dashboardData Data dashboard yang disiapkan controller. */
/** @var callable $money Formatter nominal dari template induk. */
/** @var callable $date Formatter tanggal dari template induk. */
/** @var callable $statusClass Formatter status dari template induk. */
?>

<section class="welcome-card">
    <div class="welcome-copy">
        <span class="welcome-kicker">SELAMAT DATANG KEMBALI</span>
        <h2>Halo, <?= $e($userName) ?> 👋</h2>
        <p>Ini ringkasan aktivitas kontrakanmu. Semoga semua urusan sewa berjalan lancar.</p>
    </div>
    <div class="welcome-art" aria-hidden="true">
        <span class="sun"></span>
        <span class="house">⌂</span>
        <span class="plant">♧</span>
    </div>
</section>

<section class="stat-grid" aria-label="Ringkasan data">
    <article class="stat-card">
        <span class="stat-icon icon-blue">▦</span>
        <div>
            <span class="stat-label">Total unit</span>
            <strong><?= (int) $dashboardData['stats']['units'] ?></strong>
            <small>Unit terdaftar</small>
        </div>
    </article>
    <article class="stat-card">
        <span class="stat-icon icon-green">⌂</span>
        <div>
            <span class="stat-label">Unit tersedia</span>
            <strong><?= (int) $dashboardData['stats']['available'] ?></strong>
            <small>Siap disewakan</small>
        </div>
    </article>
    <article class="stat-card">
        <span class="stat-icon icon-orange">↗</span>
        <div>
            <span class="stat-label">Pengajuan baru</span>
            <strong><?= (int) $dashboardData['stats']['pending'] ?></strong>
            <small>Perlu ditinjau</small>
        </div>
    </article>
    <article class="stat-card">
        <span class="stat-icon icon-red">Rp</span>
        <div>
            <span class="stat-label">Tagihan tertunda</span>
            <strong class="stat-money"><?= $money($dashboardData['stats']['outstanding']) ?></strong>
            <small>Belum lunas</small>
        </div>
    </article>
</section>

<section class="content-grid">
    <article class="panel panel-wide">
        <div class="panel-heading">
            <div>
                <h2>Pengajuan terbaru</h2>
                <p>Permohonan sewa yang masuk</p>
            </div>
            <a class="text-link" href="?tab=applications">Lihat semua <span>→</span></a>
        </div>

        <?php if (!$dashboardData['applications']): ?>
            <div class="empty-state">
                <span>✉</span>
                <strong>Belum ada pengajuan</strong>
                <p>Pengajuan dari calon penyewa akan tampil di sini.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Calon penyewa</th>
                            <th>Unit</th>
                            <th>Tanggal masuk</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($dashboardData['applications'], 0, 5) as $application): ?>
                            <?php
                            $status = (string) ($application['status_pengajuan'] ?? '');
                            $statusLabel = $status === 'pending' ? 'Menunggu' : str_replace('_', ' ', $status);
                            ?>
                            <tr>
                                <td>
                                    <strong><?= $e($application['nama_penyewa'] ?: 'Penyewa') ?></strong>
                                    <small><?= $e($application['email'] ?? '') ?></small>
                                </td>
                                <td><?= $e($application['nama_unit']) ?></td>
                                <td><?= $date($application['tanggal_pengajuan']) ?></td>
                                <td>
                                    <span class="status <?= $statusClass($status) ?>">
                                        <?= $e($statusLabel) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>

    <article class="panel">
        <div class="panel-heading">
            <div>
                <h2>Daftar unit</h2>
                <p>Ringkasan ketersediaan</p>
            </div>
            <a class="text-link" href="?tab=units">Semua unit <span>→</span></a>
        </div>

        <?php if (!$dashboardData['units']): ?>
            <div class="empty-state">
                <span>⌂</span>
                <strong>Belum ada unit</strong>
                <p>Daftarkan kontrakan untuk mulai mengelola sewa.</p>
            </div>
        <?php else: ?>
            <div class="compact-list">
                <?php foreach (array_slice($dashboardData['units'], 0, 4) as $unit): ?>
                    <div class="compact-item">
                        <span class="unit-thumb">⌂</span>
                        <span class="compact-copy">
                            <strong><?= $e($unit['nama_unit']) ?></strong>
                            <small><?= $money($unit['harga_sewa']) ?> / bulan</small>
                        </span>
                        <span class="status <?= $statusClass($unit['status_unit']) ?>">
                            <?= $e($unit['status_unit']) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <a class="button button-primary button-full" href="unit-form.php?mode=add">
            + Tambah unit
        </a>
    </article>
</section>
