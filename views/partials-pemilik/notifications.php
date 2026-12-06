<?php
/** @var array<string, mixed> $dashboardData Data notifikasi pemilik dari controller. */
/** @var callable $e Fungsi escape dari template induk. */
/** @var callable $statusClass Formatter status dari template induk. */
/** @var callable $date Formatter tanggal dari template induk. */
?>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h2>Aktivitas terbaru</h2>
            <p>Informasi dan pengingat untuk akun pemilik.</p>
        </div>
        <span class="table-count">
            <?= count($dashboardData['notifications']) ?> notifikasi
        </span>
    </div>

    <?php if (!$dashboardData['notifications']): ?>
        <div class="empty-state">
            <span>♧</span>
            <strong>Belum ada notifikasi</strong>
            <p>Notifikasi baru akan tampil di sini.</p>
        </div>
    <?php else: ?>
        <div class="notification-list">
            <?php foreach ($dashboardData['notifications'] as $notification): ?>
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
