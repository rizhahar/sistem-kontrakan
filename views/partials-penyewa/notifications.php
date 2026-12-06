<?php
/** @var array<string, mixed> $tenantData Data notifikasi penyewa dari controller. */
/** @var callable $e Fungsi escape dari template induk. */
/** @var callable $statusClass Formatter status dari template induk. */
/** @var callable $date Formatter tanggal dari template induk. */
?>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h2>Informasi terbaru</h2>
            <p>Pengingat dan informasi terkait kontrakan.</p>
        </div>
        <span class="table-count">
            <?= count($tenantData['notifications']) ?> notifikasi
        </span>
    </div>

    <?php if (!$tenantData['notifications']): ?>
        <div class="empty-state">
            <span>♧</span>
            <strong>Belum ada notifikasi</strong>
            <p>Informasi baru akan tampil di sini.</p>
        </div>
    <?php else: ?>
        <div class="notification-list">
            <?php foreach ($tenantData['notifications'] as $notification): ?>
                <article class="notification-item">
                    <span class="notification-icon">♧</span>
                    <div class="notification-copy">
                        <div class="notification-title">
                            <h3><?= $e($notification['judul']) ?></h3>
                            <span class="status <?= $statusClass($notification['status_baca']) ?>">
                                <?= $e(str_replace('_', ' ', $notification['status_baca'])) ?>
                            </span>
                        </div>
                        <p><?= $e($notification['pesan']) ?></p>
                        <small><?= $date($notification['tanggal_dibuat']) ?></small>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
