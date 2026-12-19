<?php
// [PEMWEB] Ringkasan penyewa menyatukan statistik akun, kontrak, tagihan, dan pengajuan terbaru.
/** @var callable $e Fungsi escape dari template induk. */
/** @var array<string, mixed> $tenantData Data dashboard penyewa dari controller. */
/** @var callable $money Formatter nominal dari template induk. */
/** @var callable $date Formatter tanggal dari template induk. */
/** @var callable $statusClass Formatter status dari template induk. */
?>

<section class="welcome-card tenant-welcome">
    <div class="welcome-copy">
        <span class="welcome-kicker">INFORMASI SEWA DALAM SATU TEMPAT</span>
        <h2>Halo, <?= $e($userName) ?> 👋</h2>
        <p>Pantau perkembangan pengajuan, masa kontrak, dan tagihan kontrakanmu dari dashboard ini.</p>
        <div class="hero-actions">
            <a class="button button-light button-small" href="?tab=contracts">Lihat kontrak</a>
            <a class="button button-light button-small" href="?tab=apply">Ajukan sewa</a>
        </div>
    </div>
    <div class="welcome-art" aria-hidden="true">
        <span class="sun"></span>
        <span class="house">⌂</span>
        <span class="plant">♧</span>
    </div>
</section>

<section class="stat-grid tenant-stats" aria-label="Ringkasan aktivitas">
    <article class="stat-card">
        <span class="stat-icon icon-blue">▤</span>
        <div>
            <span class="stat-label">Kontrak aktif</span>
            <strong><?= (int) $tenantData['stats']['active_contracts'] ?></strong>
            <small>Sedang berjalan</small>
        </div>
    </article>
    <article class="stat-card">
        <span class="stat-icon icon-orange">↗</span>
        <div>
            <span class="stat-label">Pengajuan</span>
            <strong><?= count($tenantData['applications']) ?></strong>
            <small>Riwayat permohonan</small>
        </div>
    </article>
    <article class="stat-card">
        <span class="stat-icon icon-green">♧</span>
        <div>
            <span class="stat-label">Notifikasi</span>
            <strong><?= count($tenantData['notifications']) ?></strong>
            <small>Informasi akun</small>
        </div>
    </article>
    <article class="stat-card">
        <span class="stat-icon icon-red">Rp</span>
        <div>
            <span class="stat-label">Belum dibayar</span>
            <strong class="stat-money"><?= $money($tenantData['stats']['outstanding']) ?></strong>
            <small><?= (int) $tenantData['stats']['unpaid_count'] ?> tagihan</small>
        </div>
    </article>
</section>

<section class="content-grid">
    <article class="panel">
        <div class="panel-heading">
            <div>
                <h2>Kontrak saya</h2>
                <p>Informasi sewa yang sedang tercatat.</p>
            </div>
            <a class="text-link" href="?tab=contracts">Lihat semua <span>→</span></a>
        </div>

        <?php if (!$tenantData['contracts']): ?>
            <div class="empty-state">
                <span>▤</span>
                <strong>Belum ada kontrak</strong>
                <p>Informasi kontrak akan tampil setelah kontrak sewa tercatat.</p>
            </div>
        <?php else: ?>
            <div class="compact-list">
                <?php foreach (array_slice($tenantData['contracts'], 0, 4) as $contract): ?>
                    <div class="compact-item">
                        <span class="unit-thumb">⌂</span>
                        <span class="compact-copy">
                            <strong><?= $e($contract['nama_unit']) ?></strong>
                            <small>
                                <?= $date($contract['tanggal_mulai']) ?> –
                                <?= $date($contract['tanggal_berakhir']) ?>
                            </small>
                        </span>
                        <span class="status <?= $statusClass($contract['status_kontrak']) ?>">
                            <?= $e(str_replace('_', ' ', $contract['status_kontrak'])) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>

    <article class="panel">
        <div class="panel-heading">
            <div>
                <h2>Tagihan terbaru</h2>
                <p>Informasi tagihan sewa</p>
            </div>
            <a class="text-link" href="?tab=payments">Lihat semua <span>→</span></a>
        </div>

        <?php if (!$tenantData['bills']): ?>
            <div class="empty-state">
                <span>Rp</span>
                <strong>Belum ada tagihan</strong>
                <p>Tagihan akan tampil jika sudah diterbitkan.</p>
            </div>
        <?php else: ?>
            <div class="compact-list">
                <?php foreach (array_slice($tenantData['bills'], 0, 4) as $bill): ?>
                    <div class="compact-item">
                        <span class="bill-thumb">Rp</span>
                        <span class="compact-copy">
                            <strong><?= $money($bill['total_tagihan']) ?></strong>
                            <small>
                                <?= $e($bill['nama_unit']) ?> · tempo
                                <?= $date($bill['tanggal_jatuh_tempo']) ?>
                            </small>
                        </span>
                        <span class="status <?= $statusClass($bill['status_tagihan']) ?>">
                            <?= $e(str_replace('_', ' ', $bill['status_tagihan'])) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>
</section>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h2>Pengajuan terakhir</h2>
            <p>Status permohonan sewa yang tercatat di akunmu.</p>
        </div>
        <a class="text-link" href="?tab=applications">Lihat semua <span>→</span></a>
    </div>

    <?php if (!$tenantData['applications']): ?>
        <div class="empty-state">
            <span>↗</span>
            <strong>Belum ada pengajuan</strong>
            <p>Belum ada permohonan sewa yang tercatat pada akun ini.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Unit</th>
                        <th>Tanggal pengajuan</th>
                        <th>Rencana mulai</th>
                        <th>Durasi</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($tenantData['applications'], 0, 5) as $application): ?>
                        <tr>
                            <td><strong><?= $e($application['nama_unit'] ?: 'Unit kontrakan') ?></strong></td>
                            <td><?= $date($application['tanggal_pengajuan']) ?></td>
                            <td><?= $date($application['tanggal_mulai']) ?></td>
                            <td><?= (int) $application['durasi'] ?> bulan</td>
                            <td>
                                <span class="status <?= $statusClass($application['status_pengajuan']) ?>">
                                    <?= $e(str_replace('_', ' ', $application['status_pengajuan'])) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
