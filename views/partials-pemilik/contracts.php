<?php
/** @var array<string, mixed> $dashboardData Data kontrak pemilik dari controller. */
/** @var callable $e Fungsi escape dari template induk. */
/** @var callable $date Formatter tanggal dari template induk. */
/** @var callable $money Formatter nominal dari template induk. */
/** @var callable $statusClass Formatter status dari template induk. */
?>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h2>Kontrak sewa</h2>
            <p>Data kontrak dan periode sewa setiap unit.</p>
        </div>
        <span class="table-count"><?= count($dashboardData['contracts']) ?> kontrak</span>
    </div>

    <?php if (!$dashboardData['contracts']): ?>
        <div class="empty-state">
            <span>▤</span>
            <strong>Belum ada kontrak sewa</strong>
            <p>Kontrak akan dibuat setelah pengajuan penyewa disetujui.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Penyewa</th>
                        <th>Unit</th>
                        <th>Periode sewa</th>
                        <th>Harga sewa</th>
                        <th>Jadwal tagihan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dashboardData['contracts'] as $contract): ?>
                        <tr>
                            <td><strong><?= $e($contract['nama_penyewa'] ?: 'Penyewa') ?></strong></td>
                            <td><?= $e($contract['nama_unit']) ?></td>
                            <td>
                                <?= $date($contract['tanggal_mulai']) ?>
                                <small>s/d <?= $date($contract['tanggal_berakhir']) ?></small>
                            </td>
                            <td><?= $money($contract['harga_sewa']) ?></td>
                            <td><?= $e($contract['jadwal_tagihan'] ?: '—') ?></td>
                            <td>
                                <span class="status <?= $statusClass($contract['status_kontrak']) ?>">
                                    <?= $e(str_replace('_', ' ', $contract['status_kontrak'])) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
